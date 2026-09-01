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
 * \file		htdocs/custom/aibridge/admin/calls.php
 * \ingroup	aibridge
 * \brief		Telemetry of AI-Bridge calls (latency, tokens, consumer module), current entity only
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

// autolean old rows of this entity (same convention as assistants)
$deleted = aibridge_clean_old_calls($db);

$f_provider = GETPOST('f_provider', 'aZ09');
$limit = (int) GETPOST('limit', 'int');
if ($limit <= 0) $limit = 200;

$calls = aibridge_get_calls($db, $limit, $f_provider, '');

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.$langs->trans('AIBridgeCalls');
llxHeader('', $title, $help_url);

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'calls', $title, -1, 'aibridge@aibridge');

// == filters

print '<form name="aibridge_calls" method="GET" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<table class="noborder centpercent">';
print '<tr class="oddeven">';
print '<td>'.$langs->trans('Provider');
$providers = aibridge_get_providers($db);
print ' <select name="f_provider" class="flat">';
print '<option value="">--</option>';
foreach ($providers as $p) {
	print '<option value="'.dol_escape_htmltag($p['code']).'"'.($f_provider == $p['code'] ? ' selected' : '').'>'.dol_escape_htmltag($p['label']).'</option>';
}
print '</select>';
print ' &nbsp; '.$langs->trans('Limit').' <input type="text" name="limit" class="width50" value="'.$limit.'">';
print ' &nbsp; <input type="submit" class="button smallpaddingimp" value="'.$langs->trans('Search').'">';
print '</td>';
print '</tr>';
print '</table>';
print '</form><br>';

// == table

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->trans('Date').'</th>';
print '<th>'.$langs->trans('User').'</th>';
print '<th>'.$langs->trans('AIBridgeConsumer').'</th>';
print '<th>'.$langs->trans('Provider').'</th>';
print '<th>'.$langs->trans('AIBridgeModel').'</th>';
print '<th class="right">ms</th>';
print '<th class="right">'.$langs->trans('AIBridgeTokens').'</th>';
print '<th>endpoint</th>';
print '</tr>';

if (!count($calls)) {
	print '<tr class="oddeven"><td colspan="8"><span class="opacitymedium">'.$langs->trans('NoRecordFound').'</span></td></tr>';
}

foreach ($calls as $c) {
	print '<tr class="oddeven">';
	print '<td class="nowraponall">'.dol_print_date($c['ts1'], '%Y-%m-%d %H:%M:%S').'</td>';
	print '<td>'.dol_escape_htmltag($c['user']).'</td>';
	print '<td>'.dol_escape_htmltag($c['consumer']).'</td>';
	print '<td>'.dol_escape_htmltag($c['provider_code']).'</td>';
	print '<td>'.dol_escape_htmltag($c['model']).'</td>';
	print '<td class="right'.($c['ms'] > 30000 ? ' warning' : '').'">'.(int) $c['ms'].'</td>';
	print '<td class="right nowraponall"><span class="opacitymedium">in</span> '.(int) $c['input_tokens'].' · <span class="opacitymedium">out</span> '.(int) $c['output_tokens'].'</td>';
	print '<td><details><summary class="opacitymedium">...</summary>';
	print '<div><strong>'.dol_escape_htmltag($c['endpoint']).'</strong></div>';
	if ($c['parameters'] !== '') print '<pre class="dolripples datasuccessp">'.dol_escape_htmltag($c['parameters']).'</pre>';
	if ($c['response'] !== '') print '<pre class="dolripples">'.dol_escape_htmltag($c['response']).'</pre>';
	print '</details></td>';
	print '</tr>';
}
print '</table>';
print '</div>';

print dol_get_fiche_end();

llxFooter();
$db->close();
