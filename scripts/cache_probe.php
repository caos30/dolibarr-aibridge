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
 * \file		htdocs/custom/aibridge/scripts/cache_probe.php
 * \ingroup	aibridge
 * \brief		Provider prefix-cache probe (CLI only, MANUAL: fires 2 REAL calls).
 *
 * Answers ONE question: does this provider+model actually serve prompt-prefix
 * cache hits? It sends the SAME stable prefix (a deterministic system of ~N
 * tokens) in two consecutive calls and prints the usage the provider reported,
 * highlighting the cache fields:
 *   - OpenAI dialect:  usage.prompt_tokens_details.cached_tokens
 *   - DeepSeek:        usage.prompt_cache_hit_tokens / prompt_cache_miss_tokens
 *   - Anthropic:       usage.cache_read_input_tokens / cache_creation_input_tokens
 *
 * Usage:
 *   php scripts/cache_probe.php [provider] [model] [prefix_tokens]
 *   php scripts/cache_probe.php deepseek deepseek-v4-flash-vision-exp 2000
 *
 * Cost: ~2x prefix_tokens of input + a handful of output tokens (cents of a cent).
 * Call 1 should report 0 cached (cold). If call 2 ALSO reports ~0, the provider
 * is NOT caching this model (or its minimum prefix is above the probe size:
 * retry with a bigger prefix_tokens).
 */

if (PHP_SAPI != 'cli') {
	die("CLI only\n");
}

$res = @include dirname(__DIR__, 2).'/master.inc.php';
if (!$res) {
	fwrite(STDERR, "FAIL: bootstrap failed - run from the module scripts/ directory\n");
	exit(1);
}

dol_include_once('/aibridge/class/AIBridge.class.php');

$provider = isset($argv[1]) && $argv[1] !== '' ? $argv[1] : 'deepseek';
$model = isset($argv[2]) && $argv[2] !== '' ? $argv[2] : '';
$prefix_tokens = isset($argv[3]) && (int) $argv[3] > 64 ? (int) $argv[3] : 2000;

// deterministic filler (~1.6 chars/token in English): SAME bytes every run
$words = array('invoice', 'customer', 'dolibarr', 'payment', 'supplier', 'product', 'order', 'quote', 'stock', 'ledger');
$system = 'You are a cache probe. Reference data follows, ignore it when answering.';
$i = 0;
while (str_word_count($system) < $prefix_tokens) {
	$system .= ' '.$words[$i % count($words)].' '.($i + 1000);
	$i++;
}

echo "AIBridge cache probe\n";
echo "provider={$provider} model=".($model !== '' ? $model : '(provider default)')." prefix~".str_word_count($system)." words\n\n";

$messages = array(array('role'=>'user', 'content'=>'Reply with exactly: OK'));

foreach (array(1, 2) as $n) {
	$ans = AIBridge::chat($provider, $messages, array(
		'model' => $model,
		'system' => $system,
		'max_tokens' => 10,
		'consumer' => 'aibridge-probe',
	));
	if (empty($ans['ok'])) {
		echo "call {$n}: ERROR ".$ans['error']."\n";
		exit(1);
	}
	$u = isset($ans['raw']['usage']) && is_array($ans['raw']['usage']) ? $ans['raw']['usage'] : array();
	$cached = '';
	if (isset($u['prompt_tokens_details']['cached_tokens'])) $cached = 'cached_tokens='.$u['prompt_tokens_details']['cached_tokens'];
	if (isset($u['prompt_cache_hit_tokens'])) $cached = 'prompt_cache_hit_tokens='.$u['prompt_cache_hit_tokens'].' prompt_cache_miss_tokens='.(isset($u['prompt_cache_miss_tokens']) ? $u['prompt_cache_miss_tokens'] : '?');
	if (isset($u['cache_read_input_tokens'])) $cached = 'cache_read_input_tokens='.$u['cache_read_input_tokens'].' cache_creation_input_tokens='.(isset($u['cache_creation_input_tokens']) ? $u['cache_creation_input_tokens'] : '?');
	echo "call {$n}: in=".$ans['usage']['in']." out=".$ans['usage']['out']." ms=".$ans['ms']." | ".($cached !== '' ? $cached : 'no cache fields in usage (provider does not report caching)')."\n";
	echo "  raw usage: ".json_encode($u)."\n";
	if ($n == 1) {
		echo "  (waiting 3s...)\n";
		sleep(3);
	}
}

echo "\nVerdict: call 2 should show a non-zero cache field. If both calls show 0,\n";
echo "this provider+model is NOT serving prefix-cache hits at this size.\n";
