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
 * \file		htdocs/custom/aibridge/class/AIBridgePluginFalAI.class.php
 * \ingroup	aibridge
 * \brief		Special plugin connector for fal.ai image generation (@internal).
 *
 * Multimedia endpoints are NOT standardized by the OpenAI/Anthropic dialects,
 * so they live behind isolated plugins implementing the same connector shape.
 * This plugin generates images; downloading the produced file is the
 * consumer's responsibility (the returned url is a temporary fal.media link).
 */

dol_include_once('/aibridge/class/AIBridgeConnector.class.php');

class AIBridgePluginFalAI extends AIBridgeConnector
{
	/**
	 * Execution details per model (inference steps). Endpoints live in the
	 * llx_aibridge_models.endpoint column (seeded from the preset catalog).
	 * @var array
	 */
	public static $steps_map = array(
		'flux-schnell'			=> 8,
		'flux-dev'				=> 28,
		'flux-pro'				=> 28,
		'fast-sdxl'				=> 25,
		'fast-turbo-difussion'	=> 2,
		'lightning-sdxl'		=> 4,
		'sd-v3-medium'			=> 28,
		'nano-banana'			=> 12,
	);

	/**
	 * fal.ai does not expose a /models listing endpoint
	 *
	 * @param	array	$prov	Provider config
	 * @return	array
	 */
	public function listModels($prov)
	{
		return array('ok'=>false, 'models'=>array(), 'error'=>'fal.ai does not expose a model listing endpoint');
	}

	/**
	 * Text chat is not supported by this plugin
	 *
	 * @param	array	$prov		Provider config
	 * @param	array	$messages	Messages
	 * @param	array	$options	Options
	 * @return	array
	 */
	public function chat($prov, $messages, $options = array())
	{
		return array('ok'=>false, 'error'=>'fal.ai is an image generation plugin: use AIBridge::image()');
	}

	/**
	 * Generate an image from a text prompt.
	 *
	 * @param	array	$prov		Provider config (code, base_url, api_key, def_model)
	 * @param	string	$prompt		Image description
	 * @param	array	$options	model, aspect ('square','square_hd','portrait_4_3','portrait_16_9','landscape_4_3','landscape_16_9'), endpoint, consumer, timeout
	 * @return	array				array('ok','url','width','height','seed','model','provider','ms','raw') or array('ok'=>false,'error')
	 */
	public function textToImage($prov, $prompt, $options = array())
	{
		global $db;

		$prompt = trim(strip_tags((string) $prompt));
		if ($prompt === '') return array('ok'=>false, 'error'=>'Empty prompt');

		$model = !empty($options['model']) ? $options['model'] : (isset($prov['def_model']) ? $prov['def_model'] : '');
		if ($model == '') return array('ok'=>false, 'error'=>'No image model defined');

		// model ids can arrive as 'falai|flux-schnell' (assistants convention) or plain 'flux-schnell'
		if (strpos($model, '|') !== false) {
			$parts = explode('|', $model);
			$model = $parts[1];
		}

		$endpoint = !empty($options['endpoint']) ? $options['endpoint'] : rtrim($prov['base_url'], '/').'/fal-ai/'.$model;
		$aspect = !empty($options['aspect']) ? $options['aspect'] : 'square';
		$steps = isset(self::$steps_map[$model]) ? self::$steps_map[$model] : 8;

		$payload = array(
			'prompt' => $prompt,
			'image_size' => $aspect,
			'num_inference_steps' => $steps,
			'num_images' => 1,
			'enable_safety_checker' => true,
		);
		$headers = array('Content-Type: application/json', 'Authorization: Key '.$prov['api_key']);
		$timeout = !empty($options['timeout']) ? (int) $options['timeout'] : 0;
		$consumer = !empty($options['consumer']) ? $options['consumer'] : 'aibridge';

		$call_rowid = aibridge_log_call_start($db, $prov['code'], $model, $endpoint, aibridge_truncate_log(json_encode($payload)), $consumer);
		$ts1 = microtime(true);

		$res = $this->http('POST', $endpoint, $headers, json_encode($payload), $timeout);
		if ($res['error'] !== '') {
			aibridge_log_call_end($db, $call_rowid, $ts1, $res['error']);
			return array('ok'=>false, 'error'=>$res['error']);
		}

		$decoded = json_decode($res['body'], true);
		if ($res['code'] >= 400) {
			$err = $this->extractApiError($decoded, $res['body']);
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			// fal.ai locks accounts with a non-positive prepaid balance (403 "User is
			// locked. Reason: TOP_UP."). This billing error is NOT in fal's documented
			// error list, so surface it with the fix the user can act on.
			if (($res['code'] == 402 || $res['code'] == 403) && preg_match('/TOP_UP|locked|credit|billing|quota/i', $err)) {
				$err = 'fal.ai account blocked (no credits): top up at https://fal.ai/dashboard/billing ['.$err.']';
			}
			return array('ok'=>false, 'error'=>'API error '.$res['code'].': '.$err);
		}
		if (!is_array($decoded) || empty($decoded['images'][0])) {
			aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
			return array('ok'=>false, 'error'=>'Unexpected API response: '.$this->bodySnippet($res['body']));
		}

		$img = $decoded['images'][0];
		$out = array(
			'ok' => true,
			'url' => isset($img['url']) ? $img['url'] : '',
			'width' => isset($img['width']) ? (int) $img['width'] : 0,
			'height' => isset($img['height']) ? (int) $img['height'] : 0,
			'seed' => isset($decoded['seed']) ? $decoded['seed'] : '',
			'model' => $model,
			'provider' => $prov['code'],
			'ms' => (int) round((microtime(true) - $ts1) * 1000),
			'raw' => $decoded,
		);

		aibridge_log_call_end($db, $call_rowid, $ts1, aibridge_truncate_log($res['body']));
		return $out;
	}
}
