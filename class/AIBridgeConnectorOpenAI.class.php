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
 * \file		htdocs/custom/aibridge/class/AIBridgeConnectorOpenAI.class.php
 * \ingroup	aibridge
 * \brief		Connector for the OpenAI dialect: POST {base}/chat/completions,
 *				GET {base}/models, POST {base}/embeddings (@internal).
 *
 * Spoken today by: OpenAI, DeepSeek, Mistral, Perplexity, Groq, OpenRouter,
 * Together, Fireworks, xAI, Gemini (compat mode), Ollama (/v1), vLLM, LM Studio...
 */

dol_include_once('/aibridge/class/AIBridgeConnector.class.php');

class AIBridgeConnectorOpenAI extends AIBridgeConnector
{
	/**
	 * Build the messages array with optional system prepended.
	 *
	 * Tool-calling round-trip (normalized shape in, OpenAI dialect out):
	 * - assistant turn requesting tools: array('role'=>'assistant', 'content'=>string,
	 *   'tool_calls'=>array(array('id'=>.., 'name'=>.., 'args'=>array)))  → serialized with
	 *   function.arguments as a JSON string (dialect requirement).
	 * - tool result turn: array('role'=>'tool', 'tool_call_id'=>.., 'content'=>string) → passed
	 *   through untouched (payload data: never html-cleaned).
	 *
	 * @param	array	$messages			Conversation messages
	 * @param	string	$system				System message ('' to skip)
	 * @param	string	$clean_html_tags	'1' to strip html
	 * @return	array
	 */
	protected function buildMessages($messages, $system, $clean_html_tags)
	{
		$api_messages = array();
		if ($system !== '') $api_messages[] = array('role'=>'system', 'content'=>$this->cleanText($system, $clean_html_tags));

		if (is_array($messages)) {
			foreach ($messages as $msg) {
				if (!is_array($msg) || empty($msg['role'])) continue;
				$content = isset($msg['content']) ? $msg['content'] : '';

				// tool result: raw payload, no html cleaning, no content-parts processing
				if ($msg['role'] == 'tool') {
					$api_messages[] = array(
						'role' => 'tool',
						'tool_call_id' => isset($msg['tool_call_id']) ? (string) $msg['tool_call_id'] : '',
						'content' => is_string($content) ? $content : json_encode($content),
					);
					continue;
				}

				if (is_array($content)) {
					foreach ($content as $i => $part) {
						if (isset($part['text'])) {
							// text part: clean
							$content[$i]['text'] = $this->cleanText($part['text'], $clean_html_tags);
						} elseif (($img = $this->parseImagePart($part)) !== null) {
							// image part (any known shape): rewrite in the openai dialect
							$content[$i] = array('type'=>'image_url', 'image_url'=>array('url'=>'data:'.$img['media_type'].';base64,'.$img['data']));
						}
					}
				} else {
					$content = $this->cleanText($content, $clean_html_tags);
				}

				$api_msg = array('role'=>$msg['role'], 'content'=>$content);

				// assistant tool request: append the dialect-shaped tool_calls
				if (!empty($msg['tool_calls']) && is_array($msg['tool_calls'])) {
					$tcs = array();
					foreach ($msg['tool_calls'] as $tc) {
						if (!is_array($tc) || empty($tc['name'])) continue;
						$args = isset($tc['args']) ? $tc['args'] : array();
						$tcs[] = array(
							'id' => isset($tc['id']) ? (string) $tc['id'] : '',
							'type' => 'function',
							'function' => array(
								'name' => (string) $tc['name'],
								'arguments' => is_string($args) ? $args : json_encode($args),
							),
						);
					}
					if (count($tcs)) $api_msg['tool_calls'] = $tcs;
				}

				$api_messages[] = $api_msg;
			}
		}
		return $api_messages;
	}

	/**
	 * @param	array	$prov		Provider config
	 * @param	array	$messages	Messages
	 * @param	array	$options	Options
	 * @return	array
	 */
	public function chat($prov, $messages, $options = array())
	{
		global $db;

		$model = !empty($options['model']) ? $options['model'] : (isset($prov['def_model']) ? $prov['def_model'] : '');
		if ($model == '') return array('ok'=>false, 'error'=>'No model defined for provider '.$prov['code']);

		$system = isset($options['system']) ? (string) $options['system'] : '';
		$clean = isset($options['clean_html_tags']) ? $options['clean_html_tags'] : '1';
		$endpoint = rtrim($prov['base_url'], '/').'/chat/completions';

		// == payload: minimal by design, optional params only when provided
		$payload = array(
			'model' => $model,
			'messages' => $this->buildMessages($messages, $system, $clean),
		);
		$optional_map = array(
			'max_tokens' => 'max_tokens', 'temperature' => 'temperature', 'top_p' => 'top_p',
			'frequency_penalty' => 'frequency_penalty', 'presence_penalty' => 'presence_penalty',
			'stop' => 'stop', 'response_format' => 'response_format',
		);
		foreach ($optional_map as $opt => $key) {
			if (isset($options[$opt]) && $options[$opt] !== '') $payload[$key] = $options[$opt];
		}
		if (!empty($options['tools'])) $payload['tools'] = $options['tools'];
		if (!empty($options['tool_choice'])) $payload['tool_choice'] = $options['tool_choice'];

		$headers = array('Content-Type: application/json', 'Authorization: Bearer '.$prov['api_key']);
		$timeout = !empty($options['timeout']) ? (int) $options['timeout'] : 0;
		$consumer = !empty($options['consumer']) ? $options['consumer'] : 'aibridge';

		$call_rowid = aibridge_log_call_start($db, $prov['code'], $model, $endpoint, aibridge_truncate_log(json_encode($payload)), $consumer);
		$ts1 = microtime(true);

		$res = $this->http('POST', $endpoint, $headers, json_encode($payload), $timeout);

		// == degraded retry: bare payload on "unsupported parameter" errors
		if ($res['error'] === '' && $res['code'] >= 400 && $this->looksLikeParamError($res['code'], $res['body'])) {
			$minimal = array('model'=>$model, 'messages'=>$payload['messages']);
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
			$err = 'API error '.$res['code'].': '.$this->extractApiError($decoded, $res['body']);
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err, 'model'=>$model, 'provider'=>$prov['code']);
		}
		if (!is_array($decoded) || empty($decoded['choices'][0]['message'])) {
			$err = 'Unexpected API response: '.$this->bodySnippet($res['body']);
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err, 'model'=>$model, 'provider'=>$prov['code']);
		}

		$normalized = $this->normalize($decoded);

		// == degraded retry: experimental reasoning models occasionally return an
		// EMPTY final content with all the output inside reasoning_content and
		// finish_reason=stop (verified: deepseek-v4-*-exp flakes). One retry,
		// dropping the system message when present (flaky chat templates).
		if ($normalized['text'] === '' && $normalized['reasoning'] !== '') {
			dol_syslog('AIBridge -- empty final content with reasoning, degraded retry for '.$model, LOG_DEBUG);
			$minimal = array('model'=>$model, 'messages'=>$this->buildMessages($messages, '', $clean));
			if (!empty($options['tools'])) $minimal['tools'] = $options['tools'];
			if (!empty($options['tool_choice'])) $minimal['tool_choice'] = $options['tool_choice'];
			$res2 = $this->http('POST', $endpoint, $headers, json_encode($minimal), $timeout);
			$decoded2 = json_decode($res2['body'], true);
			if ($res2['error'] === '' && $res2['code'] < 400 && is_array($decoded2) && !empty($decoded2['choices'][0]['message'])) {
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
	 * Normalize an OpenAI-dialect chat response
	 *
	 * @param	array	$decoded	Decoded JSON response
	 * @return	array	array('ok','text','reasoning','citations','tool_calls','usage','raw')
	 */
	public function normalize($decoded)
	{
		$msg = $decoded['choices'][0]['message'];

		$text = isset($msg['content']) ? (string) $msg['content'] : '';
		$reasoning = '';
		if (isset($msg['reasoning_content'])) $reasoning = (string) $msg['reasoning_content'];		// deepseek & friends

		// tool calls (normalized: id, name, args as array; arguments JSON string decoded)
		$tool_calls = array();
		if (isset($msg['tool_calls']) && is_array($msg['tool_calls'])) {
			foreach ($msg['tool_calls'] as $tc) {
				if (!is_array($tc) || empty($tc['function']['name'])) continue;
				$args = isset($tc['function']['arguments']) ? $tc['function']['arguments'] : '';
				$args_dec = (is_string($args) && $args !== '') ? json_decode($args, true) : $args;
				if (!is_array($args_dec)) $args_dec = array();
				$tool_calls[] = array(
					'id' => isset($tc['id']) ? (string) $tc['id'] : '',
					'name' => (string) $tc['function']['name'],
					'args' => $args_dec,
				);
			}
		}

		// Tolerant fallback for OpenAI-dialect models that emit the tool call as
		// plain text in their internal DSML dialect (observed on deepseek
		// experimental models) instead of using the structured tool_calls field.
		if (empty($tool_calls)) {
			$dsml = self::extractDsmlToolCalls($text);
			if (!empty($dsml['tool_calls'])) {
				$text = $dsml['text'];
				$tool_calls = $dsml['tool_calls'];
			}
		}

		// citations: perplexity style (message.citations / search_results) and openai style (message.annotations)
		$citations = array();
		if (isset($msg['citations']) && is_array($msg['citations'])) $citations = $msg['citations'];
		if (isset($msg['search_results']) && is_array($msg['search_results'])) {
			foreach ($msg['search_results'] as $sr) $citations[] = isset($sr['url']) ? $sr['url'] : $sr;
		}
		if (isset($msg['annotations']) && is_array($msg['annotations'])) {
			foreach ($msg['annotations'] as $an) {
				if (isset($an['url_citation']['url'])) $citations[] = $an['url_citation']['url'];
			}
		}

		return array(
			'ok' => true,
			'text' => $text,
			'reasoning' => $reasoning,
			'citations' => array_values(array_unique($citations)),
			'tool_calls' => $tool_calls,
			'usage' => array(
				'in' => isset($decoded['usage']['prompt_tokens']) ? (int) $decoded['usage']['prompt_tokens'] : 0,
				'out' => isset($decoded['usage']['completion_tokens']) ? (int) $decoded['usage']['completion_tokens'] : 0,
			),
			'finish_reason' => isset($decoded['choices'][0]['finish_reason']) ? $decoded['choices'][0]['finish_reason'] : '',
			'raw' => $decoded,
		);
	}

	/**
	 * Tolerant extraction of tool calls that an OpenAI-dialect model emitted as
	 * plain text in its internal DSML dialect instead of the structured tool_calls
	 * field (observed on deepseek experimental models when the request/history
	 * makes them "want" a tool they cannot call the standard way):
	 *
	 *   <｜｜DSML｜｜tool_calls>
	 *   <｜｜DSML｜｜invoke name="tool_name">
	 *   <｜｜DSML｜｜parameter name="path" string="true">value</｜｜DSML｜｜parameter>
	 *   </｜｜DSML｜｜invoke>
	 *   </｜｜DSML｜｜tool_calls>
	 *
	 * (fullwidth ｜, U+FF5C). Best-effort: only COMPLETE blocks are parsed and then
	 * removed from the text; parameter values are cast by the string="true|false"
	 * hint (number/bool when false). Self-closing invokes without parameters are
	 * supported. When the structured tool_calls are already present, or no marker
	 * is found, the input is returned untouched.
	 *
	 * @param	string	$text
	 * @return	array	array('text'=>string, 'tool_calls'=>array normalized)
	 */
	public static function extractDsmlToolCalls($text)
	{
		$out = array('text' => is_string($text) ? $text : '', 'tool_calls' => array());
		if ($out['text'] === '' || strpos($out['text'], '｜DSML｜') === false) return $out;

		if (!preg_match('/<｜｜DSML｜｜tool_calls>(.*?)<\/｜｜DSML｜｜tool_calls>/su', $out['text'], $bm)) return $out;
		$block = $bm[1];

		$invoke_re = '/<｜｜DSML｜｜invoke\s+name="([^"]*)"\s*\/>|<｜｜DSML｜｜invoke\s+name="([^"]*)">(.*?)<\/｜｜DSML｜｜invoke>/su';
		if (!preg_match_all($invoke_re, $block, $ims, PREG_SET_ORDER)) return $out;

		$param_re = '/<｜｜DSML｜｜parameter\s+name="([^"]*)"[^>]*>(.*?)<\/｜｜DSML｜｜parameter>/su';
		$parsed = array();
		$n = 0;
		foreach ($ims as $im) {
			$name = ($im[1] !== '') ? $im[1] : $im[2];
			if ($name === '') continue;
			$body = isset($im[3]) ? $im[3] : '';
			$args = array();
			if ($body !== '' && preg_match_all($param_re, $body, $pms, PREG_SET_ORDER)) {
				foreach ($pms as $pm) {
					$val = $pm[2];
					if (strpos($pm[0], 'string="false"') !== false) {
						$trim = trim($val);
						if (is_numeric($trim)) $val = $trim + 0;
						elseif ($trim === 'true') $val = true;
						elseif ($trim === 'false') $val = false;
						else $val = $trim;
					}
					$args[$pm[1]] = $val;
				}
			}
			$n++;
			$parsed[] = array(
				'id' => 'dsml_'.$n.'_'.substr(md5($name.serialize($args)), 0, 8),
				'name' => $name,
				'args' => $args,
			);
		}
		if (empty($parsed)) return $out;

		$out['text'] = trim(str_replace($bm[0], '', $out['text']));
		$out['tool_calls'] = $parsed;
		return $out;
	}

	/**
	 * List models via GET {base}/models
	 *
	 * @param	array	$prov	Provider config
	 * @return	array
	 */
	public function listModels($prov)
	{
		$endpoint = rtrim($prov['base_url'], '/').'/models';
		$headers = array('Content-Type: application/json', 'Authorization: Bearer '.$prov['api_key']);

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

	/**
	 * Embeddings via POST {base}/embeddings
	 *
	 * @param	array	$prov		Provider config
	 * @param	mixed	$input		String or array of strings
	 * @param	array	$options	model, consumer, timeout
	 * @return	array
	 */
	public function embed($prov, $input, $options = array())
	{
		global $db;

		$model = !empty($options['model']) ? $options['model'] : '';
		if ($model == '') return array('ok'=>false, 'error'=>'No embeddings model defined');

		$endpoint = rtrim($prov['base_url'], '/').'/embeddings';
		$payload = array('model'=>$model, 'input'=>$input);
		$headers = array('Content-Type: application/json', 'Authorization: Bearer '.$prov['api_key']);
		$timeout = !empty($options['timeout']) ? (int) $options['timeout'] : 0;
		$consumer = !empty($options['consumer']) ? $options['consumer'] : 'aibridge';

		$call_rowid = aibridge_log_call_start($db, $prov['code'], $model, $endpoint, aibridge_truncate_log(json_encode(array('n'=>is_array($input) ? count($input) : 1))), $consumer);
		$ts1 = microtime(true);

		$res = $this->http('POST', $endpoint, $headers, json_encode($payload), $timeout);
		if ($res['error'] !== '') {
			aibridge_log_call_end($db, $call_rowid, $ts1, $res['error']);
			return array('ok'=>false, 'error'=>$res['error']);
		}

		$decoded = json_decode($res['body'], true);
		if ($res['code'] >= 400 || !is_array($decoded) || empty($decoded['data'])) {
			$err = $res['code'] >= 400
				? 'API error '.$res['code'].': '.$this->extractApiError($decoded, $res['body'])
				: 'Unexpected embeddings response';
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>$err);
		}

		$vectors = array();
		foreach ($decoded['data'] as $d) $vectors[] = isset($d['embedding']) ? $d['embedding'] : array();

		$out = array(
			'ok' => true,
			'vectors' => $vectors,
			'usage' => array(
				'in' => isset($decoded['usage']['prompt_tokens']) ? (int) $decoded['usage']['prompt_tokens'] : 0,
				'out' => 0,
			),
			'ms' => (int) round((microtime(true) - $ts1) * 1000),
			'raw' => $decoded,
		);
		aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']), $out['usage']['in'], 0);
		return $out;
	}
}
