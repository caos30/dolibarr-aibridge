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
 * \file		tests/emb_math_test.php
 * \ingroup	aibridge
 * \brief		Deterministic test of the emb_similarity()/emb_most_similar()
 *				facade primitives (pure vector math, decision D20).
 *
 * No network, no provider, no cost: vectors in, assertions out.
 * Exit 0 = pass, 1 = fail.
 */

if (PHP_SAPI != 'cli') die('CLI only');

$res = @include __DIR__.'/../../../master.inc.php';
if (!$res) {
	fwrite(STDERR, "FAIL: bootstrap failed - run from the module tests/ directory\n");
	exit(1);
}

dol_include_once('/aibridge/class/AIBridge.class.php');

$failures = array();
$checks = 0;

/**
 * @param	string	$label
 * @param	bool	$cond
 * @return	void
 */
function check($label, $cond)
{
	global $failures, $checks;
	$checks++;
	if ($cond) {
		echo "  ok  ".$label."\n";
	} else {
		$failures[] = $label;
		echo "  FAIL ".$label."\n";
	}
}

/**
 * @param	string	$label
 * @param	float	$got
 * @param	float	$expected
 * @return	void
 */
function check_sim($label, $got, $expected)
{
	check($label.' == '.$expected, abs($got - $expected) < 1e-9);
}

// ============================================================================
// 1) emb_similarity(): known geometries
// ============================================================================
echo "== emb_similarity ==\n";

$v = array(1.0, 0.0, 0.0);

$r = AIBridge::emb_similarity($v, $v);
check('self similarity ok', !empty($r['ok']));
check_sim('self similarity == 1', $r['sim'], 1.0);

$r = AIBridge::emb_similarity(array(1.0, 0.0), array(0.0, 1.0));
check('orthogonal ok', !empty($r['ok']));
check_sim('orthogonal == 0', $r['sim'], 0.0);

$r = AIBridge::emb_similarity(array(1.0, 2.0, 3.0), array(-1.0, -2.0, -3.0));
check('opposite ok', !empty($r['ok']));
check_sim('opposite == -1', $r['sim'], -1.0);

// scaled vectors keep cosine 1 (that is the point of cosine vs dot product)
$r = AIBridge::emb_similarity(array(2.0, 0.0), array(7.0, 0.0));
check('scaled parallel ok', !empty($r['ok']));
check_sim('scaled parallel == 1', $r['sim'], 1.0);

// non-trivial value: cos of (1,1) vs (1,0) = sqrt(2)/2
$r = AIBridge::emb_similarity(array(1.0, 1.0), array(1.0, 0.0));
check('45 degrees ok', !empty($r['ok']));
check_sim('45 degrees == 0.70710678', $r['sim'], sqrt(2) / 2);

// error paths (normalized failures, never exceptions nor nulls)
$r = AIBridge::emb_similarity(array(1.0, 2.0), array(1.0, 2.0, 3.0));
check('dimension mismatch fails', empty($r['ok']) && strpos($r['error'], 'different dimensions') !== false);

$r = AIBridge::emb_similarity(array(0.0, 0.0), array(1.0, 2.0));
check('zero magnitude fails', empty($r['ok']) && strpos($r['error'], 'zero-magnitude') !== false);

$r = AIBridge::emb_similarity('not-an-array', array(1.0));
check('non-array fails', empty($r['ok']));

$r = AIBridge::emb_similarity(array(), array(1.0));
check('empty vector fails', empty($r['ok']));

$r = AIBridge::emb_similarity($v, $v, 'manhattan');
check('unknown metric fails', empty($r['ok']) && strpos($r['error'], 'unknown metric') !== false);

// ============================================================================
// 2) emb_most_similar(): ranking, keys, top-N
// ============================================================================
echo "== emb_most_similar ==\n";

$ref = array(1.0, 0.0, 0.0);
$cands = array(
	'article_7'  => array(0.9, 0.1, 0.0),   // closest
	'article_42' => array(0.0, 1.0, 0.0),   // orthogonal
	'article_3'  => array(0.5, 0.5, 0.0),
	'article_99' => array(-1.0, 0.0, 0.0),  // opposite, must rank last
);

$r = AIBridge::emb_most_similar($ref, $cands);
check('ranking ok', !empty($r['ok']));
check('4 results', count($r['results']) == 4);
check('best first is article_7', $r['results'][0]['i'] === 'article_7');
check('last is article_99 (opposite)', $r['results'][3]['i'] === 'article_99');
check('descending order', $r['results'][0]['sim'] >= $r['results'][1]['sim']
	&& $r['results'][1]['sim'] >= $r['results'][2]['sim']
	&& $r['results'][2]['sim'] >= $r['results'][3]['sim']);

// per-candidate score consistent with emb_similarity
$direct = AIBridge::emb_similarity($ref, $cands['article_3']);
$ranked_a3 = null;
foreach ($r['results'] as $row) if ($row['i'] === 'article_3') $ranked_a3 = $row['sim'];
check('per-candidate score matches emb_similarity', $ranked_a3 !== null && abs($ranked_a3 - $direct['sim']) < 1e-12);

// top-N
$r = AIBridge::emb_most_similar($ref, $cands, 'cosine', 2);
check('top=2 keeps 2', count($r['results']) == 2);
check('top keeps the best', $r['results'][0]['i'] === 'article_7' && $r['results'][1]['i'] === 'article_3');

// list keys (0,1,2...) are preserved too
$r = AIBridge::emb_most_similar($ref, array(array(0.0, 1.0, 0.0), array(1.0, 0.0, 0.0)));
check('list keys preserved', $r['results'][0]['i'] === 1 && $r['results'][1]['i'] === 0);

// empty candidates is an ok empty ranking (not an error)
$r = AIBridge::emb_most_similar($ref, array());
check('empty candidates ok and empty', !empty($r['ok']) && count($r['results']) == 0);

// a bad candidate fails with its key in the message
$r = AIBridge::emb_most_similar($ref, array('good'=>array(1.0, 0.0, 0.0), 'bad'=>array(1.0)));
check('bad candidate fails pointing its key', empty($r['ok']) && strpos($r['error'], '"bad"') !== false);

// ============================================================================
// Result
// ============================================================================
echo "\n".($checks - count($failures))."/".$checks." checks passed\n";
if (count($failures)) {
	echo "FAILED: ".implode(', ', $failures)."\n";
	exit(1);
}
exit(0);
