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
 * \file		htdocs/custom/aibridge/class/AIBridgeConnector.class.php
 * \ingroup	aibridge
 * \brief		Abstract base for protocol connectors (@internal).
 *
 * Design rules learned from the field (assistants module):
 * - MINIMAL PAYLOAD by default: send model + messages and only add optional
 *   parameters (temperature, top_p, penalties...) when the caller provides
 *   them. Most 4xx "unsupported parameter" errors come from providers
 *   rejecting options their models don't support (gpt-5/temperature,
 *   haiku/max_tokens...).
 * - DEGRADE on parameter errors: if the endpoint answers 4xx complaining
 *   about a parameter, retry once with the bare minimum payload.
 * - DEGRADE on empty final answers: some experimental reasoning models
 *   occasionally return finish_reason=stop with ALL the output inside
 *   reasoning_content and an empty content (verified: deepseek-v4-*-exp).
 *   Retry once without the system message (flaky chat templates).
 * - ONE place for curl + telemetry: no copy-pasted 60-line blocks per
 *   provider. Telemetry is written by the base class for every call.
 */

dol_include_once('/aibridge/lib/aibridge.lib.php');

abstract class AIBridgeConnector
{
	const DEFAULT_TIMEOUT = 120;
	const CONNECT_TIMEOUT = 10;

	/**
	 * Perform an HTTP request with curl.
	 *
	 * @param	string	$method		'GET' or 'POST'
	 * @param	string	$url		Full endpoint URL
	 * @param	array	$headers	Array of 'Name: value' strings
	 * @param	string	$payload	JSON body ('' for GET)
	 * @param	int		$timeout	Total timeout seconds
	 * @return	array				array('code'=>int http code, 'body'=>string, 'error'=>string)
	 */
	protected function http($method, $url, $headers, $payload = '', $timeout = 0)
	{
		$timeout = $timeout > 0 ? (int) $timeout : self::DEFAULT_TIMEOUT;

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT);
		curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
		if ($method == 'POST') {
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		}
		if (is_array($headers) && count($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

		$body = curl_exec($ch);
		$err = curl_error($ch);
		$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($body === false || $err !== '') {
			dol_syslog('AIBridge -- curl error '.$url.' : '.$err, LOG_ERR);
			return array('code'=>0, 'body'=>'', 'error'=>'Connection error: '.$err);
		}

		return array('code'=>$code, 'body'=>(string) $body, 'error'=>'');
	}

	/**
	 * Clean text before sending it to the API (same convention as assistants)
	 *
	 * @param	string	$text				Text
	 * @param	string	$clean_html_tags	'1' to strip html tags
	 * @return	string
	 */
	protected function cleanText($text, $clean_html_tags = '1')
	{
		if ($clean_html_tags === '1') {
			return trim(strip_tags(str_replace('<br', ' <br', nl2br(html_entity_decode((string) $text)))));
		}
		return trim(str_replace('<br', ' <br', (string) $text));
	}

	/**
	 * Does the HTTP 4xx body look like a "parameter not supported" error?
	 * (used to decide the degraded retry)
	 *
	 * @param	int		$http_code	Http status code
	 * @param	string	$body		Response body
	 * @return	bool
	 */
	protected function looksLikeParamError($http_code, $body)
	{
		if ($http_code != 400 && $http_code != 422) return false;
		return (bool) preg_match('/temperature|top_p|penalt|max_tokens|max_completion_tokens|unsupported|unknown parameter|unexpected|not supported/i', (string) $body);
	}

	/**
	 * Remove the given keys from a payload array (in place)
	 *
	 * @param	array	$payload	Payload (modified in place)
	 * @param	array	$keys		Keys to remove
	 * @return	void
	 */
	protected function stripOptionalParams(&$payload, $keys)
	{
		foreach ($keys as $k) unset($payload[$k]);
	}

	/**
	 * Extract a human readable message from a provider error body.
	 * Shapes seen in the field:
	 * - FastAPI validation (fal.ai 422, llama...): {'detail':[{loc,msg,type},...]}
	 * - flat provider errors (fal.ai billing/infra 402/403/5xx): {'detail':'string'}
	 * - OpenAI/Anthropic dialect: {'error':{'message':...}}
	 * - anything else: raw body, truncated (this string goes to consumers/UI, so it is
	 *   escaped for HTML safety but quotes stay literal — readable JSON, no &quot; soup;
	 *   telemetry does its own full escaping via aibridge_truncate_log)
	 *
	 * @param	mixed	$decoded	json_decode'd response body (or null)
	 * @param	string	$body		Raw response body
	 * @return	string
	 */
	protected function extractApiError($decoded, $body)
	{
		if (is_array($decoded) && isset($decoded['detail'])) {
			if (is_array($decoded['detail'])) {
				$msgs = array();
				foreach ($decoded['detail'] as $d) {
					if (is_array($d) && isset($d['msg'])) $msgs[] = (string) $d['msg'];
					elseif (is_string($d)) $msgs[] = $d;
				}
				if (count($msgs)) return $this->safeText(implode('; ', $msgs));
			} elseif ((string) $decoded['detail'] !== '') {
				return $this->safeText((string) $decoded['detail']);
			}
		}
		if (is_array($decoded) && isset($decoded['error']['message'])) return $this->safeText((string) $decoded['error']['message']);
		return $this->bodySnippet($body);
	}

	/**
	 * Raw (not html-escaped) truncated body snippet, safe for user-facing error strings.
	 *
	 * @param	string	$body	Raw response body
	 * @param	int		$n		Max length
	 * @return	string
	 */
	protected function bodySnippet($body, $n = 300)
	{
		$body = trim((string) $body);
		$s = function_exists('mb_substr') ? mb_substr($body, 0, $n, 'UTF-8') : substr($body, 0, $n);
		return $this->safeText($s);
	}

	/**
	 * Escape only the HTML-dangerous chars (< > &), keeping quotes literal so JSON
	 * snippets stay readable. Error strings end up inside consumers' HTML modals.
	 *
	 * @param	string	$s	Text
	 * @return	string
	 */
	protected function safeText($s)
	{
		return htmlspecialchars((string) $s, ENT_NOQUOTES, 'UTF-8');
	}

	/**
	 * Parse the known image content-part shapes and return the raw base64 payload.
	 * Accepted shapes (so consumers can stay protocol-agnostic):
	 * - normalized / anthropic: array('type'=>'image', 'source'=>array('type'=>'base64','media_type'=>..,'data'=>..))
	 * - openai dialect (array):  array('type'=>'image_url', 'image_url'=>array('url'=>'data:mime;base64,..'))
	 * - openai dialect (string): array('type'=>'image_url', 'image_url'=>'data:mime;base64,..')
	 *
	 * @param	mixed	$part	Content part
	 * @return	array|null		array('media_type'=>string, 'data'=>string) or null when not a base64 image part
	 */
	protected function parseImagePart($part)
	{
		if (!is_array($part)) return null;

		if (isset($part['type']) && $part['type'] == 'image' && isset($part['source']['data'])) {
			$media_type = !empty($part['source']['media_type']) ? $part['source']['media_type'] : 'image/jpeg';
			return array('media_type'=>$media_type, 'data'=>(string) $part['source']['data']);
		}

		if (isset($part['type']) && $part['type'] == 'image_url') {
			$url = isset($part['image_url']['url']) ? $part['image_url']['url'] : (is_string($part['image_url']) ? $part['image_url'] : '');
			if (strncmp($url, 'data:', 5) === 0 && strpos($url, 'base64,') !== false) {
				$media_type = substr($url, 5, strpos($url, ';') - 5);
				return array('media_type'=>$media_type, 'data'=>substr($url, strpos($url, 'base64,') + 7));
			}
		}

		return null;
	}

	/**
	 * Chat completion: implemented by each protocol connector.
	 *
	 * @param	array	$prov		Provider config: code, base_url, api_key, def_model
	 * @param	array	$messages	Array of array('role'=>..., 'content'=>string|array)
	 * @param	array	$options	model, system, max_tokens, temperature, top_p, tools, consumer, timeout...
	 * @return	array				Normalized response (see AIBridge facade)
	 */
	abstract public function chat($prov, $messages, $options = array());

	/**
	 * List the models exposed by the provider endpoint.
	 *
	 * @param	array	$prov	Provider config
	 * @return	array	array('ok'=>bool, 'models'=>array of model ids, 'error'=>string)
	 */
	abstract public function listModels($prov);

	/**
	 * Embeddings: only some protocols support them.
	 *
	 * @param	array	$prov	Provider config
	 * @param	mixed	$input	String or array of strings
	 * @param	array	$options	model, consumer, timeout...
	 * @return	array
	 */
	public function embed($prov, $input, $options = array())
	{
		return array('ok'=>false, 'error'=>'Protocol '.(isset($prov['protocol']) ? $prov['protocol'] : '').' does not support embeddings');
	}
}
