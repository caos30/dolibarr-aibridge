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
 * \file		htdocs/custom/aibridge/admin/tester.php
 * \ingroup	aibridge
 * \brief		Internal tester: a minimal consumer of the AIBridge facade.
 *
 * This page is the living documentation of the facade: it does exactly what
 * a third-party module should do (AIBridge::chat()) and shows the
 * normalized response plus the raw provider payload for debugging.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER['DOL_DOCUMENT_ROOT']) && file_exists($_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php')) $res = @include $_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php';
if (!$res && file_exists(__DIR__.'/../../../main.inc.php')) $res = @include __DIR__.'/../../../main.inc.php';	// from htdocs/custom/aibridge/admin
if (!$res && file_exists(__DIR__.'/../../main.inc.php')) $res = @include __DIR__.'/../../main.inc.php';			// from htdocs/aibridge/admin
if (!$res) die('Include of main fails');

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/aibridge/class/AIBridge.class.php');
dol_include_once('/aibridge/lib/aibridge.lib.php');
dol_include_once('/aibridge/lib/aibridge_admin.lib.php');

// access restricted to administrators
if (empty($user->id) || empty($user->admin)) accessforbidden();

$langs->load('aibridge@aibridge');
$langs->load('admin');

$action = GETPOST('action', 'aZ09');
$result = null;


/*
 * Actions
 */

if ($action == 'test') {
	$provider = GETPOST('provider', 'aZ09');
	$model = GETPOST('model', 'nohtml');
	$system = GETPOST('system', 'restricthtml');
	$prompt = GETPOST('prompt', 'restricthtml');
	$max_tokens = (int) GETPOST('max_tokens', 'int');
	$temperature = GETPOST('temperature', 'alphanohtml');

	if ($prompt === '') {
		setEventMessages($langs->trans('AIBridgeErrNoPrompt'), null, 'errors');
	} else {
		$options = array(
			'model' => $model,
			'system' => $system,
			'consumer' => 'aibridge-tester',
			'clean_html_tags' => '0',	// the tester shows exactly what the admin typed
		);
		if ($max_tokens > 0) $options['max_tokens'] = $max_tokens;
		if ($temperature !== '' && is_numeric($temperature)) $options['temperature'] = (float) $temperature;

		$result = AIBridge::chat($provider, array(
			array('role'=>'user', 'content'=>$prompt),
		), $options);
	}
	$action = '';
}


/*
 * View
 */

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.$langs->trans('Tester');
llxHeader('', $title, $help_url);

// = section header: module setup title + back to the modules list

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback, 'aibridge_color.png@aibridge');

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'tester', $title, -1, 'aibridge@aibridge');

$providers = aibridge_get_providers($db, true);
$sel_provider = GETPOSTISSET('provider') ? GETPOST('provider', 'aZ09') : '';
$sel_model = GETPOSTISSET('model') ? GETPOST('model', 'nohtml') : '';

// usable models of every chat-capable provider (for the provider -> model dependent selects)
$modelsbyprovider = array();
foreach ($providers as $p) {
	if ($p['protocol'] == 'plugin_falai') continue;	// text tester only
	$modelsbyprovider[$p['code']] = array_keys(aibridge_get_models($db, $p['rowid'], true));
}
if ($sel_provider === '' && count($modelsbyprovider)) {
	// prefill the selectors with the default conversation model of the "Defaults" tab
	// (the tester consumes exactly like any third-party module: AIBridge::defaultModel())
	$def = AIBridge::defaultModel('chat');
	if (!empty($def['ok']) && isset($modelsbyprovider[$def['provider']]) && in_array($def['model'], $modelsbyprovider[$def['provider']])) {
		$sel_provider = $def['provider'];
		$sel_model = $def['model'];
	}
	if ($sel_provider === '') $sel_provider = key($modelsbyprovider);	// fallback: first usable provider
}
$models = isset($modelsbyprovider[$sel_provider]) ? $modelsbyprovider[$sel_provider] : array();

print '<form name="aibridge_tester" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="test">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><th class="width250">'.$langs->trans('Field').'</th><th>'.$langs->trans('Value').'</th></tr>';

// provider
print '<tr class="oddeven"><td>'.$langs->trans('Provider').'</td><td><select name="provider" class="flat minwidth200" onchange="aibridgeTesterOnProvider(this)">';
foreach ($modelsbyprovider as $code => $mlist) {
	$plabel = '';
	foreach ($providers as $p) if ($p['code'] == $code) $plabel = $p['label'];
	print '<option value="'.dol_escape_htmltag($code).'"'.($sel_provider == $code ? ' selected' : '').'>'.dol_escape_htmltag($plabel !== '' ? $plabel : $code).'</option>';
}
print '</select></td></tr>';

// model (usable models of the selected provider, refreshed client-side on provider change)
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeModel').'</td><td><select name="model" id="aibridge_tester_model" class="flat minwidth300">';
foreach ($models as $model_id) {
	print '<option value="'.dol_escape_htmltag($model_id).'"'.($sel_model == $model_id ? ' selected' : '').'>'.dol_escape_htmltag($model_id).'</option>';
}
if (!count($models)) print '<option value="">--</option>';
print '</select> <span class="opacitymedium">('.$langs->trans('AIBridgeUsableOnly').')</span></td></tr>';

// system + prompt
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeSystemMessage').'</td><td><textarea name="system" class="minwidth500" rows="2"></textarea></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgePrompt').'</td><td><textarea name="prompt" class="minwidth500" rows="4">'.dol_escape_htmltag(GETPOST('prompt', 'restricthtml')).'</textarea></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeMaxTokens').'</td><td><input type="text" name="max_tokens" class="width80" value="'.dol_escape_htmltag(GETPOST('max_tokens', 'int')).'"></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('AIBridgeTemperature').'</td><td><input type="text" name="temperature" class="width80" value="'.dol_escape_htmltag(GETPOST('temperature', 'alphanohtml')).'"></td></tr>';
print '<tr class="oddeven"><td></td><td><input type="submit" class="button" value="'.$langs->trans('AIBridgeRunTest').'"></td></tr>';
print '</table>';
print '</form>';

// dependent selects: rebuild the model list when the provider changes (no reload:
// the typed prompt/system message stay intact)
print '<script>
var aibridgeTesterModels = '.json_encode($modelsbyprovider).';
function aibridgeTesterOnProvider(sel) {
	var target = document.getElementById("aibridge_tester_model");
	if (!target) return;
	var current = target.value;
	while (target.firstChild) target.removeChild(target.firstChild);
	var list = aibridgeTesterModels[sel.value] || [];
	var kept = false;
	for (var i = 0; i < list.length; i++) {
		var o = document.createElement("option");
		o.value = list[i];
		o.text = list[i];
		if (list[i] === current) { o.selected = true; kept = true; }
		target.appendChild(o);
	}
	if (!list.length) {
		var o = document.createElement("option");
		o.value = "";
		o.text = "--";
		target.appendChild(o);
	}
}
</script>';

// == result

if (is_array($result)) {
	print '<br>'.load_fiche_titre($langs->trans('AIBridgeResult'), '', '');

	if (empty($result['ok'])) {
		print '<div class="error">'.dol_escape_htmltag($result['error']).'</div>';
	} else {
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre"><th class="width250">'.$langs->trans('Field').'</th><th>'.$langs->trans('Value').'</th></tr>';

		print '<tr class="oddeven"><td>text</td><td>'.nl2br(dol_escape_htmltag($result['text'])).'</td></tr>';

		if (!empty($result['reasoning'])) {
			print '<tr class="oddeven"><td>reasoning</td><td><details><summary>'.$langs->trans('Show').'</summary><pre class="dolripples">'.dol_escape_htmltag($result['reasoning']).'</pre></details></td></tr>';
		}

		if (!empty($result['citations']) && is_array($result['citations'])) {
			print '<tr class="oddeven"><td>citations</td><td><ul>';
			foreach ($result['citations'] as $c) {
				print '<li>'.(preg_match('/^https?:\/\//', $c) ? '<a href="'.dol_escape_htmltag($c).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($c).'</a>' : dol_escape_htmltag($c)).'</li>';
			}
			print '</ul></td></tr>';
		}

		print '<tr class="oddeven"><td>usage</td><td>in: '.(int) $result['usage']['in'].' · out: '.(int) $result['usage']['out'].'</td></tr>';
		print '<tr class="oddeven"><td>model / provider</td><td>'.dol_escape_htmltag($result['model']).' @ '.dol_escape_htmltag($result['provider']).'</td></tr>';
		print '<tr class="oddeven"><td>ms</td><td>'.(int) $result['ms'].'</td></tr>';
		print '<tr class="oddeven"><td>raw</td><td><details><summary>JSON</summary><pre class="dolripples">'.dol_escape_htmltag(json_encode($result['raw'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)).'</pre></details></td></tr>';
		print '</table>';
	}
}

print dol_get_fiche_end();

llxFooter();
$db->close();
