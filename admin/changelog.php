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
 * \file		htdocs/custom/aibridge/admin/changelog.php
 * \ingroup	aibridge
 * \brief		Changelog tab: renders the ChangeLog of the last published
 * 				release (remote from imasdeweb.com, local file as fallback)
 * 				and points out the currently installed version.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER['DOL_DOCUMENT_ROOT']) && file_exists($_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php')) $res = @include $_SERVER['DOL_DOCUMENT_ROOT'].'/main.inc.php';
if (!$res && file_exists(__DIR__.'/../../../main.inc.php')) $res = @include __DIR__.'/../../../main.inc.php';	// from htdocs/custom/aibridge/admin
if (!$res && file_exists(__DIR__.'/../../main.inc.php')) $res = @include __DIR__.'/../../main.inc.php';			// from htdocs/aibridge/admin
if (!$res) die('Include of main fails');

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
dol_include_once('/aibridge/lib/aibridge_admin.lib.php');

// access restricted to administrators
if (empty($user->id) || empty($user->admin)) accessforbidden();

$langs->load('aibridge@aibridge');
$langs->load('admin');


/*
 * View
 */

$help_url = '';
$title = $langs->trans('Module570019Name').' - '.$langs->trans('AIBridgeChangelog');
llxHeader('', $title, $help_url);

// = section header: module setup title + back to the modules list

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php">'.$langs->trans('BackToModuleList').'</a>';
print load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback, 'aibridge_color.png@aibridge');

// = alert about updates for this module (this tab ALWAYS asks the remote
//   server: just reloading the page refreshes the version information)

if (aibridge_check_update(true) > 0) {
	print '<div class="warning" style="margin:1rem 0;">'.img_picto('', 'info').' '
		.str_replace('{1}', '<a href="'.$_SERVER['PHP_SELF'].'"><u>'.$langs->trans('AIBridgeChangelog').'</u></a>', $langs->trans('modAibridgeNewVersionAvailable'))
		.'</div>';
}

$head = aibridge_admin_prepare_head();
print dol_get_fiche_head($head, 'changelog', $title, -1, 'aibridge@aibridge');

/* LOAD CHANGELOG (remote version first: it is the last PUBLISHED release, which
   can be newer than the local one until the module is upgraded) */

$content = '';
$remote = @file_get_contents('https://imasdeweb.com/UserFiles/dolibarr/aibridge/ChangeLog.md');
if (is_string($remote)) $content = trim($remote);

/* LOAD CHANGELOG (local version, if failed the remote) */

if ($content == '' || !preg_match('/MODULE CHANGELOG/i', $content)) {
	$content = (string) @file_get_contents(__DIR__.'/../ChangeLog.md');
}

/* POINT OUT INSTALLED VERSION (only on version heading lines) */

$currentVersion = trim((string) @file_get_contents(__DIR__.'/../version.txt'));
if ($currentVersion !== '') {
	$lines = explode("\n", $content);
	foreach ($lines as $ii => $line) {
		if (preg_match('/^#{1,6}\s+/', $line) && strpos($line, $currentVersion) !== false) {
			$lines[$ii] = $line.' __&larr; '.$langs->transnoentitiesnoconv('modAibridgeCurrentInstalledVersion').'__';
		}
	}
	$content = implode("\n", $lines);
}

/* convert ChangeLog from Markdown to HTML */

dol_include_once('/core/lib/parsemd.lib.php');
$content = dolMd2Html($content);

/* color in red the installed version */

$content = str_replace(array('<strong>&larr;', '<strong>&amp;larr;'), '<strong style="color:red;">&larr;', $content);

/* OUTPUT */

print '<div style="padding:1em 2em;">';
print $content;
print '</div>';

print dol_get_fiche_end();

llxFooter();
$db->close();
