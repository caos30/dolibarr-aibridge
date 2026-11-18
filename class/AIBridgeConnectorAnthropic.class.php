<?php
/* Copyright (C) 2026 Sergi Rodrigues <proyectos@imasdeweb.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file		htdocs/custom/aibridge/class/AIBridgeConnectorAnthropic.class.php
 * \ingroup	aibridge
 * \brief		Connector for the Anthropic dialect: POST {base}/v1/messages,
 *				GET {base}/v1/models (@internal).
 *
 * Differences vs the OpenAI dialect handled here:
 * - the system message travels as a separate "system" parameter,
 * - max_tokens is REQUIRED (we default it to 4096),
 * - auth headers are x-api-key + anthropic-version instead of Bearer,
 * - the response is a list of content blocks (text / thinking / tool_use),
 * - tool results travel as user turns with tool_result blocks (translated here
 *   from the normalized role='tool' shape).
 */

dol_include_once('/aibridge/class/AIBridgeConnector.class.php');

class AIBridgeConnectorAnthropic extends AIBridgeConnector
{
	const ANTHROPIC_VERSION = '2023-06-01';
	const DEFAULT_MAX_TOKENS = 4096;

	/**
	 * @param	array	$prov		Provider config
	 * @param	array	$messages	Messages (system roles are merged into the system param)
	 * @param	array	$options	Options
	 * @return	array
	 */
	public function chat($prov, $messages, $options = array())
	{
		global $db;

		$model = !empty($options['model']) ? $options['model'] : (isset($prov['def_model']) ? $prov['def_model'] : '');
		if ($model == '') return array('ok'=>false, 'error'=>'No model defined for provider '.$prov['code']);

		$clean = isset($options['clean_html_tags']) ? $options['clean_html_tags'] : '1';
		$endpoint = rtrim($prov['base_url'], '/').'/v1/messages';

		// == system param (as a block array: prompt caching needs an explicit
		// cache_control breakpoint, and tools + system are the stable prefix that
		// every call of a conversation repeats — without this mark Anthropic
		// serves 100% of those tokens at full input price, every call)
		$system = isset($options['system']) ? (string) $options['system'] : '';
		$messages_built = $this->buildMessages($messages, $system, $clean);
		$system = $messages_built['system'];
		$api_messages = $messages_built['messages'];

		// == payload: max_tokens is required by the protocol
		$payload = array(
			'model' => $model,
			'max_tokens' => !empty($options['max_tokens']) ? (int) $options['max_tokens'] : self::DEFAULT_MAX_TOKENS,
			'messages' => $api_messages,
		);
		if ($system !== '') {
			$payload['system'] = array(array(
				'type' => 'text',
				'text' => $system,
				'cache_control' => array('type' => 'ephemeral'),
			));
		}
		if (isset($options['temperature']) && $options['temperature'] !== '') $payload['temperature'] = $options['temperature'];
		if (isset($options['top_p']) && $options['top_p'] !== '') $payload['top_p'] = $options['top_p'];
		if (!empty($options['stop'])) $payload['stop_sequences'] = $options['stop'];
		$tools = !empty($options['tools']) ? $this->translateTools($options['tools']) : array();
		if (count($tools)) {
			// breakpoint at the END of the tools prefix (caches tools+system)
			$tools[count($tools) - 1]['cache_control'] = array('type' => 'ephemeral');
			$payload['tools'] = $tools;
		}
		if (!empty($options['tool_choice'])) $payload['tool_choice'] = $options['tool_choice'];

		$headers = array(
			'Content-Type: application/json',
			'anthropic-version: '.self::ANTHROPIC_VERSION,
			'x-api-key: '.$prov['api_key'],
		);
		$timeout = !empty($options['timeout']) ? (int) $options['timeout'] : 0;
		$consumer = !empty($options['consumer']) ? $options['consumer'] : 'aibridge';

		$call_rowid = aibridge_log_call_start($db, $prov['code'], $model, $endpoint, aibridge_truncate_log(json_encode($payload)), $consumer);
		$ts1 = microtime(true);

		$res = $this->http('POST', $endpoint, $headers, json_encode($payload), $timeout);

		// == degraded retry: drop optional params (keep model+max_tokens+messages+system)
		if ($res['error'] === '' && $res['code'] >= 400 && $this->looksLikeParamError($res['code'], $res['body'])) {
			$minimal = array('model'=>$model, 'max_tokens'=>$payload['max_tokens'], 'messages'=>$api_messages);
			if (isset($payload['system'])) $minimal['system'] = $payload['system'];
			if (count($tools)) $minimal['tools'] = $tools;
			if (!empty($options['tool_choice'])) $minimal['tool_choice'] = $options['tool_choice'];
			dol_syslog('AIBridge -- param error, degraded retry with minimal payload for '.$model, LOG_DEBUG);
			$res = $this->http('POST', $endpoint, $headers, json_encode($minimal), $timeout);
		}

		if ($res['error'] !== '') {
			aibridge_log_call_end($db, $call_rowid, $ts1, $res['error']);
			return array('ok'=>false, 'error'=>$res['error'], 'model'=>$model, 'provider'=>$prov['code']);
		}

		$decoded = json_decode($res['body'], true);
		if ($res['code'] >= 400) {
			$err = 'API error '.$res['code'].': '.$this->extractApiError($decoded, $res['body']);
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err, 'model'=>$model, 'provider'=>$prov['code']);
		}
		if (!is_array($decoded) || !isset($decoded['content'])) {
			$err = 'Unexpected API response: '.$this->bodySnippet($res['body']);
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err, 'model'=>$model, 'provider'=>$prov['code']);
		}

		$normalized = $this->normalize($decoded);

		// == degraded retry: experimental reasoning models occasionally return only
		// thinking blocks and no final text (stop_reason=stop). One retry without
		// the system parameter (mirrors the OpenAI connector guard).
		if ($normalized['text'] === '' && $normalized['reasoning'] !== '') {
			dol_syslog('AIBridge -- empty final content with reasoning, degraded retry for '.$model, LOG_DEBUG);
			$minimal = array('model'=>$model, 'max_tokens'=>$payload['max_tokens'], 'messages'=>$api_messages);
			if (count($tools)) $minimal['tools'] = $tools;
			if (!empty($options['tool_choice'])) $minimal['tool_choice'] = $options['tool_choice'];
			$res2 = $this->http('POST', $endpoint, $headers, json_encode($minimal), $timeout);
			$decoded2 = json_decode($res2['body'], true);
			if ($res2['error'] === '' && $res2['code'] < 400 && is_array($decoded2) && isset($decoded2['content'])) {
				$normalized2 = $this->normalize($decoded2);
				if ($normalized2['text'] !== '') {
					$normalized = $normalized2;
					$decoded = $decoded2;
					$res = $res2;
				}
			}
		}

		$normalized['model'] = isset($decoded['model']) ? $decoded['model'] : $model;
		$normalized['provider'] = $prov['code'];
		$normalized['ms'] = (int) round((microtime(true) - $ts1) * 1000);

		aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']), $normalized['usage']['in'], $normalized['usage']['out'], $normalized['finish_reason']);
		return $normalized;
	}

	/**
	 * Build the anthropic messages array and the system parameter.
	 *
	 * Tool-calling round-trip (normalized shape in, Anthropic dialect out):
	 * - assistant turn requesting tools: array('role'=>'assistant', 'content'=>string,
	 *   'tool_calls'=>array(array('id'=>.., 'name'=>.., 'args'=>array))) → content blocks
	 *   {type:'text'} + {type:'tool_use', id, name, input} (the dialect shape).
	 * - tool result turn: array('role'=>'tool', 'tool_call_id'=>.., 'content'=>string) →
	 *   a user turn with a {type:'tool_result'} block (payload: never html-cleaned).
	 * - history system roles are merged into the system parameter.
	 *
	 * @param	array	$messages			Conversation messages
	 * @param	string	$system				System message from options ('' to skip)
	 * @param	string	$clean_html_tags	'1' to strip html
	 * @return	array	array('system'=>string, 'messages'=>array)
	 */
	protected function buildMessages($messages, $system, $clean_html_tags)
	{
		$api_messages = array();
		if (is_array($messages)) {
			foreach ($messages as $msg) {
				if (!is_array($msg) || empty($msg['role'])) continue;
				$content = isset($msg['content']) ? $msg['content'] : '';
				if ($msg['role'] == 'system') {
					// append to (not replace) the system parameter (bug found by tests/tool_roundtrip_test.php)
					$system = ($system !== '' ? $system."\n\n" : '').(is_string($content) ? $this->cleanText($content, $clean_html_tags) : '');
					continue;
				}

				// tool result (normalized shape) -> user turn with a tool_result block
				// (payload data: never html-cleaned)
				if ($msg['role'] == 'tool') {
					$api_messages[] = array(
						'role' => 'user',
						'content' => array(array(
							'type' => 'tool_result',
							'tool_use_id' => isset($msg['tool_call_id']) ? (string) $msg['tool_call_id'] : '',
							'content' => is_string($content) ? $content : json_encode($content),
						)),
					);
					continue;
				}

				if (is_array($content)) {
					foreach ($content as $i => $part) {
						if (isset($part['text'])) {
							// text part: clean
							$content[$i]['text'] = $this->cleanText($part['text'], $clean_html_tags);
						} elseif (($img = $this->parseImagePart($part)) !== null) {
							// image part (any known shape): rewrite in the anthropic dialect
							$content[$i] = array('type'=>'image', 'source'=>array('type'=>'base64', 'media_type'=>$img['media_type'], 'data'=>$img['data']));
						}
					}
				} else {
					$content = $this->cleanText($content, $clean_html_tags);
				}

				// assistant tool request (normalized shape) -> content blocks with tool_use
				if (!empty($msg['tool_calls']) && is_array($msg['tool_calls'])) {
					$blocks = array();
					if (is_string($content) && $content !== '') {
						$blocks[] = array('type'=>'text', 'text'=>$content);
					}
					foreach ($msg['tool_calls'] as $tc) {
						if (!is_array($tc) || empty($tc['name'])) continue;
						$input = isset($tc['args']) ? $tc['args'] : array();
						if (is_string($input) && $input !== '') {
							$dec = json_decode($input, true);
							$input = is_array($dec) ? $dec : array();
						} elseif (!is_array($input)) {
							$input = array();
						}
						$blocks[] = array(
							'type' => 'tool_use',
							'id' => isset($tc['id']) ? (string) $tc['id'] : '',
							'name' => (string) $tc['name'],
							'input' => $input,
						);
					}
					if (count($blocks)) $content = $blocks;
				}

				$api_messages[] = array('role'=>$msg['role'], 'content'=>$content);
			}
		}
		return array('system'=>$system, 'messages'=>$api_messages);
	}

	/**
	 * Translate tool declarations into the Anthropic dialect.
	 *
	 * The de-facto universal declaration shape is the OpenAI one
	 * ({type:'function', function:{name, description, parameters}}); consumers
	 * declare once in that shape and this connector translates to
	 * {name, description, input_schema}. Declarations already carrying the
	 * Anthropic shape pass through untouched.
	 *
	 * @param	array	$tools	Tool declarations (mixed shapes tolerated)
	 * @return	array	Anthropic-shaped declarations
	 */
	protected function translateTools($tools)
	{
		$out = array();
		if (!is_array($tools)) return $out;
		foreach ($tools as $t) {
			if (!is_array($t)) continue;
			if (isset($t['name'], $t['input_schema'])) {
				$out[] = $t; // already anthropic shape
				continue;
			}
			if (isset($t['function']['name'])) {
				$out[] = array(
					'name' => (string) $t['function']['name'],
					'description' => isset($t['function']['description']) ? (string) $t['function']['description'] : '',
					'input_schema' => (isset($t['function']['parameters']) && is_array($t['function']['parameters']))
						? $t['function']['parameters'] : array('type'=>'object', 'properties'=>array()),
				);
			}
		}
		return $out;
	}

	/**
	 * Normalize an Anthropic messages response
	 *
	 * @param	array	$decoded	Decoded JSON response
	 * @return	array
	 */
	public function normalize($decoded)
	{
		$text = '';
		$reasoning = '';
		$citations = array();
		$tool_calls = array();

		if (is_array($decoded['content'])) {
			foreach ($decoded['content'] as $block) {
				if (!is_array($block)) continue;
				if (isset($block['type']) && $block['type'] == 'text') {
					$text .= ($text !== '' ? "\n" : '').(string) $block['text'];
					if (isset($block['citations']) && is_array($block['citations'])) {
						foreach ($block['citations'] as $c) {
							if (isset($c['url'])) $citations[] = $c['url'];
							elseif (isset($c['cited_text'])) $citations[] = $c['cited_text'];
						}
					}
				} elseif (isset($block['type']) && $block['type'] == 'thinking') {
					$reasoning .= ($reasoning !== '' ? "\n" : '').(string) (isset($block['thinking']) ? $block['thinking'] : '');
				} elseif (isset($block['type']) && $block['type'] == 'tool_use') {
					// tool call (normalized: id, name, args as array — anthropic input is already one)
					$tool_calls[] = array(
						'id' => isset($block['id']) ? (string) $block['id'] : '',
						'name' => isset($block['name']) ? (string) $block['name'] : '',
						'args' => (isset($block['input']) && is_array($block['input'])) ? $block['input'] : array(),
					);
				}
			}
		}

		return array(
			'ok' => true,
			'text' => $text,
			'reasoning' => $reasoning,
			'citations' => array_values(array_unique($citations)),
			'tool_calls' => $tool_calls,
			'usage' => array(
				'in' => isset($decoded['usage']['input_tokens']) ? (int) $decoded['usage']['input_tokens'] : 0,
				'out' => isset($decoded['usage']['output_tokens']) ? (int) $decoded['usage']['output_tokens'] : 0,
			),
			'finish_reason' => isset($decoded['stop_reason']) ? $decoded['stop_reason'] : '',
			'raw' => $decoded,
		);
	}

	/**
	 * List models via GET {base}/v1/models
	 *
	 * @param	array	$prov	Provider config
	 * @return	array
	 */
	public function listModels($prov)
	{
		$endpoint = rtrim($prov['base_url'], '/').'/v1/models';
		$headers = array(
			'Content-Type: application/json',
			'anthropic-version: '.self::ANTHROPIC_VERSION,
			'x-api-key: '.$prov['api_key'],
		);

		$res = $this->http('GET', $endpoint, $headers);
		if ($res['error'] !== '') return array('ok'=>false, 'models'=>array(), 'error'=>$res['error'], 'http_code'=>0);

		$decoded = json_decode($res['body'], true);
		if ($res['code'] >= 400) {
			$err = isset($decoded['error']['message']) ? $decoded['error']['message'] : 'HTTP '.$res['code'];
			return array('ok'=>false, 'models'=>array(), 'error'=>$err, 'http_code'=>$res['code']);
		}
		if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
			return array('ok'=>false, 'models'=>array(), 'error'=>'Unexpected /models response structure', 'http_code'=>$res['code']);
		}

		$ids = array();
		foreach ($decoded['data'] as $m) {
			if (isset($m['id']) && $m['id'] !== '') $ids[] = (string) $m['id'];
		}
		sort($ids);
		return array('ok'=>true, 'models'=>$ids, 'error'=>'');
	}
}
