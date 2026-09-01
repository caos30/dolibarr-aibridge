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
 * Check (once per session and version) if a newer release is published
 * on imasdeweb.com. Uses core DolibarrModules::checkForUpdate() with
 * the module descriptor url_last_version.
 *
 * @return	int		1 if an update is available, 0 if not, -1 if the remote check failed
 */
function aibridge_check_update()
{
	global $db;

	$mod = 'modAibridge';
	dol_include_once('/aibridge/core/modules/'.$mod.'.class.php');
	$objMod = new $mod($db);

	if (!isset($_SESSION[$mod.'_checkRes']) || !isset($_SESSION[$mod.'_currentVersion']) || $objMod->version != $_SESSION[$mod.'_currentVersion']) {
		$_SESSION[$mod.'_checkRes'] = $objMod->checkForUpdate(); // asking only once per session
		$_SESSION[$mod.'_currentVersion'] = $objMod->version; // force re-ask when a new version is installed in this same session
	}

	return (int) $_SESSION[$mod.'_checkRes'];
}
