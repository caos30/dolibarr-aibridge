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
 * - the response is a list of content blocks (text / thinking / citations).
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

		// == system param + user/assistant messages only
		$system = isset($options['system']) ? (string) $options['system'] : '';
		$api_messages = array();
		if (is_array($messages)) {
			foreach ($messages as $msg) {
				if (!is_array($msg) || empty($msg['role'])) continue;
				$content = isset($msg['content']) ? $msg['content'] : '';
				if ($msg['role'] == 'system') {
					$system = ($system !== '' ? "\n\n" : '').(is_string($content) ? $this->cleanText($content, $clean) : '');
					continue;
				}
				if (is_array($content)) {
					foreach ($content as $i => $part) {
						if (isset($part['text'])) {
							// text part: clean
							$content[$i]['text'] = $this->cleanText($part['text'], $clean);
						} elseif (($img = $this->parseImagePart($part)) !== null) {
							// image part (any known shape): rewrite in the anthropic dialect
							$content[$i] = array('type'=>'image', 'source'=>array('type'=>'base64', 'media_type'=>$img['media_type'], 'data'=>$img['data']));
						}
					}
				} else {
					$content = $this->cleanText($content, $clean);
				}
				$api_messages[] = array('role'=>$msg['role'], 'content'=>$content);
			}
		}

		// == payload: max_tokens is required by the protocol
		$payload = array(
			'model' => $model,
			'max_tokens' => !empty($options['max_tokens']) ? (int) $options['max_tokens'] : self::DEFAULT_MAX_TOKENS,
			'messages' => $api_messages,
		);
		if ($system !== '') $payload['system'] = $system;
		if (isset($options['temperature']) && $options['temperature'] !== '') $payload['temperature'] = $options['temperature'];
		if (isset($options['top_p']) && $options['top_p'] !== '') $payload['top_p'] = $options['top_p'];
		if (!empty($options['stop'])) $payload['stop_sequences'] = $options['stop'];
		if (!empty($options['tools'])) $payload['tools'] = $options['tools'];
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
			if (!empty($options['tools'])) $minimal['tools'] = $options['tools'];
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
			$err = 'API error '.$res['code'].': '.(isset($decoded['error']['message']) ? $decoded['error']['message'] : aibridge_truncate_log($res['body'], 300));
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err, 'model'=>$model, 'provider'=>$prov['code']);
		}
		if (!is_array($decoded) || !isset($decoded['content'])) {
			$err = 'Unexpected API response: '.aibridge_truncate_log($res['body'], 300);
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
			if (!empty($options['tools'])) $minimal['tools'] = $options['tools'];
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

		aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']), $normalized['usage']['in'], $normalized['usage']['out']);
		return $normalized;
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
				}
			}
		}

		return array(
			'ok' => true,
			'text' => $text,
			'reasoning' => $reasoning,
			'citations' => array_values(array_unique($citations)),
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
