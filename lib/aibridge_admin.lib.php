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

	return $head;
}
