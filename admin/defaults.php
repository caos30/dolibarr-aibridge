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
 * \file		htdocs/custom/aibridge/admin/defaults.php
 * \ingroup	aibridge
 * \brief		AI-Bridge configuration: default provider+model per AI task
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
dol_include_once('/aibridge/class/AIBridge.class.php');

// access restricted to administrators
if (empty($user->id) || empty($user->admin)) accessforbidden();

$langs->load('aibridge@aibridge');
$langs->load('admin');

$action = GETPOST('action', 'aZ09');

// verbs shown in this page: key => (type for AIBridge::models(), lang key of the task label)
$verbs = array(
	'chat'	=> array('type'=>'conversation', 'label'=>'AIBridgeDefChat'),
	'image'	=> array('type'=>'image-gen',	 'label'=>'AIBridgeDefImage'),
	'embed'	=> array('type'=>'embeddings',	 'label'=>'AIBridgeDefEmbed'),
);


/*
 * Actions
 */

if ($action == 'setdefaults') {
	$error = 0;

	foreach ($verbs as $verb => $vdef) {
		$value = GETPOST('def_'.$verb, 'nohtml');	// '' or 'provider|model' (validated below)

		if ($value !== '') {
			// validate against the current usable models of that type
			$allowed = array();
			foreach (AIBridge::models($vdef['type'])['models'] as $m) $allowed[] = $m['provider'].'|'.$m['model'];
			if (!in_array($value, $allowed)) {
				setEventMessages($langs->trans('AIBridgeErrInvalidDefault'), null, 'errors');
				$error++;
				continue;
			}
			list($provider, $model) = explode('|', $value, 2);
			if (!aibridge_set_default($db, $verb, $provider, $model)) $error++;
		} else {
			if (!aibridge_set_default($db, $verb, '', '')) $error++;
		}
	}

	if (!$error) setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	$action = '';
}


/*
 * View
 */

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.$langs->trans('AIBridgeDefaults');
llxHeader('', $title, $help_url);

// = section header: module setup title + back to the modules list

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback, 'aibridge_color.png@aibridge');

// = alert about updates for this module (cached check, hourly TTL)

if (aibridge_check_update() > 0) {
	print '<div class="warning" style="margin:1rem 0;">'.img_picto('', 'info').' '
		.str_replace('{1}', '<a href="'.dol_buildpath('/aibridge/admin/changelog.php', 1).'"><u>'.$langs->trans('AIBridgeChangelog').'</u></a>', $langs->trans('modAibridgeNewVersionAvailable'))
		.'</div>';
}

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'defaults', $title, -1, 'aibridge@aibridge');

print '<div class="opacitymedium" style="margin-bottom:1rem;">'.$langs->trans('AIBridgeDefHelp').'</div>';

print '<form name="aibridge_defaults" method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="setdefaults">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th class="width250">'.$langs->trans('AIBridgeDefTask').'</th>';
print '<th>'.$langs->trans('AIBridgeDefaultModel').'</th>';
print '<th>'.$langs->trans('AIBridgeDefInUse').'</th>';
print '</tr>';

$any_options = false;

foreach ($verbs as $verb => $vdef) {
	$current = aibridge_read_const($db, aibridge_def_const($verb));	// '' or 'provider|model'
	$effective = aibridge_get_effective_default($db, $verb);

	// options: usable models of the verb type, grouped by provider
	$by_provider = array();
	foreach (AIBridge::models($vdef['type'])['models'] as $m) {
		$by_provider[$m['provider_label']][] = $m;
	}
	if (count($by_provider)) $any_options = true;

	print '<tr class="oddeven">';
	print '<td>'.$langs->trans($vdef['label']).'</td>';
	print '<td>';
	if (count($by_provider)) {
		print '<select name="def_'.$verb.'" class="flat minwidth300">';
		print '<option value="">'.dol_escape_htmltag($langs->trans('AIBridgeDefAuto')).'</option>';
		foreach ($by_provider as $label => $models) {
			print '<optgroup label="'.dol_escape_htmltag($label).'">';
			foreach ($models as $m) {
				$value = $m['provider'].'|'.$m['model'];
				print '<option value="'.dol_escape_htmltag($value).'"'.($value == $current ? ' selected' : '').'>'
					.dol_escape_htmltag($m['model']).'</option>';
			}
			print '</optgroup>';
		}
		print '</select>';
	} else {
		// actionable empty state (decision D22): point the admin at the provider cards
		// (hidden models included) instead of a dead-end message
		$links = array();
		foreach (aibridge_get_providers($db, true) as $p) {
			$links[] = '<a href="'.dol_buildpath('/aibridge/admin/provider.php', 1).'?id='.$p['rowid'].'&showall=1#aibridge_models">'.dol_escape_htmltag($p['label']).'</a>';
		}
		print '<span class="opacitymedium">'.$langs->trans('AIBridgeDefNoOptions').'</span>';
		if (count($links)) print '<br><span class="opacitymedium">'.$langs->trans('AIBridgeDefActivateHint').' '.implode(' · ', $links).'</span>';
	}
	print '</td>';
	print '<td>';
	if (count($effective)) {
		$prov_label = $effective['provider'];
		foreach (aibridge_get_providers($db) as $p) if ($p['code'] == $effective['provider']) $prov_label = $p['label'];
		$source_label = $effective['source'] == 'setting' ? $langs->trans('AIBridgeDefSourceSetting') : $langs->trans('AIBridgeDefSourceAuto');
		print dol_escape_htmltag($prov_label.' / '.$effective['model']).' <span class="opacitymedium">('.$source_label.')</span>';
	} else {
		print '<span class="warning">'.img_picto('', 'warning').' '.$langs->trans('AIBridgeDefNoneAvailable').'</span>';
	}
	print '</td>';
	print '</tr>';
}

print '</table>';

print '<div style="margin-top:1rem;"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->trans('Save')).'"'.($any_options ? '' : ' disabled').'></div>';
print '</form>';

print dol_get_fiche_end();

llxFooter();
$db->close();
