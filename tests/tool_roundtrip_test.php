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
 * \file		tests/tool_roundtrip_test.php
 * \ingroup	aibridge
 * \brief		Deterministic tool-calling round-trip test for both connectors:
 *				normalize() of provider responses yields the normalized tool_calls
 *				shape, and buildMessages()/chat() message building accepts the
 *				normalized loop shapes and translates them to each dialect.
 *
 * No network, no provider, no cost: fixtures in, assertions out.
 * Exit 0 = pass, 1 = fail.
 */

if (PHP_SAPI != 'cli') die('CLI only');

$res = @include __DIR__.'/../../../master.inc.php';
if (!$res) {
	fwrite(STDERR, "FAIL: bootstrap failed - run from the module tests/ directory\n");
	exit(1);
}

dol_include_once('/aibridge/class/AIBridgeConnectorOpenAI.class.php');
dol_include_once('/aibridge/class/AIBridgeConnectorAnthropic.class.php');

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

// ============================================================================
// 1) normalize(): OpenAI dialect response with tool_calls
// ============================================================================
echo "== OpenAI normalize() ==\n";
$openai = new AIBridgeConnectorOpenAI();

$fixture_openai = array(
	'choices' => array(
		0 => array(
			'finish_reason' => 'tool_calls',
			'message' => array(
				'role' => 'assistant',
				'content' => '',
				'tool_calls' => array(
					array('id'=>'call_1', 'type'=>'function', 'function'=>array('name'=>'dolibarr_list', 'arguments'=>'{"object":"invoice","limit":5}')),
					array('id'=>'call_2', 'type'=>'function', 'function'=>array('name'=>'dolibarr_get', 'arguments'=>'{"object":"thirdparty","id":42}')),
				),
			),
		),
	),
	'usage' => array('prompt_tokens'=>10, 'completion_tokens'=>5),
);
$norm = $openai->normalize($fixture_openai);
check('ok=true', $norm['ok'] === true);
check('tool_calls count', count($norm['tool_calls']) === 2);
check('tool_calls[0] shape', $norm['tool_calls'][0] === array('id'=>'call_1', 'name'=>'dolibarr_list', 'args'=>array('object'=>'invoice', 'limit'=>5)));
check('tool_calls[1] args decoded', $norm['tool_calls'][1]['args'] === array('object'=>'thirdparty', 'id'=>42));
check('finish_reason kept (dialect)', $norm['finish_reason'] === 'tool_calls');

$fixture_noargs = array(
	'choices' => array(0 => array('finish_reason'=>'stop', 'message'=>array('role'=>'assistant', 'content'=>'hello'))),
	'usage' => array(),
);
$norm2 = $openai->normalize($fixture_noargs);
check('no tool_calls -> empty array present', isset($norm2['tool_calls']) && $norm2['tool_calls'] === array());

$fixture_badargs = array(
	'choices' => array(0 => array('finish_reason'=>'tool_calls', 'message'=>array('role'=>'assistant', 'content'=>'',
		'tool_calls' => array(array('id'=>'c', 'type'=>'function', 'function'=>array('name'=>'t', 'arguments'=>'not-json{')))))),
);
$norm3 = $openai->normalize($fixture_badargs);
check('invalid arguments JSON -> args array()', $norm3['tool_calls'][0]['args'] === array());

// ============================================================================
// 2) normalize(): Anthropic dialect response with tool_use block
// ============================================================================
echo "== Anthropic normalize() ==\n";
$anthropic = new AIBridgeConnectorAnthropic();

$fixture_anthropic = array(
	'stop_reason' => 'tool_use',
	'content' => array(
		array('type'=>'text', 'text'=>'Let me check.'),
		array('type'=>'tool_use', 'id'=>'toolu_1', 'name'=>'dolibarr_aggregate', 'input'=>array('object'=>'invoice', 'metric'=>'sum_ttc')),
	),
	'usage' => array('input_tokens'=>7, 'output_tokens'=>3),
);
$norma = $anthropic->normalize($fixture_anthropic);
check('ok=true', $norma['ok'] === true);
check('text from block', $norma['text'] === 'Let me check.');
check('tool_calls shape', $norma['tool_calls'] === array(0 => array('id'=>'toolu_1', 'name'=>'dolibarr_aggregate', 'args'=>array('object'=>'invoice', 'metric'=>'sum_ttc'))));
check('finish_reason kept (dialect)', $norma['finish_reason'] === 'tool_use');

$norma2 = $anthropic->normalize(array('stop_reason'=>'end_turn', 'content'=>array(array('type'=>'text', 'text'=>'done')), 'usage'=>array()));
check('no tool_use -> empty array present', isset($norma2['tool_calls']) && $norma2['tool_calls'] === array());

// ============================================================================
// 3) buildMessages(): OpenAI dialect round-trip
// ============================================================================
echo "== OpenAI buildMessages() ==\n";
$bm = new ReflectionMethod('AIBridgeConnectorOpenAI', 'buildMessages');
$bm->setAccessible(true);

$history = array(
	array('role'=>'user', 'content'=>'How many invoices in august?'),
	array('role'=>'assistant', 'content'=>'', 'tool_calls'=>array(
		array('id'=>'call_1', 'name'=>'dolibarr_aggregate', 'args'=>array('object'=>'invoice', 'metric'=>'count', 'date_from'=>'2026-08-01')),
	)),
	array('role'=>'tool', 'tool_call_id'=>'call_1', 'content'=>'{"count":47}'),
	array('role'=>'user', 'content'=>'thanks <b>mate</b>'),
);
$out = $bm->invoke($openai, $history, 'You are a test.', '1');

check('message count (system + 4)', count($out) === 5);
check('system prepended', $out[0]['role'] === 'system');
check('assistant tool_calls serialized', isset($out[2]['tool_calls']) && $out[2]['tool_calls'][0]['type'] === 'function'
	&& $out[2]['tool_calls'][0]['function']['name'] === 'dolibarr_aggregate'
	&& is_string($out[2]['tool_calls'][0]['function']['arguments'])
	&& json_decode($out[2]['tool_calls'][0]['function']['arguments'], true) === array('object'=>'invoice', 'metric'=>'count', 'date_from'=>'2026-08-01')
	&& $out[2]['tool_calls'][0]['id'] === 'call_1');
check('tool result: role/tool_call_id', $out[3]['role'] === 'tool' && $out[3]['tool_call_id'] === 'call_1');
check('tool result content untouched (payload)', $out[3]['content'] === '{"count":47}');
check('user prose still html-cleaned', $out[4]['content'] === 'thanks mate');

// ============================================================================
// 4) buildMessages(): Anthropic dialect round-trip
// ============================================================================
echo "== Anthropic buildMessages() ==\n";
$bma = new ReflectionMethod('AIBridgeConnectorAnthropic', 'buildMessages');
$bma->setAccessible(true);

$history_a = array(
	array('role'=>'user', 'content'=>'How much did I invoice in august?'),
	array('role'=>'assistant', 'content'=>'Let me check.', 'tool_calls'=>array(
		array('id'=>'toolu_1', 'name'=>'dolibarr_aggregate', 'args'=>array('object'=>'invoice', 'metric'=>'sum_ttc', 'date_from'=>'2026-08-01')),
	)),
	array('role'=>'tool', 'tool_call_id'=>'toolu_1', 'content'=>'{"sum_ttc":512340.50}'),
	array('role'=>'user', 'content'=>'thanks <b>mate</b>'),
);
$outa = $bma->invoke($anthropic, $history_a, 'You are a test.', '1');

check('message count (4; system folded into param)', count($outa['messages']) === 4);
check('system returned separately', $outa['system'] === 'You are a test.');
check('assistant turn = text block + tool_use block',
	isset($outa['messages'][1]['content'][0]) && $outa['messages'][1]['content'][0]['type'] === 'text' && $outa['messages'][1]['content'][0]['text'] === 'Let me check.'
	&& isset($outa['messages'][1]['content'][1]) && $outa['messages'][1]['content'][1]['type'] === 'tool_use'
	&& $outa['messages'][1]['content'][1]['id'] === 'toolu_1'
	&& $outa['messages'][1]['content'][1]['name'] === 'dolibarr_aggregate'
	&& $outa['messages'][1]['content'][1]['input'] === array('object'=>'invoice', 'metric'=>'sum_ttc', 'date_from'=>'2026-08-01'));
check('tool result -> user turn with tool_result block',
	$outa['messages'][2]['role'] === 'user'
	&& $outa['messages'][2]['content'][0]['type'] === 'tool_result'
	&& $outa['messages'][2]['content'][0]['tool_use_id'] === 'toolu_1'
	&& $outa['messages'][2]['content'][0]['content'] === '{"sum_ttc":512340.50}');
check('user prose still html-cleaned', $outa['messages'][3]['content'] === 'thanks mate');

// assistant tool request WITHOUT text -> blocks contain only tool_use
$history_b = array(
	array('role'=>'user', 'content'=>'go'),
	array('role'=>'assistant', 'content'=>'', 'tool_calls'=>array(array('id'=>'t2', 'name'=>'dolibarr_list', 'args'=>array('object'=>'propal')))),
	array('role'=>'tool', 'tool_call_id'=>'t2', 'content'=>'[]'),
);
$outb = $bma->invoke($anthropic, $history_b, '', '1');
check('empty assistant text -> tool_use block only', $outb['messages'][1]['content'] === array(0 => array('type'=>'tool_use', 'id'=>'t2', 'name'=>'dolibarr_list', 'input'=>array('object'=>'propal'))));

// history system role merged into the system param
$history_c = array(
	array('role'=>'system', 'content'=>'extra rule'),
	array('role'=>'user', 'content'=>'hi'),
);
$outc = $bma->invoke($anthropic, $history_c, 'base prompt', '1');
check('history system merged into system param', $outc['system'] === "base prompt\n\nextra rule");

// ============================================================================
// 5) symmetry: normalized -> dialect -> normalized keeps the shape
// ============================================================================
echo "== symmetry (openai dialect) ==\n";
$fixture_sym = array('choices'=>array(0=>array('finish_reason'=>'tool_calls', 'message'=>array(
	'role'=>'assistant', 'content'=>'Let me check.',
	'tool_calls'=>array(array('id'=>'toolu_1', 'type'=>'function', 'function'=>array('name'=>'dolibarr_aggregate', 'arguments'=>'{"object":"invoice"}'))),
))), 'usage'=>array());
$rec = $openai->normalize($fixture_sym);
check('normalized -> dialect -> normalized keeps shape',
	$rec['tool_calls'] === array(0 => array('id'=>'toolu_1', 'name'=>'dolibarr_aggregate', 'args'=>array('object'=>'invoice')))
	&& $rec['text'] === 'Let me check.');

// ============================================================================
// 6) translateTools(): openai-shape declarations -> anthropic dialect
// ============================================================================
echo "== Anthropic translateTools() ==\n";
$tt = new ReflectionMethod('AIBridgeConnectorAnthropic', 'translateTools');
$tt->setAccessible(true);

$decl = array(
	array('type'=>'function', 'function'=>array(
		'name'=>'dolibarr_list',
		'description'=>'List business objects',
		'parameters'=>array('type'=>'object', 'properties'=>array('object'=>array('type'=>'string')), 'required'=>array('object')),
	)),
	array('name'=>'already_anthropic', 'description'=>'passthrough', 'input_schema'=>array('type'=>'object', 'properties'=>array())),
	'not-an-array',
	array('type'=>'function', 'function'=>array('name'=>'no_params')),
);
$t = $tt->invoke($anthropic, $decl);
check('openai shape translated', $t[0] === array('name'=>'dolibarr_list', 'description'=>'List business objects',
	'input_schema'=>array('type'=>'object', 'properties'=>array('object'=>array('type'=>'string')), 'required'=>array('object'))));
check('anthropic shape passthrough', $t[1] === array('name'=>'already_anthropic', 'description'=>'passthrough', 'input_schema'=>array('type'=>'object', 'properties'=>array())));
check('garbage entries skipped', count($t) === 3);
check('missing parameters -> default schema', $t[2] === array('name'=>'no_params', 'description'=>'', 'input_schema'=>array('type'=>'object', 'properties'=>array())));

// ============================================================================
// DSML tolerance: tool calls leaked as plain text (deepseek experimental models)
// Real-world fixtures from a live leak on deepseek-v4-flash-vision-exp (2-sep-26).
// ============================================================================
echo "== DSML leak tolerance (openai connector) ==\n";

$dsml_one = "Entendido, continúo. Voy a revisar el contexto.\n\n<｜｜DSML｜｜tool_calls>\n"
	."<｜｜DSML｜｜invoke name=\"dolibarr_code_fetch\">\n"
	."<｜｜DSML｜｜parameter name=\"path\" string=\"true\">compta/facture/card.php</｜｜DSML｜｜parameter>\n"
	."<｜｜DSML｜｜parameter name=\"offset\" string=\"false\">160</｜｜DSML｜｜parameter>\n"
	."<｜｜DSML｜｜parameter name=\"lines\" string=\"false\">20</｜｜DSML｜｜parameter>\n"
	."</｜｜DSML｜｜invoke>\n"
	."</｜｜DSML｜｜tool_calls>";
$d1 = AIBridgeConnectorOpenAI::extractDsmlToolCalls($dsml_one);
check('leaked block parsed: 1 call', count($d1['tool_calls']) === 1);
check('leaked call name + string arg', $d1['tool_calls'][0]['name'] === 'dolibarr_code_fetch' && $d1['tool_calls'][0]['args']['path'] === 'compta/facture/card.php');
check('non-string params cast to numbers', $d1['tool_calls'][0]['args']['offset'] === 160 && $d1['tool_calls'][0]['args']['lines'] === 20);
check('leaked block removed from text', $d1['text'] === 'Entendido, continúo. Voy a revisar el contexto.');
check('normalized ids are non-empty', is_string($d1['tool_calls'][0]['id']) && $d1['tool_calls'][0]['id'] !== '');

$dsml_multi = "<｜｜DSML｜｜tool_calls>\n"
	."<｜｜DSML｜｜invoke name=\"dolibarr_capabilities\"/>\n"
	."<｜｜DSML｜｜invoke name=\"dolibarr_my_permissions\"></｜｜DSML｜｜invoke>\n"
	."</｜｜DSML｜｜tool_calls>";
$d2 = AIBridgeConnectorOpenAI::extractDsmlToolCalls("Continúo.\n".$dsml_multi);
check('self-closing + empty invokes parsed: 2 calls', count($d2['tool_calls']) === 2
	&& $d2['tool_calls'][0]['name'] === 'dolibarr_capabilities' && $d2['tool_calls'][0]['args'] === array()
	&& $d2['tool_calls'][1]['name'] === 'dolibarr_my_permissions');

$d3 = AIBridgeConnectorOpenAI::extractDsmlToolCalls('Plain answer without any leak.');
check('no marker: text untouched, no calls', $d3 === array('text'=>'Plain answer without any leak.', 'tool_calls'=>array()));

$d4 = AIBridgeConnectorOpenAI::extractDsmlToolCalls("<｜｜DSML｜｜tool_calls>\ntruncated block without closing");
check('incomplete block left untouched', $d4['tool_calls'] === array());

// integration through normalize(): a provider response whose content carries the leak
$openai = new AIBridgeConnectorOpenAI();
$decoded = array('choices'=>array(0=>array('message'=>array(
	'role'=>'assistant',
	'content'=>$dsml_one,
	'reasoning_content'=>'planning text',
), 'finish_reason'=>'stop')), 'usage'=>array('prompt_tokens'=>10, 'completion_tokens'=>5));
$norm = $openai->normalize($decoded);
check('normalize() converts leaked text into structured tool_calls', count($norm['tool_calls']) === 1 && $norm['tool_calls'][0]['name'] === 'dolibarr_code_fetch');
check('normalize() cleans the text', $norm['text'] === 'Entendido, continúo. Voy a revisar el contexto.');

$decoded_struct = array('choices'=>array(0=>array('message'=>array(
	'role'=>'assistant',
	'content'=>$dsml_one,
	'tool_calls'=>array(array('id'=>'real_1', 'type'=>'function', 'function'=>array('name'=>'dolibarr_get', 'arguments'=>'{"id":7}'))),
), 'finish_reason'=>'tool_calls')), 'usage'=>array());
$norm_struct = $openai->normalize($decoded_struct);
check('structured field wins over DSML text', count($norm_struct['tool_calls']) === 1 && $norm_struct['tool_calls'][0]['id'] === 'real_1');

// ============================================================================
// Result
// ============================================================================
echo "\n".$checks." checks, ".count($failures)." failures\n";
exit(empty($failures) ? 0 : 1);
