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
 * Including this file is enough: it pulls its own lib dependencies.
 *
 * Usage:
 * \code
 * dol_include_once('/aibridge/class/AIBridge.class.php');
 *
 * // zero-config: no provider/model, the admin "Default models" tab decides
 * $result = AIBridge::chat('', array(
 *     array('role'=>'user', 'content'=>'Hello!'),
 * ), array('consumer'=>'mymodule'));
 * if ($result['ok']) {
 *     print $result['text'];		// normalized response
 * }
 *
 * // explicit provider (+optional model):
 * $result = AIBridge::chat('openai', $messages, array('consumer'=>'mymodule'));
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
 *   'finish_reason' => string,				// why the model stopped: 'stop' | 'length' | 'tool_calls'...
 *   'reasoning' => string,						// reasoning content when the model provides it
 *   'citations' => array,						// list of urls/labels when the model provides them
 *   'tool_calls' => array,						// tool requests, normalized: array('id','name','args'=>array)
 *												// (empty array when the model asked for no tool;
 *												// finish_reason is 'tool_calls' (openai dialect)
 *												// or 'tool_use' (anthropic dialect) in that case)
 *   'usage' => array('in'=>int, 'out'=>int),	// token usage
 *   'model' => string, 'provider' => string,	// what actually answered
 *   'ms' => int,								// wall-clock duration
 *   'raw' => array,							// decoded provider response, debug
 * )
 *
 * Tool-calling round-trip (since 1.3.0): pass 'tools'/'tool_choice' in $options
 * (dialect translation is up to you, see INTEGRATION.md), and feed the loop back
 * with normalized message shapes — connectors translate to their dialect:
 * \code
 * // assistant turn that requested tools (echo the tool_calls you received):
 * array('role'=>'assistant', 'content'=>string, 'tool_calls'=>array(
 *     array('id'=>'call_1', 'name'=>'dolibarr_list', 'args'=>array('object'=>'invoice')),
 * )),
 * // tool result turn (content is payload data: never html-cleaned):
 * array('role'=>'tool', 'tool_call_id'=>'call_1', 'content'=>string),
 * \endcode
 */

dol_include_once('/aibridge/lib/aibridge.lib.php');

class AIBridge
{
/**
 * Chat completion against any connected provider.
 *
 * @param	string	$provider	Provider code (e.g. 'openai', 'deepseek', 'custom2'...) as configured
 *								in the admin, or '' / null to use the default text model (admin
 *								"Default models" tab, or first active provider when not set)
 * @param	array	$messages	Array of array('role'=>system|user|assistant|tool, 'content'=>string|array of content parts);
 *								assistant turns may carry 'tool_calls' and tool-result turns carry
 *								'tool_call_id' (see the tool-calling round-trip in the file header)
	 * @param	array	$options	Optional: model, system, max_tokens (SOFT: approximate answer size,
	 *								converted to a words instruction and never sent to the provider as a
	 *								cap — see softMaxTokens), temperature, top_p, tools, tool_choice,
	 *								consumer (telemetry tag), timeout (s), clean_html_tags ('1' default)
 * @return	array				Normalized response (see file header)
 */
	public static function chat($provider, $messages, $options = array())
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler');

		// 'max_tokens' is SOFT guidance, never a provider-side cap: reasoning models spend their
		// reasoning tokens from the same budget, so a hard cap cuts the visible answer mid-string
		// (finish_reason=length) or even eats the whole of it. See softMaxTokens().
		$options = self::softMaxTokens($options);

		if ($provider === '' || $provider === null) {
			$def = aibridge_get_effective_default($db, 'chat');
			if (!count($def)) return array('ok'=>false, 'error'=>'AIBridge: no default text model available (connect a provider in AI-Bridge, or set one in its "Default models" tab)');
			$provider = $def['provider'];
			if (empty($options['model'])) $options['model'] = $def['model'];
		}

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
	 * Translate a caller's 'max_tokens' into soft guidance merged into the system message.
	 *
	 * Why not send the parameter: on reasoning models the provider counts the hidden reasoning
	 * tokens INSIDE that budget, so a hard cap truncates the visible answer mid-string (or with
	 * a tiny budget, leaves it empty) while still billing the tokens. The requested size is
	 * converted to a word-count instruction (~1.5 tokens per word) appended to 'system', and
	 * the parameter is dropped: the API call goes out without any output cap (the Anthropic
	 * connector still sends its protocol-required default of its own). The instruction is
	 * deterministic per value, so provider prompt caches keep hitting. Pure function (no
	 * network/DB) so it is unit-testable.
	 *
	 * @param	array	$options	Chat options, maybe carrying 'max_tokens' (number) and 'system' (string)
	 * @return	array				Same options without 'max_tokens', instruction merged into 'system'
	 */
	public static function softMaxTokens($options)
	{
		if (!isset($options['max_tokens']) || $options['max_tokens'] === '') return $options;
		$words = max(20, (int) round(((int) $options['max_tokens']) / 1.5));
		$instruction = 'Keep your final answer within approximately '.$words.' words.';
		$options['system'] = (isset($options['system']) && (string) $options['system'] !== '' ? ((string) $options['system']).' ' : '').$instruction;
		unset($options['max_tokens']);
		return $options;
	}

	/**
	 * Text embeddings (only OpenAI-compatible providers support them).
	 *
	 * @param	mixed	$input		String or array of strings
	 * @param	array	$options	Optional: provider ('' = default embeddings model, or
	 *								first active provider with a usable one), model, consumer, timeout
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
			// configured default first, then first active provider exposing a usable embeddings model
			$def = aibridge_get_default($db, 'embed');
			if (count($def)) {
				$prov = self::resolveProvider($def['provider']);
				if ($prov && empty($options['model'])) $options['model'] = $def['model'];
			}
			if (!$prov) {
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
	 * @param	string	$provider	Provider code of the image plugin ('falai'), or '' / null
	 *								to use the default image model
	 * @param	string	$prompt		Image description
	 * @param	array	$options	Optional: model, aspect, consumer, timeout
	 * @return	array				array('ok','url','width','height','seed','ms','raw') or array('ok'=>false,'error')
	 */
	public static function image($provider, $prompt, $options = array())
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'error'=>'AIBridge: no database handler');

		if ($provider === '' || $provider === null) {
			$def = aibridge_get_effective_default($db, 'image');
			if (!count($def)) return array('ok'=>false, 'error'=>'AIBridge: no default image model available (connect an image provider in AI-Bridge, or set one in its "Default models" tab)');
			$provider = $def['provider'];
			if (empty($options['model'])) $options['model'] = $def['model'];
		}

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
	 * Similarity between two embedding vectors (pure math, no network, no database).
	 * Every RAG consumer ends up comparing vectors: this is the shared primitive so
	 * each module does not ship (and debug) its own copy (decision D20).
	 *
	 * @param	array	$v1			First vector (array of floats)
	 * @param	array	$v2			Second vector (array of floats)
	 * @param	string	$metric		'cosine' (the only metric for now)
	 * @return	array				array('ok'=>bool, 'sim'=>float, 'error'=>string)
	 *								fails (ok=false) on unknown metric, non-array/empty
	 *								vectors, dimension mismatch or zero magnitude
	 */
	public static function emb_similarity($v1, $v2, $metric = 'cosine')
	{
		if ($metric !== 'cosine') return array('ok'=>false, 'sim'=>0.0, 'error'=>'AIBridge: unknown metric "'.$metric.'" (supported: cosine)');
		if (!is_array($v1) || !count($v1) || !is_array($v2) || !count($v2)) {
			return array('ok'=>false, 'sim'=>0.0, 'error'=>'AIBridge: vectors must be non-empty arrays of numbers');
		}
		if (count($v1) != count($v2)) {
			return array('ok'=>false, 'sim'=>0.0, 'error'=>'AIBridge: vectors have different dimensions ('.count($v1).' vs '.count($v2).')');
		}

		$dot = 0.0;
		foreach ($v1 as $k => $x) {
			if (!isset($v2[$k])) return array('ok'=>false, 'sim'=>0.0, 'error'=>'AIBridge: non-numeric vector component');
			$dot += $x * $v2[$k];
		}
		$mag1 = self::vectorMagnitude($v1);
		$mag2 = self::vectorMagnitude($v2);
		if ($mag1 == 0.0 || $mag2 == 0.0) {
			return array('ok'=>false, 'sim'=>0.0, 'error'=>'AIBridge: zero-magnitude vector is not comparable');
		}

		return array('ok'=>true, 'sim'=>(float) ($dot / ($mag1 * $mag2)), 'error'=>'');
	}

	/**
	 * Rank a set of candidate embedding vectors by similarity to a reference vector
	 * (pure math, no network, no database). Returns every candidate with its score,
	 * best first; keys of $candidates are preserved in 'i' so the caller can map the
	 * results back to its own rows (article id, chunk id...). Grouping/semantic
	 * top-N is the consumer's business; this is just the ranking primitive.
	 *
	 * @param	array	$vector			Reference vector (array of floats)
	 * @param	array	$candidates		Array of vectors (list or map; keys kept in results)
	 * @param	string	$metric			'cosine' (the only metric for now)
	 * @param	int		$top			Keep only the first N results (0 = keep all)
	 * @return	array					array('ok'=>bool, 'results'=>array of array('i'=>key, 'sim'=>float), 'error'=>string)
	 *									fails (ok=false) when $vector or any candidate is not
	 *									comparable (see emb_similarity); empty $candidates is ok
	 */
	public static function emb_most_similar($vector, $candidates, $metric = 'cosine', $top = 0)
	{
		if (!is_array($candidates)) $candidates = array();

		$results = array();
		foreach ($candidates as $i => $cand) {
			$sim = self::emb_similarity($vector, $cand, $metric);
			if (!$sim['ok']) return array('ok'=>false, 'results'=>array(), 'error'=>'candidate "'.$i.'": '.$sim['error']);
			$results[] = array('i'=>$i, 'sim'=>$sim['sim']);
		}

		usort($results, function ($a, $b) {
			if ($a['sim'] == $b['sim']) return 0;
			return $a['sim'] > $b['sim'] ? -1 : 1;
		});

		if ($top > 0) $results = array_slice($results, 0, (int) $top);
		return array('ok'=>true, 'results'=>$results, 'error'=>'');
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
					'price_in'		=> $m['price_in'],
					'price_out'		=> $m['price_out'],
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
	 * What answers a facade call without explicit provider for a verb: the
	 * admin-configured default ("Default models" tab) or, when not set, the first
	 * active provider with a usable model of that kind. Useful to show "answering
	 * with: X" in consumer modules, and to know if AI is available at all.
	 *
	 * @param	string	$verb	'chat', 'image' or 'embed'
	 * @return	array	array('ok'=>bool, 'provider'=>string, 'model'=>string, 'source'=>'setting'|'auto'|'')
	 */
	public static function defaultModel($verb = 'chat')
	{
		global $db;
		if (!is_object($db)) return array('ok'=>false, 'provider'=>'', 'model'=>'', 'source'=>'');
		$def = aibridge_get_effective_default($db, $verb);
		if (!count($def)) return array('ok'=>false, 'provider'=>'', 'model'=>'', 'source'=>'');
		return array('ok'=>true, 'provider'=>$def['provider'], 'model'=>$def['model'], 'source'=>$def['source']);
	}

	/**
	 * Euclidean magnitude of a vector (helper for the emb_* primitives)
	 *
	 * @param	array	$vector		Vector (array of numbers)
	 * @return	float
	 */
	protected static function vectorMagnitude($vector)
	{
		$sum = 0.0;
		foreach ($vector as $x) $sum += $x * $x;
		return sqrt($sum);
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
