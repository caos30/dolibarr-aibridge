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
 * \file		htdocs/custom/aibridge/lib/aibridge_admin.lib.php
 * \ingroup	aibridge
 * \brief		Admin pages header tabs (@internal)
 */

/**
 * Prepare the admin tabs header of AI-Bridge
 *
 * @return	array
 */
function aibridge_admin_prepare_head()
{
	global $langs, $conf;

	$langs->load('aibridge@aibridge');

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath('/aibridge/admin/config.php', 1);
	$head[$h][1] = $langs->trans('Providers');
	$head[$h][2] = 'providers';
	$h++;

	$head[$h][0] = dol_buildpath('/aibridge/admin/defaults.php', 1);
	$head[$h][1] = $langs->trans('AIBridgeDefaults');
	$head[$h][2] = 'defaults';
	$h++;

	$head[$h][0] = dol_buildpath('/aibridge/admin/tester.php', 1);
	$head[$h][1] = $langs->trans('Tester');
	$head[$h][2] = 'tester';
	$h++;

	$head[$h][0] = dol_buildpath('/aibridge/admin/calls.php', 1);
	$head[$h][1] = $langs->trans('AIBridgeCalls');
	$head[$h][2] = 'calls';
	$h++;

	$head[$h][0] = dol_buildpath('/aibridge/admin/changelog.php', 1);
	$head[$h][1] = $langs->trans('AIBridgeChangelog');
	$head[$h][2] = 'changelog';
	$h++;

	return $head;
}

/**
 * Check (cached: at most hourly, and always when the installed version changes)
 * if a newer release is published on imasdeweb.com. Uses core
 * DolibarrModules::checkForUpdate() with the module descriptor url_last_version.
 *
 * The hourly TTL avoids the "once per session" gotcha: an admin who kept his
 * browser session open would never see the update alert published after his
 * last visit.
 *
 * @param	bool	$force	 true to bypass the cache and ask the remote server
 *                          (used by the Changelog tab: a reload must refresh the info)
 * @return	int		1 if an update is available, 0 if not, -1 if the remote check failed
 */
function aibridge_check_update($force = false)
{
	global $db;

	$mod = 'modAibridge';
	dol_include_once('/aibridge/core/modules/'.$mod.'.class.php');
	$objMod = new $mod($db);

	if ($force || !isset($_SESSION[$mod.'_checkRes']) || !isset($_SESSION[$mod.'_checkTime'])
		|| $objMod->version != $_SESSION[$mod.'_currentVersion']
		|| (time() - (int) $_SESSION[$mod.'_checkTime']) > 3600) {
		$_SESSION[$mod.'_checkRes'] = $objMod->checkForUpdate(); // tiny remote file, admin-only pages
		$_SESSION[$mod.'_currentVersion'] = $objMod->version; // force re-ask when a new version is installed in this same session
		$_SESSION[$mod.'_checkTime'] = time();
	}

	return (int) $_SESSION[$mod.'_checkRes'];
}

/**
 * Persistent green notice shown right after a provider connects or gets a new key: tells
 * how many models were imported/activated and asks the admin to review the list and
 * deactivate what they do not plan to use (decision D22 — before this, a fresh provider
 * dead-ended on "no usable models" in the Default models tab with zero guidance).
 *
 * Rendered INLINE (not as a session flash) so it stays on screen while the admin works
 * through the model list. $link must be a ready-to-print <a> pointing at the list: on the
 * provider card itself an in-page anchor, from config.php a link to the card.
 *
 * @param	Translate	$langs		Translator
 * @param	string		$label		Provider label
 * @param	int			$n_models	Models imported by the sync
 * @param	int			$n_usable	Models usable right away (served types)
 * @param	string		$link		Ready-to-print <a> html pointing at the model list
 * @return	string					HTML block
 */
function aibridge_onboarding_notice($langs, $label, $n_models, $n_usable, $link)
{
	$text = $langs->trans('AIBridgeConnectedReview', dol_escape_htmltag($label), (int) $n_models, (int) $n_usable);
	$text = str_replace('{1}', $link, $text);
	return '<div class="ok" style="margin:0.6rem 0;">'.img_picto('', 'tick').' '.$text.'</div>';
}
