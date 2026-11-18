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
 * \file		htdocs/custom/aibridge/lib/aibridge.lib.php
 * \ingroup	aibridge
 * \brief		Entity-aware data-access helpers for providers, models and call telemetry.
 *
 * Every query here filters by $conf->entity (multi-company correct from day 1)
 * and escapes user input through $db->escape(). This library is @internal:
 * consumer modules must go through the AIBridge facade only.
 */

dol_include_once('/aibridge/lib/aibridge_presets.lib.php');

/**
 * Return the llx_const name holding the API key of a provider.
 * Constants ending with "_KEY" are automatically encrypted by Dolibarr
 * on save (dolibarr_set_const) and decrypted on load ($conf->global).
 *
 * @param	string	$code	Provider code (alnum, lowercase)
 * @return	string
 */
function aibridge_const_name($code)
{
	$code = strtoupper(preg_replace('/[^a-z0-9]/i', '', $code));
	return 'AIBRIDGE_'.$code.'_API_KEY';
}

/**
 * Return the decrypted API key of a provider for the current entity ('' if none)
 *
 * @param	string	$code	Provider code
 * @return	string
 */
function aibridge_get_provider_key($code)
{
	global $conf;
	$name = aibridge_const_name($code);
	return isset($conf->global->$name) ? (string) $conf->global->$name : '';
}

/**
 * Save (encrypted by core) the API key of a provider for the current entity
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$code	Provider code
 * @param	string	$key	API key
 * @return	int					1 if OK, -1 if KO
 */
function aibridge_set_provider_key($db, $code, $key)
{
	global $conf;
	return dolibarr_set_const($db, aibridge_const_name($code), $key, 'chaine', 0, 'AI-Bridge provider API key (auto-encrypted)', $conf->entity);
}

/**
 * Delete the API key constant of a provider for the current entity
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$code	Provider code
 * @return	int					1 if OK, -1 if KO
 */
function aibridge_del_provider_key($db, $code)
{
	global $conf;
	return dolibarr_del_const($db, aibridge_const_name($code), $conf->entity);
}

/**
 * Return provider rows of the current entity, as associative arrays
 *
 * @param	DoliDB	$db				Database handler
 * @param	bool	$only_active	Only active providers
 * @param	string	$code			Return only this provider code
 * @return	array									Array of provider arrays (empty on error)
 */
function aibridge_get_providers($db, $only_active = false, $code = '')
{
	global $conf;

	$providers = array();
	$sql = "SELECT rowid, code, label, protocol, base_url, url_get_key, is_preset, active, def_model, datec, tms"
		." FROM ".MAIN_DB_PREFIX."aibridge_providers"
		." WHERE entity = ".(int) $conf->entity;
	if ($only_active) $sql .= " AND active = 1";
	if ($code !== '') $sql .= " AND code = '".$db->escape($code)."'";
	$sql .= " ORDER BY label ASC";

	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog('AIBridge -- aibridge_get_providers error: '.$db->lasterror(), LOG_ERR);
		return $providers;
	}
	while ($obj = $db->fetch_object($resql)) {
		$providers[] = array(
			'rowid'			=> (int) $obj->rowid,
			'code'			=> $obj->code,
			'label'			=> $obj->label,
			'protocol'		=> $obj->protocol,
			'base_url'		=> $obj->base_url,
			'url_get_key'	=> $obj->url_get_key,
			'is_preset'		=> (int) $obj->is_preset,
			'active'		=> (int) $obj->active,
			'def_model'		=> $obj->def_model,
			'datec'			=> $obj->datec,
			'tms'			=> $obj->tms,
			// added by callers when needed:
			//'api_key'		=> ...
		);
	}
	return $providers;
}

/**
 * Return one provider row (or null)
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$code	Provider code
 * @return	array|null
 */
function aibridge_get_provider($db, $code)
{
	$rows = aibridge_get_providers($db, false, $code);
	return count($rows) ? $rows[0] : null;
}

/**
 * Insert or update the provider row of the current entity from a preset
 * (or from explicit custom data), saving also its API key.
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$code		Provider code
 * @param	string	$key		API key
 * @param	array	$custom		Overrides for custom providers: label, protocol, base_url, url_get_key
 * @return	int						Provider rowid, -1 on error
 */
function aibridge_upsert_provider($db, $code, $key, $custom = array())
{
	global $conf, $user;

	$code = preg_replace('/[^a-z0-9]/i', '', $code);
	if ($code == '') return -1;

	$preset = aibridge_preset($code);
	$existing = aibridge_get_provider($db, $code);

	// field precedence: explicit custom data > preset > existing row (rekey of a
	// custom provider must NOT reset its data) > sane defaults
	$label		= !empty($custom['label']) ? $custom['label'] : ($preset ? $preset['label'] : ($existing ? $existing['label'] : $code));
	$protocol	= !empty($custom['protocol']) ? $custom['protocol'] : ($preset ? $preset['protocol'] : ($existing ? $existing['protocol'] : 'openai_compatible'));
	$base_url	= !empty($custom['base_url']) ? trim($custom['base_url']) : ($preset ? $preset['base_url'] : ($existing ? $existing['base_url'] : ''));
	$url_get_key= !empty($custom['url_get_key']) ? $custom['url_get_key'] : ($preset ? $preset['url_get_key'] : ($existing ? $existing['url_get_key'] : ''));
	$is_preset	= $preset ? 1 : (empty($custom) ? 1 : 0);
	$def_model	= $preset && !empty($preset['def_model']) ? $preset['def_model'] : '';

	// Save the API key first (encrypted by core because the const name ends with _KEY)
	if ($key !== '' && aibridge_set_provider_key($db, $code, $key) < 0) {
		dol_syslog('AIBridge -- aibridge_upsert_provider: error saving key const for '.$code, LOG_ERR);
		return -1;
	}

	$now = dol_now();
	if ($existing) {
		$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_providers SET"
			." label = '".$db->escape($label)."'"
			.", protocol = '".$db->escape($protocol)."'"
			.", base_url = '".$db->escape($base_url)."'"
			.", url_get_key = '".$db->escape($url_get_key)."'"
			.", is_preset = ".(int) $is_preset
			." WHERE rowid = ".(int) $existing['rowid']." AND entity = ".(int) $conf->entity;
		$resql = $db->query($sql);
		return $resql ? (int) $existing['rowid'] : -1;
	}

	$sql = "INSERT INTO ".MAIN_DB_PREFIX."aibridge_providers"
		." (entity, code, label, protocol, base_url, url_get_key, is_preset, active, def_model, datec)"
		." VALUES (".(int) $conf->entity
		.", '".$db->escape($code)."'"
		.", '".$db->escape($label)."'"
		.", '".$db->escape($protocol)."'"
		.", '".$db->escape($base_url)."'"
		.", '".$db->escape($url_get_key)."'"
		.", ".(int) $is_preset
		.", 0"
		.", '".$db->escape($def_model)."'"
		.", '".$db->idate($now)."')";
	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog('AIBridge -- aibridge_upsert_provider insert error: '.$db->lasterror(), LOG_ERR);
		return -1;
	}
	return (int) $db->last_insert_id(MAIN_DB_PREFIX."aibridge_providers");
}

/**
 * Set provider active flag
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$rowid		Provider rowid
 * @param	bool	$active		New state
 * @return	bool
 */
function aibridge_set_provider_active($db, $rowid, $active)
{
	global $conf;
	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_providers SET active = ".($active ? 1 : 0)
		." WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity;
	return $db->query($sql) ? true : false;
}

/**
 * Set provider default model (checking it exists for the provider)
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$rowid		Provider rowid
 * @param	string	$model		Model id
 * @return	bool
 */
function aibridge_set_provider_def_model($db, $rowid, $model)
{
	global $conf;
	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_providers SET def_model = '".$db->escape($model)."'"
		." WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity;
	return $db->query($sql) ? true : false;
}

// == per-verb default models (consumer-agnostic routing of the facade)

/**
 * Const name holding the default "provider|model" of a facade verb
 *
 * @param	string	$verb	'chat', 'image' or 'embed'
 * @return	string
 */
function aibridge_def_const($verb)
{
	$verb = strtolower(preg_replace('/[^a-z]/i', '', $verb));
	return 'AIBRIDGE_DEF_MODEL_'.strtoupper($verb);
}

/**
 * Model type routed by each facade verb
 *
 * @param	string	$verb	'chat', 'image' or 'embed'
 * @return	string			'conversation', 'image-gen' or 'embeddings'
 */
function aibridge_def_type($verb)
{
	$types = array('chat'=>'conversation', 'image'=>'image-gen', 'embed'=>'embeddings');
	$verb = strtolower($verb);
	return isset($types[$verb]) ? $types[$verb] : '';
}

/**
 * Read a plain (non encrypted) per-entity const value straight from llx_const.
 * Bypasses $conf->global, which is not refreshed when a const is saved in the same request.
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$name	Const name
 * @return	string
 */
function aibridge_read_const($db, $name)
{
	global $conf;
	$sql = "SELECT value FROM ".MAIN_DB_PREFIX."const"
		." WHERE name = '".$db->escape($name)."' AND entity = ".(int) $conf->entity;
	$resql = $db->query($sql);
	if (!$resql) return '';
	$obj = $db->fetch_object($resql);
	return $obj ? (string) $obj->value : '';
}

/**
 * Get the configured default of a verb, validated: the provider must be connected,
 * active, with a key and the model must be usable for the verb type. Anything stale
 * (provider disabled, model gone) returns an empty array so callers fall back to auto.
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$verb	'chat', 'image' or 'embed'
 * @return	array			array('provider'=>code, 'model'=>id) or array()
 */
function aibridge_get_default($db, $verb)
{
	$type = aibridge_def_type($verb);
	if ($type === '') return array();

	$raw = aibridge_read_const($db, aibridge_def_const($verb));
	if ($raw === '' || strpos($raw, '|') === false) return array();
	list($code, $model) = explode('|', $raw, 2);

	$prov = aibridge_get_provider($db, $code);
	if (!is_array($prov) || empty($prov['active'])) return array();
	if (aibridge_get_provider_key($code) === '') return array();

	$models = aibridge_get_models($db, $prov['rowid'], true, $type);
	if (!isset($models[$model])) return array();

	return array('provider'=>$code, 'model'=>$model);
}

/**
 * Set ('provider','model') or clear ('','') the default of a verb for the current entity
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$verb		'chat', 'image' or 'embed'
 * @param	string	$provider	Provider code ('' to clear)
 * @param	string	$model		Model id ('' to clear)
 * @return	bool
 */
function aibridge_set_default($db, $verb, $provider, $model)
{
	global $conf;
	require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php'; // dolibarr_set_const / dolibarr_del_const live here

	$name = aibridge_def_const($verb);
	if ($provider === '' || $model === '') {
		dolibarr_del_const($db, $name, $conf->entity);
		return true; // not found is fine: the goal is that it is gone
	}
	return dolibarr_set_const($db, $name, $provider.'|'.$model, 'chaine', 0, 'AI-Bridge default model per AI task', $conf->entity) > 0;
}

/**
 * What actually answers a facade call without explicit provider: the validated setting
 * if present ('setting'), else the first active provider with a usable model of the
 * verb type ('auto'). Empty array when nothing is available at all.
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$verb	'chat', 'image' or 'embed'
 * @return	array			array('provider','model','source') or array()
 */
function aibridge_get_effective_default($db, $verb)
{
	$type = aibridge_def_type($verb);
	if ($type === '') return array();

	$def = aibridge_get_default($db, $verb);
	if (count($def)) {
		$def['source'] = 'setting';
		return $def;
	}

	foreach (aibridge_get_providers($db, true) as $prov) {
		// image generation only exists on multimedia plugins; chat never runs on them
		$is_plugin = ($prov['protocol'] == 'plugin_falai');
		if (($verb == 'image') != $is_plugin) continue;
		if (aibridge_get_provider_key($prov['code']) === '') continue;

		$models = aibridge_get_models($db, $prov['rowid'], true, $type);
		if (!count($models)) continue;

		if (!empty($prov['def_model']) && isset($models[$prov['def_model']])) {
			return array('provider'=>$prov['code'], 'model'=>$prov['def_model'], 'source'=>'auto');
		}
		$keys = array_keys($models);
		return array('provider'=>$prov['code'], 'model'=>$keys[0], 'source'=>'auto');
	}
	return array();
}

// == one-click import of API keys saved by other AI modules (transition helper)

/**
 * Map of module => provider_code => const name for keys saved by other AI modules
 * of this instance that can be imported as AI-Bridge providers.
 *
 * @return	array
 */
function aibridge_import_key_map()
{
	return array(
		'assistants' => array(
			'label' => 'Assistants',
			'keys' => array(
				'openai'	 => 'ASSISTANTS_OPENAI_API_KEY',
				'anthropic'	 => 'ASSISTANTS_ANTHROPIC_API_KEY',
				'perplexity' => 'ASSISTANTS_PERPLEXITY_API_KEY',
				'deepseek'	 => 'ASSISTANTS_DEEPSEEK_API_KEY',
				'mistral'	 => 'ASSISTANTS_MISTRAL_API_KEY',
				'falai'		 => 'ASSISTANTS_FALAI_API_KEY',
			),
		),
		'aiwriter' => array(
			'label' => 'AI Writer',
			'keys' => array(
				'openai'	 => 'AIWRITER_OPENAI_API_KEY',
				'anthropic'	 => 'AIWRITER_ANTHROPIC_API_KEY',
				'perplexity' => 'AIWRITER_PERPLEXITY_API_KEY',
				'deepseek'	 => 'AIWRITER_DEEPSEEK_API_KEY',
				'mistral'	 => 'AIWRITER_MISTRAL_API_KEY',
			),
		),
		'ticketplus' => array(
			'label' => 'TicketPlus',
			'keys' => array(
				'openai' => 'TICKETPLUS_MODULE_SETT_AI_01',
			),
			'obfuscated' => true,
		),
	);
}

/**
 * Self-inverse "obfuscation" used by legacy ticketplus/assistants installs to store
 * keys at rest (previous era to the core auto-encryption of *_KEY constants).
 * Applying the same transformation recovers the real key.
 *
 * @param	string	$key	Key as stored by the legacy module
 * @return	string
 */
function aibridge_deobfuscate_legacy_key($key)
{
	if (substr($key, 0, 3) != 'sk-' || strlen($key) < 30) return $key;
	$code = substr($key, 3);
	$rcode = strrev($code);
	return 'sk-'.substr($rcode, 24).substr($rcode, 0, 24);
}

/**
 * Masked preview of a key for display purposes
 *
 * @param	string	$key	API key
 * @return	string
 */
function aibridge_mask_key($key)
{
	$n = strlen($key);
	if ($n <= 8) return str_repeat('*', max(4, $n));
	return substr($key, 0, 3).'...'.substr($key, -4);
}

/**
 * Detect importable keys: entries of other AI modules with a non-empty saved key
 * whose provider preset exists and is not connected yet in AI-Bridge (current entity).
 * Source constants are never modified by the import.
 *
 * @param	DoliDB	$db		Database handler
 * @return	array			Rows array('module','module_label','code','masked')
 */
function aibridge_import_detect($db)
{
	$connected = array();
	foreach (aibridge_get_providers($db) as $p) $connected[$p['code']] = true;

	$rows = array();
	foreach (aibridge_import_key_map() as $module => $mdef) {
		foreach ($mdef['keys'] as $code => $const) {
			if (isset($connected[$code])) continue; // already managed here: nothing to import
			if (!aibridge_preset($code)) continue;
			$key = aibridge_read_import_key($module, $const);
			if ($key === '') continue;
			if (!empty($mdef['obfuscated'])) $key = aibridge_deobfuscate_legacy_key($key);
			$rows[] = array(
				'module' => $module,
				'module_label' => $mdef['label'],
				'code' => $code,
				'masked' => aibridge_mask_key($key),
			);
		}
	}
	return $rows;
}

/**
 * Read (and deobfuscate when the source module needs it) an importable key of another module
 *
 * @param	string	$module		Module key of aibridge_import_key_map()
 * @param	string	$const		Const name
 * @return	string				Real API key ('' when not set)
 */
function aibridge_read_import_key($module, $const)
{
	global $conf;
	$map = aibridge_import_key_map();
	$key = isset($conf->global->$const) ? trim((string) $conf->global->$const) : '';
	if ($key === '') return '';
	if (!empty($map[$module]['obfuscated'])) $key = aibridge_deobfuscate_legacy_key($key);
	return $key;
}

/**
 * Import one detected key: connect the provider (upsert + model sync + activate),
 * leaving the source module const untouched.
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$module		Module key of aibridge_import_key_map()
 * @param	string	$code		Provider code (preset key)
 * @return	array				array('ok','error','n_models','label')
 */
function aibridge_import_connect($db, $module, $code)
{
	$map = aibridge_import_key_map();
	if (!isset($map[$module]['keys'][$code]) || !aibridge_preset($code)) {
		return array('ok'=>false, 'error'=>'Unknown import source', 'n_models'=>0, 'label'=>'');
	}
	$key = aibridge_read_import_key($module, $map[$module]['keys'][$code]);
	if ($key === '') return array('ok'=>false, 'error'=>'Source key is empty', 'n_models'=>0, 'label'=>'');

	$rowid = aibridge_upsert_provider($db, $code, $key);
	if ($rowid <= 0) return array('ok'=>false, 'error'=>'Error saving provider', 'n_models'=>0, 'label'=>'');

	$prov = aibridge_get_provider($db, $code);
	$sync = aibridge_sync_models($db, $prov, $key);
	if ($sync['ok']) aibridge_set_provider_active($db, $rowid, true);

	return array('ok'=>$sync['ok'], 'error'=>$sync['error'], 'n_models'=>$sync['n_models'], 'label'=>$prov['label']);
}

/**
 * Max accepted size (raw bytes) of a provider logo upload/seed
 *
 * @return	int
 */
function aibridge_logo_max_bytes()
{
	return 102400;
}

/**
 * Sniff the image format of raw logo bytes ('png', 'svg' or '' if unknown/rejected).
 * SVG is rejected if it embeds script-ish content: we always render it through an
 * <img src="data:..."> (no script execution there), this is defense in depth.
 *
 * @param	string	$bytes	Raw image bytes
 * @return	string
 */
function aibridge_sniff_logo_format($bytes)
{
	if (!is_string($bytes) || $bytes === '' || strlen($bytes) > aibridge_logo_max_bytes()) return '';
	if (strncmp($bytes, "\x89PNG\r\n\x1a\n", 8) === 0) return 'png';
	$head = strtolower(substr($bytes, 0, 2048));
	if (strpos($head, '<svg') !== false && strpos($head, '<script') === false
		&& strpos($head, 'javascript:') === false && strpos($bytes, '<?php') === false) {
		return 'svg';
	}
	return '';
}

/**
 * Build the inline data URI of a logo (safe for untrusted SVG: script tags
 * are not executed inside an <img> context)
 *
 * @param	string	$format	'png' or 'svg'
 * @param	string	$b64	Base64 of the image bytes
 * @return	string			Data URI, or '' if empty/unknown format
 */
function aibridge_provider_logo_datauri($format, $b64)
{
	if ($b64 === '' || ($format != 'png' && $format != 'svg')) return '';
	return 'data:image/'.($format == 'png' ? 'png' : 'svg+xml').';base64,'.$b64;
}

/**
 * Return the logo of a provider: DB value first, seed file (img/providers/<code>.svg|png)
 * as bootstrap fallback. The DB is the single source of truth once seeded (so a
 * remote presets updater can push new logo data directly).
 *
 * @param	DoliDB	$db		Database handler
 * @param	string	$code	Provider code
 * @return	array|null		array('format'=>'png|svg', 'base64'=>..., 'datauri'=>..., 'source'=>'db'|'seed') or null
 */
function aibridge_get_provider_logo($db, $code)
{
	global $conf;

	$code = preg_replace('/[^a-z0-9]/i', '', $code);
	if ($code === '') return null;

	$sql = "SELECT logo_format, logo FROM ".MAIN_DB_PREFIX."aibridge_providers"
		." WHERE entity = ".(int) $conf->entity." AND code = '".$db->escape($code)."'"
		." AND logo IS NOT NULL AND logo != ''";
	$resql = $db->query($sql);
	if ($resql && ($obj = $db->fetch_object($resql))) {
		$datauri = aibridge_provider_logo_datauri($obj->logo_format, $obj->logo);
		if ($datauri !== '') {
			return array('format'=>$obj->logo_format, 'base64'=>$obj->logo, 'datauri'=>$datauri, 'source'=>'db');
		}
	}

	// bootstrap fallback: bundled seed file (not written to DB here, admin-side seeding does that)
	$path = dol_buildpath('/aibridge/img/providers/'.$code.'.svg', 0);
	if (!file_exists($path)) $path = dol_buildpath('/aibridge/img/providers/'.$code.'.png', 0);
	if (file_exists($path)) {
		$bytes = (string) file_get_contents($path);
		$format = aibridge_sniff_logo_format($bytes);
		if ($format !== '') {
			$b64 = base64_encode($bytes);
			return array('format'=>$format, 'base64'=>$b64, 'datauri'=>aibridge_provider_logo_datauri($format, $b64), 'source'=>'seed');
		}
	}

	return null;
}

/**
 * Store the logo of a provider (base64 + format, entity-checked)
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$rowid	Provider rowid
 * @param	string	$format	'png' or 'svg'
 * @param	string	$b64	Base64 of the image bytes
 * @return	bool
 */
function aibridge_set_provider_logo($db, $rowid, $format, $b64)
{
	global $conf;
	if ($format != 'png' && $format != 'svg') return false;
	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_providers SET"
		." logo_format = '".$db->escape($format)."'"
		.", logo = '".$db->escape($b64)."'"
		." WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity;
	return $db->query($sql) ? true : false;
}

/**
 * Remove the stored logo of a provider (entity-checked)
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$rowid	Provider rowid
 * @return	bool
 */
function aibridge_clear_provider_logo($db, $rowid)
{
	global $conf;
	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_providers SET logo_format = '', logo = NULL"
		." WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity;
	return $db->query($sql) ? true : false;
}

/**
 * Seed stored logos of provider rows that have none, from the bundled seed files
 * (img/providers/<code>.svg|png). Idempotent, called on module activation so the
 * DB becomes the single source of truth (a future remote presets updater just
 * overwrites logo/logo_format with the pushed base64).
 *
 * @param	DoliDB	$db		Database handler
 * @return	int					Number of logos seeded
 */
function aibridge_seed_provider_logos($db)
{
	$n = 0;
	foreach (aibridge_get_providers($db) as $p) {
		$sql = "SELECT logo FROM ".MAIN_DB_PREFIX."aibridge_providers WHERE rowid = ".(int) $p['rowid'];
		$resql = $db->query($sql);
		if (!$resql || !($obj = $db->fetch_object($resql)) || !is_null($obj->logo)) continue;

		$path = dol_buildpath('/aibridge/img/providers/'.$p['code'].'.svg', 0);
		if (!file_exists($path)) $path = dol_buildpath('/aibridge/img/providers/'.$p['code'].'.png', 0);
		if (!file_exists($path)) continue;
		$bytes = (string) file_get_contents($path);
		$format = aibridge_sniff_logo_format($bytes);
		if ($format === '') continue;
		if (aibridge_set_provider_logo($db, $p['rowid'], $format, base64_encode($bytes))) $n++;
	}
	return $n;
}

/**
 * Delete a provider row of the current entity, with its models and its key constant
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$rowid	Provider rowid
 * @return	bool
 */
function aibridge_delete_provider($db, $rowid)
{
	global $conf;

	$prov = null;
	$sql = "SELECT code FROM ".MAIN_DB_PREFIX."aibridge_providers"
		." WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity;
	$resql = $db->query($sql);
	if ($resql && ($obj = $db->fetch_object($resql))) $prov = $obj->code;
	if (is_null($prov)) return false;

	$db->begin();
	$ok = true;
	$ok = $ok && $db->query("DELETE FROM ".MAIN_DB_PREFIX."aibridge_models WHERE fk_provider = ".(int) $rowid." AND entity = ".(int) $conf->entity);
	$ok = $ok && $db->query("DELETE FROM ".MAIN_DB_PREFIX."aibridge_providers WHERE rowid = ".(int) $rowid." AND entity = ".(int) $conf->entity);
	if ($ok) {
		$db->commit();
		aibridge_del_provider_key($db, $prov);
		return true;
	}
	$db->rollback();
	return false;
}

/**
 * Return model rows of a provider for the current entity
 *
 * @param	DoliDB	$db				Database handler
 * @param	int		$fk_provider	Provider rowid
 * @param	bool	$only_usable	Only usable models
 * @param	string	$type			Filter by type ('conversation', 'embeddings', ...)
 * @return	array
 */
function aibridge_get_models($db, $fk_provider, $only_usable = false, $type = '')
{
	global $conf;

	$models = array();
	$sql = "SELECT rowid, fk_provider, model, type, usable, visible, vision, reasoning, web_search"
		.", context, max_output, price_in, price_out, endpoint, caps_source"
		." FROM ".MAIN_DB_PREFIX."aibridge_models"
		." WHERE entity = ".(int) $conf->entity." AND fk_provider = ".(int) $fk_provider;
	if ($only_usable) $sql .= " AND usable = 1";
	if ($type !== '') $sql .= " AND type = '".$db->escape($type)."'";
	$sql .= " ORDER BY model ASC";

	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog('AIBridge -- aibridge_get_models error: '.$db->lasterror(), LOG_ERR);
		return $models;
	}
	while ($obj = $db->fetch_object($resql)) {
		$models[$obj->model] = array(
			'rowid'			=> (int) $obj->rowid,
			'fk_provider'	=> (int) $obj->fk_provider,
			'model'			=> $obj->model,
			'type'			=> $obj->type,
			'usable'		=> (int) $obj->usable,
			'visible'		=> (int) $obj->visible,
			'vision'		=> $obj->vision,
			'reasoning'	=> (int) $obj->reasoning,
			'web_search'	=> (int) $obj->web_search,
			'context'		=> $obj->context,
			'max_output'	=> $obj->max_output,
			'price_in'		=> $obj->price_in,
			'price_out'		=> $obj->price_out,
			'endpoint'		=> $obj->endpoint,
			'caps_source'	=> $obj->caps_source,
		);
	}
	return $models;
}

/**
 * Update flags / capabilities of one model row (entity-checked)
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$rowid		Model rowid
 * @param	int		$fk_provider	Provider rowid (ownership check)
 * @param	array	$fields		Associative field => value for allowed columns
 * @return	bool
 */
function aibridge_update_model($db, $rowid, $fk_provider, $fields)
{
	global $conf;

	$allowed = array('usable', 'visible', 'vision', 'reasoning', 'web_search', 'type', 'context', 'max_output', 'caps_source');
	$sets = array();
	foreach ($fields as $k => $v) {
		if (!in_array($k, $allowed)) continue;
		if ($k == 'vision' || $k == 'type' || $k == 'context' || $k == 'max_output') {
			$sets[] = $k." = '".$db->escape($v)."'";
		} else {
			$sets[] = $k." = ".(int) $v;
		}
	}
	if (!count($sets)) return false;

	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_models SET ".implode(', ', $sets)
		." WHERE rowid = ".(int) $rowid." AND fk_provider = ".(int) $fk_provider." AND entity = ".(int) $conf->entity;
	return $db->query($sql) ? true : false;
}

/**
 * Minimal capability heuristics for autodetected models (override manually in admin).
 *
 * @param	string	$model		Model id as returned by the provider /models endpoint
 * @return	array				array(type, vision, reasoning, web_search)
 */
function aibridge_caps_heuristic($model)
{
	$m = strtolower($model);
	$caps = array('type'=>'conversation', 'vision'=>'', 'reasoning'=>0, 'web_search'=>0);

	// embeddings / non-chat families are imported but hidden by default
	if (strpos($m, 'embed') !== false) $caps['type'] = 'embeddings';
	if (preg_match('/whisper|tts|audio|moderation|realtime|dall-e|transcribe|sora|guard/', $m)) $caps['type'] = 'other';

	// vision (multimodal input)
	if (preg_match('/gpt-4o|gpt-4\.1|gpt-4-turbo|gpt-5|vision|pixtral|gemini|qwen-?vl|qvq|llava|internvl|moondream|minicpm-v|llama-3\.2-(90b|11b|v)/', $m)
		|| preg_match('/claude-(3-5-sonnet|3-7-sonnet|sonnet-4|3-opus|opus-4)/', $m)) {
		$caps['vision'] = '1';
	}

	// reasoning models
	if (preg_match('/(^|[^a-z0-9])(o1|o3|o4)([^a-z0-9]|$)/', $m)
		|| preg_match('/gpt-5|deepseek-reasoner|-r1|(^|[^a-z])r1($|[^a-z])|reasoning|thinking|qwq|magistral/', $m)) {
		$caps['reasoning'] = 1;
	}

	// online / web-search models
	if (preg_match('/sonar|online/', $m)) $caps['web_search'] = 1;

	return $caps;
}

/**
 * The canonical model types (decision D12): the three served by facade verbs plus
 * 'other' for verb-less families, kept inert until a verb serves them.
 *
 * @return	string[]
 */
function aibridge_model_types()
{
	return array('conversation', 'embeddings', 'image-gen', 'other');
}

/**
 * Model types that map to a facade verb today (chat/embed/image). New models of these
 * types are imported usable+visible so zero-config consumers work right away (decision
 * D22); the rest ('other', unknown) stay inert until a verb exists (decision D12).
 *
 * @return	string[]
 */
function aibridge_served_types()
{
	return array('conversation', 'embeddings', 'image-gen');
}

/**
 * Synchronize the models of a provider:
 * - live list via GET /models when the protocol allows it (validation of the key),
 * - fallback to the preset catalog when the endpoint can't list models,
 * - upsert preserving admin decisions (usable/visible/manual capabilities),
 * - drop models that disappeared from the live list.
 *
 * @param	DoliDB	$db		Database handler
 * @param	array	$prov	Provider row (from aibridge_get_provider)
 * @param	string	$key	API key to use for the live call (usually aibridge_get_provider_key($code))
 * @return	array			array('ok'=>bool, 'error'=>string, 'source'=>'live'|'fallback', 'n_models'=>int)
 */
function aibridge_sync_models($db, $prov, $key = null)
{
	global $conf;

	$result = array('ok'=>false, 'error'=>'', 'source'=>'', 'n_models'=>0);
	if (!is_array($prov) || empty($prov['code'])) {
		$result['error'] = 'Invalid provider';
		return $result;
	}
	if (is_null($key)) $key = aibridge_get_provider_key($prov['code']);

	$preset = aibridge_preset($prov['code']);
	$fallback = ($preset && !empty($preset['fallback_models'])) ? $preset['fallback_models'] : array();

	// == get the model list (live when possible, fallback otherwise)
	$live_ids = array();
	$source = 'fallback';
	$auth_error = false;
	if ($prov['protocol'] != 'plugin_falai' && !empty($key)) {
		$conn = aibridge_get_connector($prov + array('api_key'=>$key));
		if ($conn) {
			$live = $conn->listModels($prov + array('api_key'=>$key));
			if ($live['ok']) {
				$live_ids = $live['models'];
				$source = 'live';
			} else {
				$result['error'] = $live['error'];
				// an invalid key must NOT fall back to the catalog: the whole point of
				// the live call is validating the key when it is saved
				if (!empty($live['http_code']) && in_array((int) $live['http_code'], array(401, 403))) {
					$result['error'] = 'Invalid API key ('.$live['error'].')';
					return $result;
				}
				$auth_error = true;
			}
		}
	}
	if ($source != 'live') {
		if (!count($fallback) && $prov['protocol'] == 'plugin_falai') {
			// plugins without /models always use their catalog
		} elseif (!count($fallback)) {
			$result['error'] = $result['error'] ? $result['error'] : 'No fallback catalog for this provider';
			return $result;
		}
		$live_ids = array_keys($fallback);
		$source = 'fallback';
		if ($auth_error) {
			dol_syslog('AIBridge -- /models failed ('.$result['error'].'), using the fallback catalog for '.$prov['code'], LOG_WARNING);
		}
	}

	// == upsert
	$existing = aibridge_get_models($db, $prov['rowid']);
	$seen = array();
	$now = dol_now();

	foreach ($live_ids as $model_id) {
		$model_id = trim((string) $model_id);
		if ($model_id === '' || isset($seen[$model_id])) continue;
		$seen[$model_id] = true;

		$fb = (isset($fallback[$model_id]) && is_array($fallback[$model_id])) ? $fallback[$model_id] : array();
		$caps = aibridge_caps_heuristic($model_id);

		$type		= !empty($fb['type']) ? $fb['type'] : $caps['type'];
		$vision		= isset($fb['vision']) ? $fb['vision'] : $caps['vision'];
		$reasoning	= !empty($fb['reasoning']) ? 1 : $caps['reasoning'];
		$web_search	= !empty($fb['web_search']) ? 1 : $caps['web_search'];
		$context	= isset($fb['context']) ? $fb['context'] : '';
		$max_output	= isset($fb['max_output']) ? $fb['max_output'] : '';
		$price_in	= isset($fb['price_in']) ? $fb['price_in'] : '';
		$price_out	= isset($fb['price_out']) ? $fb['price_out'] : '';
		$endpoint	= isset($fb['endpoint']) ? $fb['endpoint'] : '';

		if (isset($existing[$model_id])) {
			// preserve admin decisions; refresh only volatile data
			$sets = array();
			if ($existing[$model_id]['price_in'] === '' && $price_in !== '') $sets['price_in'] = $price_in;
			if ($existing[$model_id]['price_out'] === '' && $price_out !== '') $sets['price_out'] = $price_out;
			if ($existing[$model_id]['context'] === '' && $context !== '') $sets['context'] = $context;
			if ($existing[$model_id]['max_output'] === '' && $max_output !== '') $sets['max_output'] = $max_output;
			if ($existing[$model_id]['endpoint'] === '' && $endpoint !== '') $sets['endpoint'] = $endpoint;
			if (count($sets)) aibridge_update_model($db, $existing[$model_id]['rowid'], $prov['rowid'], $sets);
		} else {
			// new model: types served by a facade verb start usable+visible so zero-config
			// consumers work right away (decision D22); verb-less families (other, unknown)
			// stay inert until a verb exists (decision D12). The admin can change both flags
			// afterwards; the sync preserves manual decisions on existing rows.
			$usable = in_array($type, aibridge_served_types()) ? 1 : 0;
			$visible = $usable;
			$sql = "INSERT INTO ".MAIN_DB_PREFIX."aibridge_models"
				." (entity, fk_provider, model, type, usable, visible, vision, reasoning, web_search, context, max_output, price_in, price_out, endpoint, caps_source, datec)"
				." VALUES (".(int) $conf->entity.", ".(int) $prov['rowid'].", '".$db->escape($model_id)."'"
				.", '".$db->escape($type)."', ".$usable.", ".$visible
				.", '".$db->escape($vision)."', ".(int) $reasoning.", ".(int) $web_search
				.", '".$db->escape($context)."', '".$db->escape($max_output)."'"
				.", '".$db->escape($price_in)."', '".$db->escape($price_out)."'"
				.", '".$db->escape($endpoint)."'"
				.", 'auto', '".$db->idate($now)."')";
			$db->query($sql);
		}
	}

	// == drop models no longer listed (only for live syncs; fallback lists are partial by design)
	if ($source == 'live') {
		foreach ($existing as $model_id => $mrow) {
			if (!isset($seen[$model_id])) {
				$sql = "DELETE FROM ".MAIN_DB_PREFIX."aibridge_models"
					." WHERE rowid = ".(int) $mrow['rowid']." AND fk_provider = ".(int) $prov['rowid']." AND entity = ".(int) $conf->entity;
				$db->query($sql);
			}
		}
	}

	// == ensure a default model
	$dbprov = aibridge_get_provider($db, $prov['code']);
	if ($dbprov && empty($dbprov['def_model'])) {
		$candidates = aibridge_get_models($db, $prov['rowid'], true, 'conversation');
		if (!count($candidates)) $candidates = aibridge_get_models($db, $prov['rowid'], true);
		if (count($candidates)) {
			$keys = array_keys($candidates);
			aibridge_set_provider_def_model($db, $prov['rowid'], $keys[0]);
		}
	}

	$result['ok'] = true;
	$result['source'] = $source;
	$result['n_models'] = count($live_ids);
	return $result;
}

/**
 * Generate the next free custom provider code for the current entity
 *
 * @param	DoliDB	$db		Database handler
 * @return	string			'custom', 'custom2', 'custom3'...
 */
function aibridge_next_custom_code($db)
{
	$rows = aibridge_get_providers($db);
	$taken = array();
	foreach ($rows as $r) $taken[$r['code']] = true;
	$code = 'custom';
	$i = 1;
	while (isset($taken[$code])) {
		$i++;
		$code = 'custom'.$i;
	}
	return $code;
}

/**
 * Return the connector instance for a provider (null for unknown protocols)
 *
 * @param	array	$prov	Provider array with at least protocol + base_url + api_key
 * @return	object|null
 */
function aibridge_get_connector($prov)
{
	if (!is_array($prov) || empty($prov['protocol'])) return null;

	if ($prov['protocol'] == 'openai_compatible') {
		dol_include_once('/aibridge/class/AIBridgeConnectorOpenAI.class.php');
		return new AIBridgeConnectorOpenAI();
	}
	if ($prov['protocol'] == 'anthropic_compatible') {
		dol_include_once('/aibridge/class/AIBridgeConnectorAnthropic.class.php');
		return new AIBridgeConnectorAnthropic();
	}
	if ($prov['protocol'] == 'plugin_falai') {
		dol_include_once('/aibridge/class/AIBridgePluginFalAI.class.php');
		return new AIBridgePluginFalAI();
	}
	return null;
}

/**
 * Truncate a string for the telemetry log (and make it sql-safe html for old configs)
 *
 * @param	string	$str	String to truncate
 * @param	int		$n		Max length
 * @return	string
 */
function aibridge_truncate_log($str, $n = 1024)
{
	$s = function_exists('mb_substr') ? mb_substr((string) $str, 0, $n, 'UTF-8') : substr((string) $str, 0, $n);
	return dol_htmlentities($s);
}

/**
 * Log the start of a remote call (row is completed by aibridge_log_call_end)
 *
 * @param	DoliDB	$db			Database handler
 * @param	string	$provider	Provider code
 * @param	string	$model		Model id
 * @param	string	$endpoint	Endpoint URL
 * @param	string	$params		Truncated request payload
 * @param	string	$consumer	Consumer module tag ('assistants', 'aibridge', ...)
 * @return	int					Rowid of the log row (0 on error)
 */
function aibridge_log_call_start($db, $provider, $model, $endpoint, $params, $consumer = 'aibridge')
{
	global $conf, $user;

	$sql = "INSERT INTO ".MAIN_DB_PREFIX."aibridge_calls"
		." (entity, ip, fk_user, consumer, provider_code, model, endpoint, ts1, parameters)"
		." VALUES (".(int) $conf->entity
		.", ".(!empty($_SERVER['REMOTE_ADDR']) ? "'".$db->escape($_SERVER['REMOTE_ADDR'])."'" : "''")
		.", ".(int) $user->id
		.", '".$db->escape($consumer)."'"
		.", '".$db->escape($provider)."'"
		.", '".$db->escape($model)."'"
		.", '".$db->escape($endpoint)."'"
		.", ".time()
		.", '".$db->escape($params)."')";
	if (!$db->query($sql)) {
		dol_syslog('AIBridge -- aibridge_log_call_start error: '.$db->lasterror(), LOG_ERR);
		return 0;
	}
	return (int) $db->last_insert_id(MAIN_DB_PREFIX."aibridge_calls");
}

/**
 * Complete a telemetry row started by aibridge_log_call_start
 *
 * @param	DoliDB	$db				Database handler
 * @param	int		$rowid			Log rowid
 * @param	int		$ts1			Microtime(true) captured before the call
 * @param	string	$response		Truncated response
 * @param	int		$in_tokens		Input tokens
 * @param	int		$out_tokens		Output tokens
 * @param	string	$finish_reason	Why the model stopped, as reported by the provider ('stop', 'length', 'tool_calls', 'end_turn'...)
 * @return	void
 */
function aibridge_log_call_end($db, $rowid, $ts1, $response, $in_tokens = 0, $out_tokens = 0, $finish_reason = '')
{
	if (empty($rowid)) return;
	$ts2 = microtime(true);
	$sql = "UPDATE ".MAIN_DB_PREFIX."aibridge_calls SET"
		." ts2 = ".(int) $ts2
		.", ms = ".(int) round(($ts2 - $ts1) * 1000)
		.", response = '".$db->escape($response)."'"
		.", input_tokens = ".(int) $in_tokens
		.", output_tokens = ".(int) $out_tokens
		.", finish_reason = '".$db->escape($finish_reason)."'"
		." WHERE rowid = ".(int) $rowid;
	if (!$db->query($sql)) {
		dol_syslog('AIBridge -- aibridge_log_call_end error: '.$db->lasterror(), LOG_ERR);
	}

	// retention lottery: ~5% of completed calls also trigger the cleanup of rows
	// older than AIBRIDGE_CALLS_RETENTION_DAYS. Amortized autocompact with no
	// cron job and no per-call cost (opening the telemetry admin page triggers
	// the cleanup too).
	if (mt_rand(1, 100) <= 5) {
		aibridge_clean_old_calls($db);
	}
}

/**
 * Delete telemetry rows older than the retention horizon (current entity only).
 * With no explicit $days, uses the AIBRIDGE_CALLS_RETENTION_DAYS const (0 = keep forever).
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$days	Explicit retention horizon in days (0 = use the const)
 * @return	int					Number of deleted rows (-1 on error)
 */
function aibridge_clean_old_calls($db, $days = 0)
{
	global $conf;

	if (empty($days)) $days = (int) (isset($conf->global->AIBRIDGE_CALLS_RETENTION_DAYS) ? $conf->global->AIBRIDGE_CALLS_RETENTION_DAYS : 14);
	if ($days <= 0) return 0;

	// count first: affected_rows needs the driver-specific resultset, keep it portable
	$n = 0;
	$sqlcount = "SELECT COUNT(rowid) as n FROM ".MAIN_DB_PREFIX."aibridge_calls"
		." WHERE entity = ".(int) $conf->entity
		." AND ts1 < ".(time() - ($days * 86400));
	$resql = $db->query($sqlcount);
	if ($resql && ($obj = $db->fetch_object($resql))) $n = (int) $obj->n;

	$sql = "DELETE FROM ".MAIN_DB_PREFIX."aibridge_calls"
		." WHERE entity = ".(int) $conf->entity
		." AND ts1 < ".(time() - ($days * 86400));
	if (!$db->query($sql)) {
		dol_syslog('AIBridge -- aibridge_clean_old_calls error: '.$db->lasterror(), LOG_ERR);
		return -1;
	}
	return $n;
}

/**
 * Return calls of the current entity (for the telemetry admin page)
 *
 * @param	DoliDB	$db			Database handler
 * @param	int		$limit		Max rows
 * @param	string	$provider	Filter by provider code
 * @param	string	$model		Filter by model (exact)
 * @return	array
 */
function aibridge_get_calls($db, $limit = 200, $provider = '', $model = '', $sortfield = '', $sortorder = '')
{
	global $conf;

	$sortfield = isset($GLOBALS['aibridge_calls_sortable'][$sortfield]) ? $sortfield : 'ts1';
	$sortorder = strtolower($sortorder) === 'asc' ? 'ASC' : 'DESC';

	$calls = array();
	$sql = "SELECT c.rowid, c.ip, c.fk_user, c.consumer, c.provider_code, c.model, c.endpoint"
		.", c.ts1, c.ts2, c.ms, c.parameters, c.response, c.input_tokens, c.output_tokens, c.finish_reason"
		.", u.lastname, u.firstname"
		." FROM ".MAIN_DB_PREFIX."aibridge_calls as c"
		." LEFT JOIN ".MAIN_DB_PREFIX."user as u ON u.rowid = c.fk_user"
		." WHERE c.entity = ".(int) $conf->entity;
	if ($provider !== '') $sql .= " AND c.provider_code = '".$db->escape($provider)."'";
	if ($model !== '') $sql .= " AND c.model = '".$db->escape($model)."'";
	$sql .= " ORDER BY c.".$sortfield." ".$sortorder.", c.rowid DESC LIMIT ".max(1, (int) $limit);

	$resql = $db->query($sql);
	if (!$resql) {
		dol_syslog('AIBridge -- aibridge_get_calls error: '.$db->lasterror(), LOG_ERR);
		return $calls;
	}
	while ($obj = $db->fetch_object($resql)) {
		$calls[] = array(
			'rowid'			=> (int) $obj->rowid,
			'ip'			=> $obj->ip,
			'fk_user'		=> (int) $obj->fk_user,
			'user'			=> dol_trunc(trim($obj->firstname.' '.$obj->lastname), 40),
			'consumer'		=> $obj->consumer,
			'provider_code'	=> $obj->provider_code,
			'model'			=> $obj->model,
			'endpoint'		=> $obj->endpoint,
			'ts1'			=> (int) $obj->ts1,
			'ts2'			=> (int) $obj->ts2,
			'ms'			=> (int) $obj->ms,
			'parameters'	=> $obj->parameters,
			'response'		=> $obj->response,
			'input_tokens'	=> (int) $obj->input_tokens,
			'output_tokens'	=> (int) $obj->output_tokens,
			'finish_reason'	=> (string) $obj->finish_reason,
		);
	}
	return $calls;
}

/** Sortable columns of the calls telemetry list (whitelist used by aibridge_get_calls) */
$GLOBALS['aibridge_calls_sortable'] = array(
	'ts1' => 1, 'ms' => 1, 'input_tokens' => 1, 'output_tokens' => 1,
	'finish_reason' => 1, 'model' => 1, 'provider_code' => 1, 'consumer' => 1,
);

/**
 * Best-effort backfill of finish_reason for telemetry rows recorded before the column existed
 * (idempotent: only touches rows whose finish_reason is still empty). Stored bodies may be
 * HTML-escaped (legacy telemetry format) and are always truncated, so rows whose response was
 * cut before the reason field simply stay empty.
 *
 * @param	DoliDB	$db		Database handler
 * @param	int		$limit	Max rows scanned per invocation
 * @return	int				Number of rows updated
 */
function aibridge_backfill_finish_reason($db, $limit = 2000)
{
	$n = 0;
	$sql = "SELECT rowid, response FROM ".MAIN_DB_PREFIX."aibridge_calls"
		." WHERE finish_reason = '' AND response IS NOT NULL AND response <> ''"
		." ORDER BY rowid DESC LIMIT ".max(1, (int) $limit);
	$resql = $db->query($sql);
	if (!$resql) return 0;
	while ($obj = $db->fetch_object($resql)) {
		$decoded = json_decode(html_entity_decode($obj->response, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
		if (!is_array($decoded)) continue;
		if (isset($decoded['choices'][0]['finish_reason'])) $fr = (string) $decoded['choices'][0]['finish_reason'];
		elseif (isset($decoded['stop_reason'])) $fr = (string) $decoded['stop_reason'];
		else continue;
		$db->query("UPDATE ".MAIN_DB_PREFIX."aibridge_calls SET finish_reason = '".$db->escape($fr)."' WHERE rowid = ".(int) $obj->rowid);
		$n++;
	}
	return $n;
}
