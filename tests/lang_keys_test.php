#!/usr/bin/env php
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
 * \file		tests/lang_keys_test.php
 * \ingroup	aibridge
 * \brief		Deterministic i18n consistency test: every locale of the module
 *				must define the SAME translation keys (and placeholders) as en_US.
 *
 * Usage:
 *   php tests/lang_keys_test.php                 -> tests the module this file lives in
 *   php tests/lang_keys_test.php /path/module    -> tests any other Dolibarr module
 *
 * Checks per .lang file group (grouped by file basename across langs/<locale>/):
 *   ERROR   key present in en_US but missing in a locale       (users see English)
 *   ERROR   key present in a locale but not in en_US           (dead key, renamed?)
 *   ERROR   duplicated key inside one file                     (last one wins silently)
 *   ERROR   placeholder mismatch vs en_US (%s, %d, %1$s, {1})  (breaks trans/str_replace)
 *   WARNING empty value for a key
 *
 * Zero dependencies, no DB, no Dolibarr bootstrap. Exit 0 = pass, 1 = fail.
 */

if (PHP_SAPI != 'cli') die('CLI only');

$module_dir = isset($argv[1]) ? rtrim($argv[1], '/') : dirname(__DIR__);
$langs_dir = $module_dir.'/langs';

if (!is_dir($langs_dir)) {
	fwrite(STDERR, "FAIL: no langs/ directory found in ".$module_dir."\n");
	exit(1);
}

/**
 * Parse one .lang file into key => value (Dolibarr format: "Key=value", '#' comments).
 *
 * @param	string	$path	File path
 * @return	array			array('keys'=>array, 'duplicates'=>array)
 */
function lang_test_parse($path)
{
	$keys = array();
	$duplicates = array();
	$lines = file($path, FILE_IGNORE_NEW_LINES);
	if ($lines === false) return array('keys'=>array(), 'duplicates'=>array());

	foreach ($lines as $i => $line) {
		$line = $i == 0 ? str_replace("\xEF\xBB\xBF", '', $line) : $line; // strip BOM
		$line = rtrim($line, " \t\r");
		if ($line === '' || $line[0] == '#') continue;
		$eq = strpos($line, '=');
		if ($eq === false) continue; // not a key line
		$key = trim(substr($line, 0, $eq));
		if ($key === '') continue;
		if (isset($keys[$key])) $duplicates[] = $key;
		$keys[$key] = trim(substr($line, $eq + 1));
	}
	return array('keys'=>$keys, 'duplicates'=>$duplicates);
}

/**
 * Placeholder tokens of a translation value: printf (%s %d %1$s %2$d...) + Dolibarr {n}
 *
 * @param	string	$value	Translation value
 * @return	array			Sorted token list
 */
function lang_test_placeholders($value)
{
	$tokens = array();
	if (preg_match_all('/%(?:\d+\$)?[sd]/', $value, $m1)) $tokens = array_merge($tokens, $m1[0]);
	if (preg_match_all('/\{\d+\}/', $value, $m2)) $tokens = array_merge($tokens, $m2[0]);
	sort($tokens);
	return $tokens;
}

// == collect .lang files grouped by basename: group[basename][locale] = path

$groups = array();
foreach (glob($langs_dir.'/*/*.lang') as $path) {
	$locale = basename(dirname($path));
	$base = basename($path);
	$groups[$base][$locale] = $path;
}
if (!count($groups)) {
	fwrite(STDERR, "FAIL: no .lang files under ".$langs_dir."\n");
	exit(1);
}
ksort($groups);

$errors = 0;
$warnings = 0;
$report = array();

foreach ($groups as $base => $locales) {
	if (!isset($locales['en_US'])) {
		$report[] = "FAIL [".$base."] no en_US/".$base." (reference locale missing)";
		$errors++;
		continue;
	}
	$ref = lang_test_parse($locales['en_US']);
	$report[] = "group ".$base.": ".count($locales)." locales, ".count($ref['keys'])." reference keys";

	foreach ($ref['duplicates'] as $key) {
		$report[] = "FAIL [en_US/".$base."] duplicated key '".$key."'";
		$errors++;
	}

	unset($locales['en_US']);
	ksort($locales);

	foreach ($locales as $locale => $path) {
		$cur = lang_test_parse($path);

		foreach ($cur['duplicates'] as $key) {
			$report[] = "FAIL [".$locale."/".$base."] duplicated key '".$key."'";
			$errors++;
		}

		// keys missing in this locale (fallback to English at runtime)
		$missing = array_diff(array_keys($ref['keys']), array_keys($cur['keys']));
		foreach ($missing as $key) {
			$report[] = "FAIL [".$locale."/".$base."] missing key '".$key."'";
			$errors++;
		}

		// keys that exist here but not in the reference (dead keys, renamed keys)
		$extra = array_diff(array_keys($cur['keys']), array_keys($ref['keys']));
		foreach ($extra as $key) {
			$report[] = "FAIL [".$locale."/".$base."] extra key '".$key."' (not in en_US)";
			$errors++;
		}

		// placeholder consistency + empty values (only for shared keys)
		foreach ($ref['keys'] as $key => $refvalue) {
			if (!isset($cur['keys'][$key])) continue;
			$value = $cur['keys'][$key];
			if ($value === '') {
				$report[] = "WARN  [".$locale."/".$base."] empty value for '".$key."'";
				$warnings++;
				continue;
			}
			$p_ref = lang_test_placeholders($refvalue);
			$p_cur = lang_test_placeholders($value);
			if ($p_ref !== $p_cur) {
				$report[] = "FAIL [".$locale."/".$base."] '".$key."' placeholders ".($p_ref ? implode(',', $p_ref) : '(none)')
					." expected, got ".($p_cur ? implode(',', $p_cur) : '(none)');
				$errors++;
			}
		}
	}
}

echo "lang_keys_test: ".basename($module_dir)."\n";
echo str_repeat('-', 70)."\n";
foreach ($report as $line) echo $line."\n";
echo str_repeat('-', 70)."\n";
echo ($errors ? "RESULT: FAIL" : "RESULT: PASS")." — ".$errors." error(s), ".$warnings." warning(s)\n";
exit($errors ? 1 : 0);
