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
 * \file		htdocs/custom/aibridge/admin/provider.php
 * \ingroup	aibridge
 * \brief		Provider detail: default model, usable/visible flags, capability overrides, model resync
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

$id = (int) GETPOST('id', 'int');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');

$form = new Form($db);

$prov = null;
foreach (aibridge_get_providers($db) as $p) if ($p['rowid'] == $id) $prov = $p;
if (!$prov) {
	$langs->load('errors');
	setEventMessages($langs->trans('ErrorRecordNotFound'), null, 'errors');
	$action = 'notfound';
}


/*
 * Actions
 */

if ($prov && $action == 'savemodels') {
	$usable = GETPOST('usable', 'array');
	$visible = GETPOST('visible', 'array');
	$defmodel = GETPOST('defmodel', 'nohtml');

	foreach (aibridge_get_models($db, $id) as $model_id => $m) {
		aibridge_update_model($db, $m['rowid'], $id, array(
			'usable' => !empty($usable[$m['rowid']]) ? 1 : 0,
			'visible' => !empty($visible[$m['rowid']]) ? 1 : 0,
		));
	}
	if ($defmodel !== '') aibridge_set_provider_def_model($db, $id, $defmodel);
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	$action = '';
}

if ($prov && $action == 'bulktype') {
	$type = GETPOST('bulktype', 'aZ09');
	$clicked = GETPOST('bulkdo', 'array');
	$on = isset($clicked[1]) ? 1 : (isset($clicked[0]) ? 0 : -1);

	if ($on >= 0 && in_array($type, aibridge_model_types())) {
		$n = 0;
		foreach (aibridge_get_models($db, $id) as $m) {
			if ($m['type'] !== $type) continue;
			aibridge_update_model($db, $m['rowid'], $id, array('usable' => $on, 'visible' => $on));
			$n++;
		}
		setEventMessages($langs->trans('AIBridgeBulkDone', $n, $type), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('AIBridgeErrBulkType'), null, 'errors');
	}
	$action = '';
}

if ($prov && $action == 'savecaps' && GETPOSTISSET('model_rowid')) {
	$model_rowid = (int) GETPOST('model_rowid', 'int');
	aibridge_update_model($db, $model_rowid, $id, array(
		'type' => GETPOST('type', 'aZ09'),
		'vision' => trim(GETPOST('vision', 'nohtml')),
		'reasoning' => GETPOSTISSET('reasoning') ? 1 : 0,
		'web_search' => GETPOSTISSET('web_search') ? 1 : 0,
		'context' => trim(GETPOST('context', 'nohtml')),
		'max_output' => trim(GETPOST('max_output', 'nohtml')),
		'caps_source' => 'manual',
	));
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	$action = '';
}

if ($prov && $action == 'resync') {
	$key = aibridge_get_provider_key($prov['code']);
	if ($key === '') {
		setEventMessages($langs->trans('AIBridgeErrNoKey'), null, 'errors');
	} else {
		$sync = aibridge_sync_models($db, $prov, $key);
		if ($sync['ok']) {
			setEventMessages($langs->trans('AIBridgeSynced', $sync['n_models'], $sync['source']), null, 'mesgs');
		} else {
			setEventMessages($langs->trans('AIBridgeKeySavedButSync', $sync['error']), null, 'warnings');
		}
	}
	$action = '';
}

if ($prov && $action == 'setactive') {
	$value = GETPOST('value', 'int') ? 1 : 0;
	aibridge_set_provider_active($db, $id, $value);
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	$prov['active'] = $value;
	$action = '';
}

if ($prov && $action == 'delete' && $confirm == 'yes') {
	if (aibridge_delete_provider($db, $id)) {
		setEventMessages($langs->trans('RecordDeleted'), null, 'mesgs');
		header('Location: '.dol_buildpath('/aibridge/admin/config.php', 1));
		exit;
	}
	setEventMessages($langs->trans('AIBridgeErrDeleting'), null, 'errors');
	$action = '';
}

if ($prov && $action == 'savelogo') {
	$bytes = '';
	if (!empty($_FILES['logo']['tmp_name']) && $_FILES['logo']['error'] == 0) {
		$bytes = (string) file_get_contents($_FILES['logo']['tmp_name']);
	}
	$format = aibridge_sniff_logo_format($bytes);
	if ($format === '') {
		setEventMessages($langs->trans('AIBridgeErrLogoFormat'), null, 'errors');
	} elseif (strlen($bytes) > aibridge_logo_max_bytes()) {
		setEventMessages($langs->trans('AIBridgeErrLogoSize'), null, 'errors');
	} else {
		aibridge_set_provider_logo($db, $id, $format, base64_encode($bytes));
		setEventMessages($langs->trans('AIBridgeLogoSaved'), null, 'mesgs');
	}
	$action = '';
}

if ($prov && $action == 'clearlogo' && GETPOST('confirm', 'alpha') == 'yes') {
	aibridge_clear_provider_logo($db, $id);
	setEventMessages($langs->trans('AIBridgeLogoCleared'), null, 'mesgs');
	$action = '';
}

if ($prov && $action == 'rekey') {
	$apikey = trim(GETPOST('api_key', 'nohtml'));
	if ($apikey === '') {
		setEventMessages($langs->trans('AIBridgeErrNoKey'), null, 'errors');
	} else {
		aibridge_upsert_provider($db, $prov['code'], $apikey);
		$prov = aibridge_get_provider($db, $prov['code']);
		$sync = aibridge_sync_models($db, $prov, $apikey);
		if ($sync['ok']) {
			aibridge_set_provider_active($db, $id, true);
			$prov['active'] = 1;
			$n_usable = 0;
			foreach (aibridge_get_models($db, $id, true) as $m) {
				if (in_array($m['type'], aibridge_served_types())) $n_usable++;
			}
			$onboard = array(
				'label' => $prov['label'],
				'n_models' => (int) $sync['n_models'],
				'n_usable' => $n_usable,
				'link' => '<a href="#aibridge_models">'.dol_escape_htmltag($langs->trans('AIBridgeReviewModels')).'</a>',
			);
		} else {
			setEventMessages($langs->trans('AIBridgeKeySavedButSync', $sync['error']), null, 'warnings');
		}
	}
	$action = '';
}


/*
 * View
 */

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.($prov ? $prov['label'] : '');
llxHeader('', $title, $help_url);

// = section header: module setup title + back to the modules list

$moduleslinkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('AIBridgeSetup'), $moduleslinkback, 'title_setupaibridge_color.png@aibridge');

$linkback = '<a href="'.dol_buildpath('/aibridge/admin/config.php', 1).'">'.$langs->trans('BackToList').'</a>';
$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'providers', $title, -1, 'aibridge@aibridge', 0, $linkback);

if (!$prov) {
	print '<div class="error">'.$langs->trans('ErrorRecordNotFound').'</div>';
	print dol_get_fiche_end();
	llxFooter();
	$db->close();
	exit;
}

$preset = aibridge_preset($prov['code']);
$icon = !empty($preset['icon']) ? $preset['icon'] : 'fa-plug';
$logo = aibridge_get_provider_logo($db, $prov['code']);
$models = aibridge_get_models($db, $id);
$edit_model_rowid = GETPOSTISSET('editmodel') ? (int) GETPOST('editmodel', 'int') : 0;

// == summary card

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><th colspan="4">'.($logo ? '<img src="'.$logo['datauri'].'" alt="" style="height:1.5em;width:1.5em;object-fit:contain;vertical-align:middle;">' : img_picto('', $icon, 'class="pictofixedwidth"')).' &nbsp;'.$prov['label'].'</th></tr>';
print '<tr class="oddeven">';
print '<td class="width150">'.$langs->trans('Provider').'</td>';
print '<td>'.dol_escape_htmltag($prov['label']).' <span class="opacitymedium">('.$prov['code'].')</span></td>';
print '<td class="width150">'.$langs->trans('Protocol').'</td>';
print '<td>'.dol_escape_htmltag(aibridge_protocol_label($prov['protocol'])).'</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans('AIBridgeBaseUrl').'</td>';
print '<td>'.dol_escape_htmltag($prov['base_url']).'</td>';
print '<td>'.$langs->trans('Activated').'</td>';
print '<td>'.yn($prov['active']).'</td>';
print '</tr>';
if (!empty($prov['url_get_key'])) {
	print '<tr class="oddeven">';
	print '<td>'.$langs->trans('APIKey').'</td>';
	print '<td colspan="3"><a href="'.dol_escape_htmltag($prov['url_get_key']).'" target="_blank" rel="noopener noreferrer">'.$langs->trans('AIBridgeGetKey')
		 .' &nbsp;<span class="fas fa-external-link-alt pictofixedwidth" style="text-decoration:none;"></span></a></td>';
	print '</tr>';
}
print '</table>';
print '</div><br>';

// == toolbar

print '<div class="tabsAction">';
print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&action=resync&token='.newToken().'">'.$langs->trans('AIBridgeResyncModels').'</a>';
if ($prov['active']) {
	print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&action=setactive&value=0&token='.newToken().'">'.$langs->trans('Disable').'</a>';
} else {
	print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&action=setactive&value=1&token='.newToken().'">'.$langs->trans('Activate').'</a>';
}
print '<a class="butActionDelete" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>';
print '</div><br>';

// == change key form

print '<form name="aibridge_rekey" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.$id.'">';
print '<input type="hidden" name="action" value="rekey">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><th colspan="2">'.$langs->trans('AIBridgeChangeKey').'</th></tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans('APIKey').'</td>';
print '<td><input type="password" name="api_key" class="minwidth300" autocomplete="new-password"> <input type="submit" class="button" value="'.$langs->trans('Save').'"></td>';
print '</tr>';
print '</table>';
print '</form><br>';

// == logo (stored in DB as base64 + format; seed file is only the bootstrap fallback)

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><th colspan="2">'.$langs->trans('AIBridgeLogo').'</th></tr>';
print '<tr class="oddeven">';
print '<td class="width150">'.$langs->trans('AIBridgeCurrentLogo').'</td>';
print '<td>';
if ($logo) {
	print '<img src="'.$logo['datauri'].'" alt="" style="height:2.5em;width:2.5em;object-fit:contain;vertical-align:middle;"> ';
	print '<span class="opacitymedium">('.$logo['format'].', '.dol_escape_htmltag($langs->trans($logo['source'] == 'db' ? 'AIBridgeLogoFromDb' : 'AIBridgeLogoFromSeed')).')</span>';
} else {
	print '<span class="opacitymedium">'.$langs->trans('AIBridgeNoLogo').'</span>';
}
print '</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>'.$langs->trans('AIBridgeLogoReplace').'</td>';
print '<td>';
print '<form name="aibridge_savelogo" method="POST" action="'.$_SERVER['PHP_SELF'].'" enctype="multipart/form-data">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.$id.'">';
print '<input type="hidden" name="action" value="savelogo">';
print '<span class="opacitymedium">'.$langs->trans('AIBridgeLogoHelp', round(aibridge_logo_max_bytes() / 1024)).'</span><br />';
print '<input type="file" name="logo" accept=".png,.svg,image/png,image/svg+xml"> ';
print '<input type="submit" class="button" value="'.$langs->trans('AIBridgeLogoUpload').'">';
print '</form>';
print '</td>';
print '</tr>';
if ($logo) {
print '<tr class="oddeven">';
print '	<td>'.$langs->trans('AIBridgeLogoClear').'</td>';
print '	<td>';
print ' <a class="butActionDelete small" style="margin-top:4px" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&action=clearlogo&confirm=yes&token='.newToken().'">'.$langs->trans('Delete').'</a>';
print '	</td>';
print '</tr>';
}
print '</table><br>';

// == models table

print '<script>
function aibridgeToggleChecks(master, cls) {
	var boxes = document.querySelectorAll("input[type=checkbox]." + cls);
	for (var i = 0; i < boxes.length; i++) boxes[i].checked = master.checked;
}
</script>';

// == onboarding notice (decision D22): stays on screen while the admin reviews the list
if (!empty($onboard)) {
	print aibridge_onboarding_notice($langs, $onboard['label'], $onboard['n_models'], $onboard['n_usable'], $onboard['link']);
}

// == bulk activate/hide per type (decision D22: served types import usable; this fixes
//    older installs and reverses mistakes without ticking dozens of checkboxes)
$types_present = array();
foreach ($models as $m) {
	if (!isset($types_present[$m['type']])) $types_present[$m['type']] = 0;
	$types_present[$m['type']]++;
}

if (count($types_present)) {
	print '<form name="aibridge_bulktype" method="POST" action="'.$_SERVER['PHP_SELF'].'" style="margin-bottom:0.5rem;">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="id" value="'.$id.'">';
	print '<input type="hidden" name="action" value="bulktype">';
	print '<span class="opacitymedium">'.$langs->trans('AIBridgeBulkType').'</span> ';
	print '<select name="bulktype" class="flat">';
	foreach (aibridge_model_types() as $t) {
		if (empty($types_present[$t])) continue;
		print '<option value="'.dol_escape_htmltag($t).'">'.dol_escape_htmltag($t.' ('.$types_present[$t].')').'</option>';
	}
	print '</select> ';
	print '<input type="submit" class="button" name="bulkdo[1]" value="'.dol_escape_htmltag($langs->trans('AIBridgeBulkActivate')).'"> ';
	print '<input type="submit" class="button" name="bulkdo[0]" value="'.dol_escape_htmltag($langs->trans('AIBridgeBulkHide')).'">';
	print '</form>';
}

print '<form name="aibridge_models" id="aibridge_models" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.$id.'">';
print '<input type="hidden" name="action" value="savemodels">';

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th class="center">'.$langs->trans('AIBridgeDefaultModel').'</th>';
print '<th>'.$langs->trans('AIBridgeModel').'</th>';
print '<th>'.$langs->trans('Type').'</th>';
print '<th class="center">'.$langs->trans('AIBridgeUsable').' <input type="checkbox" onclick="aibridgeToggleChecks(this, \'chkusable\')"></th>';
print '<th class="center">'.$langs->trans('AIBridgeVisible').' <input type="checkbox" onclick="aibridgeToggleChecks(this, \'chkvisible\')"></th>';
print '<th>'.$langs->trans('AIBridgeCapabilities').'</th>';
print '<th>'.$langs->trans('Context').'</th>';
print '<th class="right">'.$langs->trans('Action').'</th>';
print '</tr>';

if (!count($models)) {
	print '<tr class="oddeven"><td colspan="8"><span class="opacitymedium">'.$langs->trans('AIBridgeNoModels').'</span></td></tr>';
}

$show_all = GETPOST('showall', 'int');
$displayed = 0;
foreach ($models as $m) {
	// usable=0 & visible=0 rows are noise (embeddings, tts...): hidden unless asked
	if (!$show_all && !$m['usable'] && !$m['visible']) continue;
	$displayed++;

	$is_editing = ($edit_model_rowid == $m['rowid']);

	print '<tr class="oddeven">';
	print '<td class="center"><input type="radio" name="defmodel" value="'.dol_escape_htmltag($m['model']).'"'.($prov['def_model'] == $m['model'] ? ' checked' : '').'></td>';
	print '<td>'.dol_escape_htmltag($m['model']).'</td>';

	if ($is_editing) {
		print '<td colspan="6"><span class="opacitymedium">'.$langs->trans('AIBridgeEditingBelow').'</span></td>';
	} else {
		print '<td>'.dol_escape_htmltag($m['type']).'</td>';
		print '<td class="center"><input type="checkbox" class="chkusable" name="usable['.$m['rowid'].']"'.($m['usable'] ? ' checked' : '').'></td>';
		print '<td class="center"><input type="checkbox" class="chkvisible" name="visible['.$m['rowid'].']"'.($m['visible'] ? ' checked' : '').'></td>';

		$caps = array();
		if ($m['vision'] !== '') $caps[] = $langs->trans('AIBridgeVision');
		if ($m['reasoning']) $caps[] = $langs->trans('AIBridgeReasoning');
		if ($m['web_search']) $caps[] = $langs->trans('AIBridgeWebSearch');
		print '<td>'.(count($caps) ? implode(' · ', $caps) : '-').'<span class="opacitymedium"> ('.$m['caps_source'].')</span></td>';
		print '<td>'.dol_escape_htmltag($m['context']).'</td>';
		print '<td class="right"><a class="pictofixedwidth" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&editmodel='.$m['rowid'].'&token='.newToken().'">'.img_picto($langs->trans('Edit'), 'edit').'</a></td>';
	}
	print '</tr>';
}
print '</table>';
print '</div>';

if ($displayed) {
	print '<br><input type="submit" class="button" value="'.$langs->trans('Save').'">';
}

$hidden_count = count($models) - $displayed;
if (!$show_all && $hidden_count > 0) {
	print ' &nbsp; <a class="inline-block paddingleft" href="'.$_SERVER['PHP_SELF'].'?id='.$id.'&showall=1&token='.newToken().'">'.$langs->trans('AIBridgeShowHiddenModels', $hidden_count).'</a>';
}
print '</form>';

// == capability editor (own form, below the table: no nested forms)

$edit_model = null;
if ($edit_model_rowid) {
	foreach ($models as $m) if ($m['rowid'] == $edit_model_rowid) $edit_model = $m;
}

if (is_array($edit_model)) {
	print '<br>'.load_fiche_titre($langs->trans('AIBridgeEditCaps', $edit_model['model']), '', '');
	print '<form name="aibridge_caps" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="id" value="'.$id.'">';
	print '<input type="hidden" name="action" value="savecaps">';
	print '<input type="hidden" name="model_rowid" value="'.$edit_model['rowid'].'">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><th class="width250">'.$langs->trans('Field').'</th><th>'.$langs->trans('Value').'</th></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('Type').'</td><td><select name="type" class="flat">';
	foreach (array('conversation', 'embeddings', 'image-gen', 'other') as $t) {
		print '<option value="'.$t.'"'.($edit_model['type'] == $t ? ' selected' : '').'>'.$t.'</option>';
	}
	print '</select></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeVision').'</td><td><input type="text" name="vision" class="width200" value="'.dol_escape_htmltag($edit_model['vision']).'" placeholder="1 or .jpg,.png"></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeReasoning').'</td><td><input type="checkbox" name="reasoning"'.($edit_model['reasoning'] ? ' checked' : '').'></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeWebSearch').'</td><td><input type="checkbox" name="web_search"'.($edit_model['web_search'] ? ' checked' : '').'></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('Context').'</td><td><input type="text" name="context" class="width50" value="'.dol_escape_htmltag($edit_model['context']).'"></td></tr>';
	print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeMaxOutput').'</td><td><input type="text" name="max_output" class="width50" value="'.dol_escape_htmltag($edit_model['max_output']).'"></td></tr>';
	print '<tr class="oddeven"><td></td><td><input type="submit" class="button" value="'.$langs->trans('Save').'"></td></tr>';
	print '</table>';
	print '</form>';
}

print dol_get_fiche_end();

// delete confirmation
if ($action == 'delete' && $confirm != 'yes') {
	print $form->formconfirm($_SERVER['PHP_SELF'].'?id='.$id, $langs->trans('Delete'), $langs->trans('AIBridgeConfirmDeleteProvider'), 'delete', '', 0, 1);
}

llxFooter();
$db->close();
