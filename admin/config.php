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
 * \file		htdocs/custom/aibridge/admin/config.php
 * \ingroup	aibridge
 * \brief		AI-Bridge configuration: connected providers, preset catalog, custom providers
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER['DOL_DOCUMENT_ROOT']) && file_exists($_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php')) $res = @include $_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php';
if (!$res && file_exists(__DIR__.'/../../../main.inc.php')) $res = @include __DIR__.'/../../../main.inc.php';	// from htdocs/custom/aibridge/admin
if (!$res && file_exists(__DIR__.'/../../main.inc.php')) $res = @include __DIR__.'/../../main.inc.php';			// from htdocs/aibridge/admin
if (!$res) die('Include of main fails');

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/aibridge/lib/aibridge.lib.php');
dol_include_once('/aibridge/lib/aibridge_admin.lib.php');

// access restricted to administrators
if (empty($user->id) || empty($user->admin)) accessforbidden();

$langs->load('aibridge@aibridge');
$langs->load('admin');

$action = GETPOST('action', 'aZ09');


/*
 * Actions
 */

if ($action == 'connect') {
	$custom = array();

	if (GETPOSTISSET('connect')) {
		// presets single-table form: only the clicked row button (connect[CODE]) is submitted
		$clicked = GETPOST('connect', 'array');
		$apikeys = GETPOST('api_key', 'array');
		$code = count($clicked) ? (string) key($clicked) : '';
		$apikey = isset($apikeys[$code]) ? trim($apikeys[$code]) : '';
	} else {
		// custom provider form
		$code = GETPOST('code', 'aZ09');
		$apikey = trim(GETPOST('api_key', 'nohtml'));
		if ($code == 'custom') {
			$code = aibridge_next_custom_code($db);
			$custom['label'] = GETPOST('label', 'nohtml');
			$custom['protocol'] = GETPOST('protocol', 'aZ09');
			$custom['base_url'] = GETPOST('base_url', 'nohtml');
			if ($custom['label'] === '' || !in_array($custom['protocol'], array('openai_compatible', 'anthropic_compatible'))
				|| !preg_match('/^https?:\/\//i', $custom['base_url'])) {
				setEventMessages($langs->trans('AIBridgeErrCustomFields'), null, 'errors');
				$code = '';
				$action = '';
			}
		}
	}

	if ($action == 'connect' && $code !== '') {
		if ($apikey === '') {
			setEventMessages($langs->trans('AIBridgeErrNoKey'), null, 'errors');
		} else {
			$rowid = aibridge_upsert_provider($db, $code, $apikey, $custom);
			if ($rowid > 0) {
				$prov = aibridge_get_provider($db, $code);
				$sync = aibridge_sync_models($db, $prov, $apikey);
				if ($sync['ok']) {
					aibridge_set_provider_active($db, $rowid, true);
					$n_usable = 0;
					foreach (aibridge_get_models($db, $rowid, true) as $m) {
						if (in_array($m['type'], aibridge_served_types())) $n_usable++;
					}
					// system message with a direct link to the model list so the review is one
					// click away (D22). 'warnings' on purpose: ok-messages auto-close after 3s
					// (hardcoded jnotify preset in get_htmloutput_mesg), warnings stay open
					$msg = $langs->trans('AIBridgeConnectedReview', dol_escape_htmltag($prov['label']), (int) $sync['n_models'], $n_usable);
					$msg = str_replace('{1}', '<br /><br /><a href="'.dol_buildpath('/aibridge/admin/provider.php', 1).'?id='.$rowid.'&showall=1#aibridge_models">'.dol_escape_htmltag($langs->trans('AIBridgeReviewModels')).'</a>', $msg);
					setEventMessages($msg, null, 'warnings');
				} else {
					// key saved but validation failed: keep provider inactive with the error visible
					setEventMessages($langs->trans('AIBridgeKeySavedButSync', $sync['error']), null, 'warnings');
				}
			} else {
				setEventMessages($langs->trans('AIBridgeErrSaving'), null, 'errors');
			}
		}
	}
	$action = '';
}

if ($action == 'rekey' && GETPOSTISSET('id')) {
	$id = (int) GETPOST('id', 'int');
	$apikey = trim(GETPOST('api_key', 'nohtml'));
	$prov = null;
	foreach (aibridge_get_providers($db) as $p) if ($p['rowid'] == $id) $prov = $p;

	if (!$prov) {
		setEventMessages($langs->trans('AIBridgeErrNotFound'), null, 'errors');
	} elseif ($apikey === '') {
		setEventMessages($langs->trans('AIBridgeErrNoKey'), null, 'errors');
	} else {
		aibridge_upsert_provider($db, $prov['code'], $apikey);
		$prov = aibridge_get_provider($db, $prov['code']);
		$sync = aibridge_sync_models($db, $prov, $apikey);
		if ($sync['ok']) {
			aibridge_set_provider_active($db, $id, true);
			$n_usable = 0;
			foreach (aibridge_get_models($db, $id, true) as $m) {
				if (in_array($m['type'], aibridge_served_types())) $n_usable++;
			}
			// system message with a direct link to the model list (D22); 'warnings' on
			// purpose: ok-messages auto-close after 3s (hardcoded), warnings stay open
			$msg = $langs->trans('AIBridgeConnectedReview', dol_escape_htmltag($prov['label']), (int) $sync['n_models'], $n_usable);
			$msg = str_replace('{1}', '<br /><br /><a href="'.dol_buildpath('/aibridge/admin/provider.php', 1).'?id='.$id.'&showall=1#aibridge_models">'.dol_escape_htmltag($langs->trans('AIBridgeReviewModels')).'</a>', $msg);
			setEventMessages($msg, null, 'warnings');
		} else {
			setEventMessages($langs->trans('AIBridgeKeySavedButSync', $sync['error']), null, 'warnings');
		}
	}
	$action = '';
}

if ($action == 'setactive' && GETPOSTISSET('id')) {
	$id = (int) GETPOST('id', 'int');
	$value = GETPOST('value', 'int') ? 1 : 0;
	aibridge_set_provider_active($db, $id, $value);
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	$action = '';
}

if ($action == 'importkey') {
	// one button per detected row: import[module:code] => 1
	$clicked = GETPOST('import', 'array');
	$spec = count($clicked) ? (string) key($clicked) : '';
	$parts = explode(':', $spec);

	if (count($parts) == 2 && $parts[0] !== '' && $parts[1] !== '') {
		$resimport = aibridge_import_connect($db, $parts[0], $parts[1]);
		if ($resimport['ok']) {
			$map = aibridge_import_key_map();
			setEventMessages($langs->trans('AIBridgeImported', $resimport['label'], $resimport['n_models'], $map[$parts[0]]['label']), null, 'mesgs');
		} else {
			setEventMessages($langs->trans('AIBridgeKeySavedButSync', $resimport['error']), null, 'warnings');
		}
	}
	$action = '';
}


/*
 * View
 */

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.$langs->trans('Providers');
llxHeader('', $title, $help_url);

// = section header: module setup title + back to the modules list

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback, 'aibridge_color.png@aibridge');

// = alert about updates for this module (remote check runs once per session)

if (aibridge_check_update() > 0) {
	print '<div class="warning" style="margin:1rem 0;">'.img_picto('', 'info').' '
		.str_replace('{1}', '<a href="'.dol_buildpath('/aibridge/admin/changelog.php', 1).'"><u>'.$langs->trans('AIBridgeChangelog').'</u></a>', $langs->trans('modAibridgeNewVersionAvailable'))
		.'</div>';
}

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'providers', $title, -1, 'aibridge@aibridge');

$presets = aibridge_presets();
uasort($presets, function ($a, $b) {
	return strcasecmp($a['label'], $b['label']);
});
$connected = aibridge_get_providers($db);
$connected_codes = array();
foreach ($connected as $c) $connected_codes[$c['code']] = $c;

// == connected providers table

print load_fiche_titre($langs->trans('AIBridgeConnectedProviders'), '', 'fa-plug');

if (!count($connected)) {
	print '<div class="opacitymedium">'.$langs->trans('AIBridgeNoProviders').'</div><br>';
} else {
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->trans('Provider').'</th>';
	print '<th>'.$langs->trans('Protocol').'</th>';
	print '<th class="center">'.$langs->trans('AIBridgeActiveModels').'</th>';
	print '<th>'.$langs->trans('AIBridgeDefaultModel').'</th>';
	print '<th class="center">'.$langs->trans('Activated').'</th>';
	print '<th class="right">'.$langs->trans('Action').'</th>';
	print '</tr>';

	foreach ($connected as $p) {
		$preset = aibridge_preset($p['code']);
		$icon = !empty($preset['icon']) ? $preset['icon'] : 'fa-plug';
		$logo = aibridge_get_provider_logo($db, $p['code']);
		$models = aibridge_get_models($db, $p['rowid']);
		$n_models = count($models);
		$n_usable = 0;
		foreach ($models as $m) if ($m['usable']) $n_usable++;

		print '<tr class="oddeven">';
		print '<td>'.($logo ? '<img src="'.$logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;">' : img_picto('', $icon, 'class="pictofixedwidth"')).' '.dol_escape_htmltag($p['label']).'</td>';
		print '<td class="nowraponall">'.dol_escape_htmltag(aibridge_protocol_label($p['protocol'])).'</td>';
		print '<td class="center">'.$n_usable.' / '.$n_models.'</td>';
		print '<td>'.dol_escape_htmltag($p['def_model']).'</td>';
		print '<td class="center">';
		if ($p['active']) {
			print '<a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?action=setactive&id='.$p['rowid'].'&value=0&token='.newToken().'">'.img_picto($langs->trans('Activated'), 'switch_on').'</a>';
		} else {
			print '<a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?action=setactive&id='.$p['rowid'].'&value=1&token='.newToken().'">'.img_picto($langs->trans('Disabled'), 'switch_off').'</a>';
		}
		print '</td>';
		print '<td class="right nowrap" style="text-align:center;">';
		print '<a class="pictofixedwidth" href="'.dol_buildpath('/aibridge/admin/provider.php', 1).'?id='.$p['rowid'].'" title="'.dol_escape_htmltag($langs->trans('Setup')).'">'.img_picto($langs->trans('Setup'), 'setup').'</a>';
		print '</td>';
		print '</tr>';
	}
	print '</table>';
	print '<br>';
}

// == preset catalog (single table, one row per provider)

print load_fiche_titre($langs->trans('AIBridgeAvailablePresets'), '', 'fa-plus-square');

print '<form name="aibridge_connect_presets" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="connect">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->trans('Provider').'</th>';
print '<th class="center width300">'.$langs->trans('APIKey').'</th>';
print '<th class="center">'.$langs->trans('AIBridgeGetKeyCol').'</th>';
print '<th class="right">'.$langs->trans('Action').'</th>';
print '</tr>';

$n_presets_shown = 0;
foreach ($presets as $code => $preset) {
	// already-connected presets are hidden here: the connected table above is the
	// single place to manage them (key change lives on the provider card)
	if (isset($connected_codes[$code])) continue;
	$n_presets_shown++;
	$preset_logo = aibridge_get_provider_logo($db, $code);

	print '<tr class="oddeven">';
	print '<td>'.($preset_logo ? '<img src="'.$preset_logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;"> ' : '').dol_escape_htmltag($preset['label']).'</td>';
	print '<td class="center"><input type="password" name="api_key['.$code.']" class="minwidth200" autocomplete="new-password" placeholder="sk-..."></td>';
	print '<td class="center">';
	if (!empty($preset['url_get_key'])) {
		print '<a href="'.dol_escape_htmltag($preset['url_get_key']).'" target="_blank" rel="noopener noreferrer" title="'.dol_escape_htmltag($langs->trans('AIBridgeGetKey')).'">'.img_picto($langs->trans('AIBridgeGetKey'), 'globe', 'class="pictofixedwidth"').'</a>';
	}
	print '</td>';
	print '<td class="right"><input type="submit" class="button small" name="connect['.$code.']" value="'.dol_escape_htmltag($langs->trans('AIBridgeConnect')).'"></td>';
	print '</tr>';
}

if (!$n_presets_shown) {
	print '<tr class="oddeven"><td colspan="4"><span class="opacitymedium">'.$langs->trans('AIBridgeAllPresetsConnected').'</span></td></tr>';
}

print '</table>';
print '</form>';
print '<br>';

// == one-click import of API keys saved by other AI modules (transition helper)

$import_rows = aibridge_import_detect($db);

if (count($import_rows)) {
	print load_fiche_titre($langs->trans('AIBridgeImportTitle'), '', 'fa-cogs');
	print '<div class="opacitymedium" style="margin-bottom:0.5rem;">'.$langs->trans('AIBridgeImportHelp').'</div>';

	print '<form name="aibridge_import" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="importkey">';

	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->trans('AIBridgeImportModule').'</th>';
	print '<th>'.$langs->trans('Provider').'</th>';
	print '<th>'.$langs->trans('APIKey').'</th>';
	print '<th class="right">'.$langs->trans('Action').'</th>';
	print '</tr>';

	foreach ($import_rows as $row) {
		$preset = aibridge_preset($row['code']);
		$icon = !empty($preset['icon']) ? $preset['icon'] : 'fa-plug';
		$logo = aibridge_get_provider_logo($db, $row['code']);

		print '<tr class="oddeven">';
		print '<td>'.dol_escape_htmltag($row['module_label']).'</td>';
		print '<td>'.($logo ? '<img src="'.$logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;">' : img_picto('', $icon, 'class="pictofixedwidth"')).' '.dol_escape_htmltag($preset['label']).'</td>';
		print '<td>'.dol_escape_htmltag($row['masked']).'</td>';
		print '<td class="right"><input type="submit" class="button small" name="import['.dol_escape_htmltag($row['module'].':'.$row['code']).']" value="'.dol_escape_htmltag($langs->trans('AIBridgeImportBtn')).'"></td>';
		print '</tr>';
	}

	print '</table>';
	print '</form>';
	print '<br>';
}

// == custom provider

print load_fiche_titre($langs->trans('AIBridgeCustomProvider'), '', 'fa-wrench');

print '<form name="aibridge_connect_custom" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="connect">';
print '<input type="hidden" name="code" value="custom">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th class="width250">'.$langs->trans('Field').'</th>';
print '<th>'.$langs->trans('Value').'</th>';
print '</tr>';

print '<tr class="oddeven"><td>'.$langs->trans('Label').'</td><td><input type="text" name="label" class="minwidth300" placeholder="Ollama / LM Studio / OpenRouter / ..."></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('Protocol').'</td><td>';
print '<select name="protocol" class="flat">';
print '<option value="openai_compatible">'.dol_escape_htmltag(aibridge_protocol_label('openai_compatible')).'</option>';
print '<option value="anthropic_compatible">'.dol_escape_htmltag(aibridge_protocol_label('anthropic_compatible')).'</option>';
print '</select>';
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeBaseUrl').'</td><td><input type="text" name="base_url" class="minwidth500" placeholder="https://my-ollama:11434/v1"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('APIKey').'</td><td><input type="password" name="api_key" class="minwidth300" autocomplete="new-password"></td></tr>';
print '<tr class="oddeven"><td></td><td><input type="submit" class="button" value="'.$langs->trans('AIBridgeConnect').'"></td></tr>';
print '</table>';
print '</form>';

print dol_get_fiche_end();

llxFooter();
$db->close();
