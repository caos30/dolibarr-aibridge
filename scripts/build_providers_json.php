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
 * \file		htdocs/custom/aibridge/scripts/build_providers_json.php
 * \ingroup	aibridge
 * \brief		Regenerates ../providers.json from lib/aibridge_presets.lib.php (CLI only).
 *
 * providers.json is the public snapshot of the preset catalog that ships with
 * each release and gets uploaded (together with version.txt and ChangeLog.md)
 * to https://imasdeweb.com/UserFiles/dolibarr/aibridge/ . Run it after any
 * change to the presets:  php scripts/build_providers_json.php
 */

if (PHP_SAPI != 'cli') {
	die("CLI only\n");
}

$root = dirname(__DIR__);

require $root.'/lib/aibridge_presets.lib.php';

$version = trim((string) @file_get_contents($root.'/version.txt'));

$out = array(
	'catalog' => 'aibridge-providers',
	'module_id' => 570019,
	'version' => $version !== '' ? $version : null,
	'updated' => date('Y-m-d'),
	'providers' => aibridge_presets(),
);

$json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false) {
	die("JSON encode failed\n");
}

file_put_contents($root.'/providers.json', $json."\n");
echo "providers.json written (version ".($out['version'] ?: 'n/a').")\n";
