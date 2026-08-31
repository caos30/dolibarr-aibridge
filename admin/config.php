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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
dol_include_once('/aibridge/lib/aibridge.lib.php');
dol_include_once('/aibridge/lib/aibridge_admin.lib.php');

// access restricted to administrators
if (empty($user->id) || empty($user->admin)) accessforbidden();

$langs->load('aibridge@aibridge');
$langs->load('admin');

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');

$form = new Form($db);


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
			if ($custom['label'] === '' || !in_array($custom['protocol'], array('openai_compatible', 'anthropic_compatible', 'plugin_falai'))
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
					setEventMessages($langs->trans('AIBridgeConnected', $prov['label'], $sync['n_models']), null, 'mesgs');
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
			setEventMessages($langs->trans('AIBridgeConnected', $prov['label'], $sync['n_models']), null, 'mesgs');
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

if ($action == 'delete' && GETPOSTISSET('id')) {
	$id = (int) GETPOST('id', 'int');
	if ($confirm == 'yes') {
		if (aibridge_delete_provider($db, $id)) {
			setEventMessages($langs->trans('RecordDeleted'), null, 'mesgs');
		} else {
			setEventMessages($langs->trans('AIBridgeErrDeleting'), null, 'errors');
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

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'providers', $title, -1, 'aibridge@aibridge');

$presets = aibridge_presets();
$connected = aibridge_get_providers($db);
$connected_codes = array();
foreach ($connected as $c) $connected_codes[$c['code']] = $c;

// == connected providers table

print load_fiche_titre($langs->trans('AIBridgeConnectedProviders'), '', 'aibridge@aibridge');

if (!count($connected)) {
	print '<div class="opacitymedium">'.$langs->trans('AIBridgeNoProviders').'</div><br>';
} else {
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->trans('Provider').'</th>';
	print '<th>'.$langs->trans('Protocol').'</th>';
	print '<th class="center">'.$langs->trans('AIBridgeModels').'</th>';
	print '<th>'.$langs->trans('AIBridgeDefaultModel').'</th>';
	print '<th class="center">'.$langs->trans('Activated').'</th>';
	print '<th class="right">'.$langs->trans('Action').'</th>';
	print '</tr>';

	foreach ($connected as $p) {
		$preset = aibridge_preset($p['code']);
		$icon = !empty($preset['icon']) ? $preset['icon'] : 'fa-plug';
		$n_models = count(aibridge_get_models($db, $p['rowid']));
		$logo = aibridge_get_provider_logo($db, $p['code']);

		print '<tr class="oddeven">';
		print '<td>'.($logo ? '<img src="'.$logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;">' : img_picto('', $icon, 'class="pictofixedwidth"')).' '.dol_escape_htmltag($p['label']).'</td>';
		print '<td class="nowraponall">'.dol_escape_htmltag(aibridge_protocol_label($p['protocol'])).'</td>';
		print '<td class="center">'.$n_models.'</td>';
		print '<td>'.dol_escape_htmltag($p['def_model']).'</td>';
		print '<td class="center">';
		if ($p['active']) {
			print '<a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?action=setactive&id='.$p['rowid'].'&value=0&token='.newToken().'">'.img_picto($langs->trans('Activated'), 'switch_on').'</a>';
		} else {
			print '<a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?action=setactive&id='.$p['rowid'].'&value=1&token='.newToken().'">'.img_picto($langs->trans('Disabled'), 'switch_off').'</a>';
		}
		print '</td>';
		print '<td class="right nowrap">';
		print '<a class="pictofixedwidth" href="'.dol_buildpath('/aibridge/admin/provider.php', 1).'?id='.$p['rowid'].'" title="'.dol_escape_htmltag($langs->trans('Setup')).'">'.img_picto($langs->trans('Setup'), 'setup').'</a>';
		print '<a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?action=delete&id='.$p['rowid'].'&token='.newToken().'">'.img_picto($langs->trans('Delete'), 'delete').'</a>';
		print '</td>';
		print '</tr>';
	}
	print '</table>';
	print '<br>';
}

// == preset catalog (single table, one row per provider)

print load_fiche_titre($langs->trans('AIBridgeAvailablePresets'), '', 'aibridge@aibridge');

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

foreach ($presets as $code => $preset) {
	$is_connected = isset($connected_codes[$code]);
	$preset_logo = aibridge_get_provider_logo($db, $code);

	print '<tr class="oddeven">';
	print '<td>'.($preset_logo ? '<img src="'.$preset_logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;"> ' : '').dol_escape_htmltag($preset['label']);
	if ($is_connected) print ' <span class="opacitymedium">('.$langs->trans('AIBridgeAlreadyConnected').')</span>';
	print '</td>';
	print '<td class="center"><input type="password" name="api_key['.$code.']" class="minwidth200" autocomplete="new-password" placeholder="sk-..."></td>';
	print '<td class="center">';
	if (!empty($preset['url_get_key'])) {
		print '<a href="'.dol_escape_htmltag($preset['url_get_key']).'" target="_blank" rel="noopener noreferrer" title="'.dol_escape_htmltag($langs->trans('AIBridgeGetKey')).'">'.img_picto($langs->trans('AIBridgeGetKey'), 'globe', 'class="pictofixedwidth"').'</a>';
	}
	print '</td>';
	print '<td class="right"><input type="submit" class="button small" name="connect['.$code.']"'.($is_connected ? ' onclick="return confirm(\''.dol_escape_js($langs->trans('AIBridgeConfirmOverwrite')).'\')"' : '').' value="'.dol_escape_htmltag($is_connected ? $langs->trans('AIBridgeReconnect') : $langs->trans('AIBridgeConnect')).'"></td>';
	print '</tr>';
}

print '</table>';
print '</form>';
print '<br>';

// == custom provider

print load_fiche_titre($langs->trans('AIBridgeCustomProvider'), '', 'aibridge@aibridge');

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
print '<option value="plugin_falai">'.dol_escape_htmltag(aibridge_protocol_label('plugin_falai')).'</option>';
print '</select>';
print '</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeBaseUrl').'</td><td><input type="text" name="base_url" class="minwidth500" placeholder="https://my-ollama:11434/v1"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('APIKey').'</td><td><input type="password" name="api_key" class="minwidth300" autocomplete="new-password"></td></tr>';
print '<tr class="oddeven"><td></td><td><input type="submit" class="button" value="'.$langs->trans('AIBridgeConnect').'"></td></tr>';
print '</table>';
print '</form>';

print dol_get_fiche_end();

// delete confirmation
if ($action == 'delete' && GETPOSTISSET('id')) {
	$id = (int) GETPOST('id', 'int');
	print $form->formconfirm($_SERVER['PHP_SELF'].'?id='.$id, $langs->trans('Delete'), $langs->trans('AIBridgeConfirmDeleteProvider'), 'delete', '', 0, 1);
}

llxFooter();
$db->close();
