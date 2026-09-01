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
 * \file		htdocs/custom/aibridge/class/AIBridge.class.php
 * \ingroup	aibridge
 * \brief		The stable public facade of AI-Bridge (@stable, semver applies here).
 *
 * Consumer modules (assistants, ticketplus, ai-writer, your module...) should
 * ONLY rely on this class. Everything else in the module is @internal.
 *
 * Usage:
 * \code
 * dol_include_once('/aibridge/class/AIBridge.class.php');
 * $result = AIBridge::chat('openai', array(
 *     array('role'=>'user', 'content'=>'Hello!'),
 * ), array('consumer'=>'mymodule'));
 * if ($result['ok']) {
 *     print $result['text'];		// normalized response
 * }
 *
 * // pick a provider+model for a feature config (chatbot, writer...):
 * $list = AIBridge::models('conversation');	// usable models of active providers
 * foreach ($list['models'] as $m) {
 *     // $m['provider'] . ' - ' . $m['model']  (def=1 marks the provider default)
 * }
 * $result = AIBridge::chat($m['provider'], $messages, array('model'=>$m['model'], 'consumer'=>'mymodule'));
 * \endcode
 *
 * Normalized chat response:
 * array(
 *   'ok' => bool, 'error' => string,			// error is set only when ok == false
 *   'text' => string,							// main answer
 *   'reasoning' => string,						// reasoning content when the model provides it
 *   'citations' => array,						// list of urls/labels when the model provides them
 *   'usage' => array('in'=>int, 'out'=>int),	// token usage
 *   'model' => string, 'provider' => string,	// what actually answered
 *   'ms' => int,								// wall-clock duration
 *   'raw' => array,							// decoded provider response, debug
 * )
 */
class AIBridge
{
	/**
	 * Chat completion against any connected provider.
	 *
	 * @param	string	$provider	Provider code (e.g. 'openai', 'deepseek', 'custom2'...) as configured in the admin
	 * @param	array	$messages	Array of array('role'=>system|user|assistant, 'content'=>string|array of content parts)
	 * @param	array	$options	Optional: model, system, max_tokens, temperature, top_p, tools, tool_choice,
	 *								consumer (telemetry tag), timeout (s), clean_html_tags ('1' default)
	 * @return	array				Normalized response (see file header)
	 */
	public static function chat($provider, $messages, $options = array())
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler');

		$prov = self::resolveProvider($provider);
		if (!is_array($prov)) return array('ok'=>false, 'error'=>'AIBridge: provider "'.$provider.'" not found or not active for this entity');

		if ($prov['protocol'] == 'plugin_falai') {
			return array('ok'=>false, 'error'=>'AIBridge: "'.$provider.'" is an image generation plugin, use AIBridge::image()');
		}

		// model resolution: caller > provider default > first usable conversation model
		if (empty($options['model'])) {
			$model = self::resolveModel($prov);
			if ($model === '') return array('ok'=>false, 'error'=>'AIBridge: no usable model for provider "'.$provider.'"');
			$options['model'] = $model;
		}

		$conn = aibridge_get_connector($prov);
		if (!$conn) return array('ok'=>false, 'error'=>'AIBridge: unknown protocol "'.$prov['protocol'].'"');

		return $conn->chat($prov, $messages, $options);
	}

	/**
	 * Text embeddings (only OpenAI-compatible providers support them).
	 *
	 * @param	mixed	$input		String or array of strings
	 * @param	array	$options	Optional: provider, model, consumer, timeout
	 * @return	array				array('ok','vectors'=>array of float arrays,'usage','ms','raw') or array('ok'=>false,'error')
	 */
	public static function embed($input, $options = array())
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler');

		$provider = !empty($options['provider']) ? $options['provider'] : '';
		$prov = null;

		if ($provider !== '') {
			$prov = self::resolveProvider($provider);
			if (!$prov) return array('ok'=>false, 'error'=>'AIBridge: provider "'.$provider.'" not found or not active for this entity');
		} else {
			// first active provider exposing a usable embeddings model
			foreach (self::getProviders(true) as $candidate) {
				$models = aibridge_get_models($db, $candidate['rowid'], true, 'embeddings');
				if (count($models)) {
					$prov = $candidate;
					if (empty($options['model'])) {
						$keys = array_keys($models);
						$options['model'] = $keys[0];
					}
					break;
				}
			}
			if (!$prov) return array('ok'=>false, 'error'=>'AIBridge: no active provider with a usable embeddings model');
		}

		if (empty($options['model'])) {
			$models = aibridge_get_models($db, $prov['rowid'], true, 'embeddings');
			if (!count($models)) return array('ok'=>false, 'error'=>'AIBridge: no usable embeddings model for "'.$prov['code'].'"');
			$keys = array_keys($models);
			$options['model'] = $keys[0];
		}

		$conn = aibridge_get_connector($prov);
		if (!$conn) return array('ok'=>false, 'error'=>'AIBridge: unknown protocol "'.$prov['protocol'].'"');

		$prov['api_key'] = aibridge_get_provider_key($prov['code']);
		return $conn->embed($prov, $input, $options);
	}

	/**
	 * Image generation through a multimedia plugin (fal.ai).
	 *
	 * @param	string	$provider	Provider code of the image plugin ('falai')
	 * @param	string	$prompt		Image description
	 * @param	array	$options	Optional: model, aspect, consumer, timeout
	 * @return	array				array('ok','url','width','height','seed','ms','raw') or array('ok'=>false,'error')
	 */
	public static function image($provider, $prompt, $options = array())
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler');

		$prov = self::resolveProvider($provider);
		if (!is_array($prov)) return array('ok'=>false, 'error'=>'AIBridge: provider "'.$provider.'" not found or not active for this entity');
		if ($prov['protocol'] != 'plugin_falai') {
			return array('ok'=>false, 'error'=>'AIBridge: "'.$provider.'" does not support image generation');
		}

		if (empty($options['model'])) {
			$options['model'] = self::resolveModel($prov, 'image-gen');
			if ($options['model'] === '') return array('ok'=>false, 'error'=>'AIBridge: no usable image model for "'.$provider.'"');
		}

		// resolve the per-model endpoint from the models table (fal models have no standard url)
		$models = aibridge_get_models($db, $prov['rowid'], false, 'image-gen');
		$model_key = strpos($options['model'], '|') !== false ? explode('|', $options['model'])[1] : $options['model'];
		if (isset($models[$model_key]) && !empty($models[$model_key]['endpoint'])) {
			$options['endpoint'] = $models[$model_key]['endpoint'];
		}

		$conn = aibridge_get_connector($prov);
		if (!$conn) return array('ok'=>false, 'error'=>'AIBridge: unknown protocol "'.$prov['protocol'].'"');

		return $conn->textToImage($prov, $prompt, $options);
	}

	/**
	 * List usable models across active providers, to build pickers
	 * ("which models can I use?"). Flat list, one entry per provider+model.
	 *
	 * @param	string	$type		Model type filter ('conversation', 'embeddings', 'image-gen', '' = all types)
	 * @param	string	$provider	Optional: restrict to one provider code
	 * @return	array				array('ok'=>bool, 'error'=>string, 'models'=>array of
	 *								array('provider','provider_label','model','def',type,vision,reasoning,web_search,context,max_output))
	 */
	public static function models($type = 'conversation', $provider = '')
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler', 'models'=>array());

		if ($provider !== '') {
			$prov = self::resolveProvider($provider);
			if (!is_array($prov)) return array('ok'=>false, 'error'=>'AIBridge: provider "'.$provider.'" not found or not active for this entity', 'models'=>array());
			$providers = array($prov);
		} else {
			$providers = aibridge_get_providers($db, true);
		}

		$result = array();
		foreach ($providers as $prov) {
			$rows = aibridge_get_models($db, $prov['rowid'], true, $type);
			foreach ($rows as $id => $m) {
				$result[] = array(
					'provider'		=> $prov['code'],
					'provider_label'=> $prov['label'],
					'model'			=> $id,
					'def'			=> ($prov['def_model'] === $id),
					'type'			=> $m['type'],
					'vision'		=> $m['vision'],
					'reasoning'		=> $m['reasoning'],
					'web_search'	=> $m['web_search'],
					'context'		=> $m['context'],
					'max_output'	=> $m['max_output'],
				);
			}
		}
		return array('ok'=>true, 'error'=>'', 'models'=>$result);
	}

	/**
	 * List the models of a provider.
	 *
	 * @param	string	$provider	Provider code
	 * @param	bool	$live		true to query the provider endpoint live (needs a valid key)
	 * @return	array				array('ok'=>bool, 'error'=>string, 'source'=>'db'|'live', 'models'=>array model_id => caps array)
	 */
	public static function listModels($provider, $live = false)
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler', 'source'=>'', 'models'=>array());

		$prov = self::resolveProvider($provider, false);
		if (!is_array($prov)) return array('ok'=>false, 'error'=>'AIBridge: provider "'.$provider.'" not found for this entity', 'source'=>'', 'models'=>array());

		if ($live && $prov['protocol'] != 'plugin_falai') {
			$prov['api_key'] = aibridge_get_provider_key($prov['code']);
			if ($prov['api_key'] === '') return array('ok'=>false, 'error'=>'AIBridge: no API key for "'.$provider.'"', 'source'=>'', 'models'=>array());
			$conn = aibridge_get_connector($prov);
			if ($conn) {
				$res = $conn->listModels($prov);
				if ($res['ok']) {
					$models = array();
					foreach ($res['models'] as $id) $models[$id] = array('model'=>$id, 'type'=>'conversation');
					return array('ok'=>true, 'error'=>'', 'source'=>'live', 'models'=>$models);
				}
				return array('ok'=>false, 'error'=>$res['error'], 'source'=>'live', 'models'=>array());
			}
		}

		$rows = aibridge_get_models($db, $prov['rowid']);
		return array('ok'=>true, 'error'=>'', 'source'=>'db', 'models'=>$rows);
	}

	/**
	 * Return the connected provider rows of the current entity (with their api key).
	 *
	 * @param	bool	$only_active	Only active providers
	 * @return	array
	 */
	public static function getProviders($only_active = true)
	{
		global $db;
		if (!is_object($db)) return array();
		$rows = aibridge_get_providers($db, $only_active);
		foreach ($rows as $i => $r) {
			$rows[$i]['api_key'] = aibridge_get_provider_key($r['code']);
		}
		return $rows;
	}

	/**
	 * Return the default model of a provider ('' if none)
	 *
	 * @param	string	$provider	Provider code
	 * @return	string
	 */
	public static function getDefaultModel($provider)
	{
		$prov = self::resolveProvider($provider, false);
		return is_array($prov) ? $prov['def_model'] : '';
	}

	/**
	 * Resolve a provider code to its full config (with api key), checking entity + active state
	 *
	 * @param	string	$provider		Provider code
	 * @param	bool	$check_active	Also require active = 1
	 * @return	array|null
	 */
	protected static function resolveProvider($provider, $check_active = true)
	{
		global $db;
		$prov = aibridge_get_provider($db, $provider);
		if (!is_array($prov)) return null;
		if ($check_active && empty($prov['active'])) return null;
		$prov['api_key'] = aibridge_get_provider_key($prov['code']);
		if ($prov['api_key'] === '') return null;
		return $prov;
	}

	/**
	 * Resolve the model to use when the caller doesn't say: provider default,
	 * or first usable model of the wanted type
	 *
	 * @param	array	$prov	Provider config
	 * @param	string	$type	Model type wanted ('conversation' default)
	 * @return	string
	 */
	protected static function resolveModel($prov, $type = 'conversation')
	{
		global $db;
		if (!empty($prov['def_model'])) {
			$rows = aibridge_get_models($db, $prov['rowid'], true);
			if (!isset($rows[$prov['def_model']])) {
				// default model not usable (or unknown): fall through to the first usable one
			} else {
				return $prov['def_model'];
			}
		}
		$rows = aibridge_get_models($db, $prov['rowid'], true, $type);
		if (!count($rows) && $type != 'conversation') $rows = aibridge_get_models($db, $prov['rowid'], true);
		if (!count($rows)) return '';
		$keys = array_keys($rows);
		return $keys[0];
	}
}
