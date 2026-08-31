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
 * \file		htdocs/custom/aibridge/lib/aibridge_presets.lib.php
 * \ingroup	aibridge
 * \brief		Static catalog of provider PRESETS (data, not code).
 *
 * A preset describes HOW to talk to a provider: protocol connector,
 * base url, where to get an API key and an optional fallback model
 * catalog used when the provider /models endpoint can't be reached.
 * Adding a provider = adding an entry here (or, since v1, a "Custom"
 * provider from the admin UI). No connector code is needed unless a
 * provider speaks a protocol we don't support yet.
 *
 * The live model list always comes from GET {base}/models when the key
 * is saved; the fallback catalog is only a safety net and its prices
 * are informational (hidden by default in the UI).
 */

/**
 * Return the static preset catalog.
 * Keys are provider codes (lowercase, alnum), used as llx_aibridge_providers.code.
 *
 * @return	array
 */
function aibridge_presets()
{
	static $presets = null;	// load once per request
	if (is_array($presets)) return $presets;

	$presets = array(

		'openai' => array(
			'label'			=> 'OpenAI',
			'protocol'		=> 'openai_compatible',
			'base_url'		=> 'https://api.openai.com/v1',
			'url_get_key'	=> 'https://platform.openai.com/api-keys',
			'icon'			=> 'fa-robot',
			'def_model'		=> 'gpt-4o-mini',
			'fallback_models' => array(
				'gpt-4.1'		=> array('type'=>'conversation', 'price_in'=>'$0.50 / 2.00', 'price_out'=>'$8.00', 'vision'=>'1'),
				'gpt-4.1-mini'	=> array('type'=>'conversation', 'price_in'=>'$0.10 / 0.40', 'price_out'=>'$1.60', 'vision'=>'1'),
				'gpt-4.1-nano'	=> array('type'=>'conversation', 'price_in'=>'$0.025 / 0.10', 'price_out'=>'$0.40', 'vision'=>'1'),
				'gpt-4o'		=> array('type'=>'conversation', 'price_in'=>'$1.25 / 2.50', 'price_out'=>'$10.00', 'vision'=>'1'),
				'gpt-4o-mini'	=> array('type'=>'conversation', 'price_in'=>'$0.075 / 0.15', 'price_out'=>'$0.60', 'vision'=>'1'),
				'gpt-5'			=> array('type'=>'conversation', 'price_in'=>'$0.125 / 1.25', 'price_out'=>'$10.00', 'vision'=>'1', 'reasoning'=>'1'),
				'gpt-5-mini'	=> array('type'=>'conversation', 'price_in'=>'$0.025 / 0.25', 'price_out'=>'$2.00', 'vision'=>'1', 'reasoning'=>'1'),
				'gpt-5-nano'	=> array('type'=>'conversation', 'price_in'=>'$0.005 / 0.05', 'price_out'=>'$0.40', 'vision'=>'1', 'reasoning'=>'1'),
				'o3-mini'		=> array('type'=>'conversation', 'price_in'=>'$0.55 / 1.10', 'price_out'=>'$4.40', 'reasoning'=>'1'),
				'o4-mini'		=> array('type'=>'conversation', 'price_in'=>'$1.00 / 4.00', 'price_out'=>'$16.00', 'reasoning'=>'1', 'vision'=>'1'),
				'text-embedding-3-small'	=> array('type'=>'embeddings', 'price_in'=>'$0.02'),
				'text-embedding-3-large'	=> array('type'=>'embeddings', 'price_in'=>'$0.13'),
			),
		),

		'anthropic' => array(
			'label'			=> 'Anthropic (Claude)',
			'protocol'		=> 'anthropic_compatible',
			'base_url'		=> 'https://api.anthropic.com',
			'url_get_key'	=> 'https://console.anthropic.com/settings/keys',
			'icon'			=> 'fa-atom',
			'def_model'		=> 'claude-3-5-haiku-latest',
			'fallback_models' => array(
				'claude-3-haiku-20240307'	=> array('type'=>'conversation', 'price_in'=>'$0.25', 'price_out'=>'$1.25', 'context'=>'200k'),
				'claude-3-5-haiku-latest'	=> array('type'=>'conversation', 'price_in'=>'$0.80', 'price_out'=>'$4.00', 'context'=>'200k'),
				'claude-3-5-sonnet-latest'	=> array('type'=>'conversation', 'price_in'=>'$3.00', 'price_out'=>'$15.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'claude-3-7-sonnet-latest'	=> array('type'=>'conversation', 'price_in'=>'$3.00', 'price_out'=>'$15.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'claude-sonnet-4-20250514'	=> array('type'=>'conversation', 'price_in'=>'$3.00', 'price_out'=>'$15.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'claude-3-opus-latest'		=> array('type'=>'conversation', 'price_in'=>'$15.00', 'price_out'=>'$75.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'claude-opus-4-0'			=> array('type'=>'conversation', 'price_in'=>'$15.00', 'price_out'=>'$75.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'claude-opus-4-1'			=> array('type'=>'conversation', 'price_in'=>'$15.00', 'price_out'=>'$75.00', 'context'=>'200k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
			),
		),

		'perplexity' => array(
			'label'			=> 'Perplexity',
			'protocol'		=> 'openai_compatible',
			'base_url'		=> 'https://api.perplexity.ai',
			'url_get_key'	=> 'https://www.perplexity.ai/settings/api',
			'icon'			=> 'fa-search',
			'def_model'		=> 'sonar',
			'fallback_models' => array(
				'sonar'					=> array('type'=>'conversation', 'price_in'=>'$1.00', 'price_out'=>'$1.00', 'context'=>'127k', 'web_search'=>'1'),
				'sonar-pro'				=> array('type'=>'conversation', 'price_in'=>'$3.00', 'price_out'=>'$15.00', 'context'=>'200k', 'max_output'=>'8k', 'web_search'=>'1'),
				'sonar-reasoning'		=> array('type'=>'conversation', 'price_in'=>'$1.00', 'price_out'=>'$5.00', 'context'=>'200k', 'max_output'=>'8k', 'reasoning'=>'1', 'web_search'=>'1'),
				'sonar-reasoning-pro'	=> array('type'=>'conversation', 'price_in'=>'$2.00', 'price_out'=>'$8.00', 'context'=>'200k', 'max_output'=>'8k', 'reasoning'=>'1', 'web_search'=>'1'),
				'sonar-deep-research'	=> array('type'=>'conversation', 'price_in'=>'$3.00', 'price_out'=>'$8.00', 'context'=>'200k', 'max_output'=>'8k', 'reasoning'=>'1', 'web_search'=>'1'),
			),
		),

		'deepseek' => array(
			'label'			=> 'DeepSeek',
			'protocol'		=> 'openai_compatible',
			'base_url'		=> 'https://api.deepseek.com',
			'url_get_key'	=> 'https://platform.deepseek.com/api_keys',
			'icon'			=> 'fa-water',
			'def_model'		=> 'deepseek-chat',
			'fallback_models' => array(
				'deepseek-chat'		=> array('type'=>'conversation', 'price_in'=>'$0.07 / 0.56', 'price_out'=>'$1.68', 'context'=>'128k', 'max_output'=>'8k'),
				'deepseek-reasoner'	=> array('type'=>'conversation', 'price_in'=>'$0.07 / 0.56', 'price_out'=>'$1.68', 'context'=>'128k', 'max_output'=>'32k', 'reasoning'=>'1'),
			),
		),

		'mistral' => array(
			'label'			=> 'Mistral AI',
			'protocol'		=> 'openai_compatible',
			'base_url'		=> 'https://api.mistral.ai/v1',
			'url_get_key'	=> 'https://console.mistral.ai/api-keys',
			'icon'			=> 'fa-wind',
			'def_model'		=> 'mistral-small-latest',
			'fallback_models' => array(
				'ministral-3b-latest'	=> array('type'=>'conversation', 'price_in'=>'$0.04', 'price_out'=>'$0.04', 'context'=>'128k'),
				'ministral-8b-latest'	=> array('type'=>'conversation', 'price_in'=>'$0.10', 'price_out'=>'$0.10', 'context'=>'128k'),
				'pixtral-12b'			=> array('type'=>'conversation', 'price_in'=>'$0.15', 'price_out'=>'$0.15', 'context'=>'128k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'mistral-small-latest'	=> array('type'=>'conversation', 'price_in'=>'$0.10', 'price_out'=>'$0.30', 'context'=>'32k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'mistral-medium-latest'	=> array('type'=>'conversation', 'price_in'=>'$0.40', 'price_out'=>'$2.00', 'context'=>'128k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'mistral-large-latest'	=> array('type'=>'conversation', 'price_in'=>'$2.00', 'price_out'=>'$6.00', 'context'=>'128k'),
				'pixtral-large-latest'	=> array('type'=>'conversation', 'price_in'=>'$2.00', 'price_out'=>'$6.00', 'context'=>'128k', 'vision'=>'.jpg,.jpeg,.png,.gif,.webp'),
				'mistral-embed'			=> array('type'=>'embeddings', 'price_in'=>'$0.10', 'context'=>'32k'),
			),
		),

		'falai' => array(
			'label'			=> 'fal.ai (image generation)',
			'protocol'		=> 'plugin_falai',
			'base_url'		=> 'https://fal.run',
			'url_get_key'	=> 'https://fal.ai/dashboard/keys',
			'icon'			=> 'fa-image',
			'def_model'		=> 'flux-schnell',
			'fallback_models' => array(
				'flux-schnell'			=> array('type'=>'image-gen', 'price_in'=>'$0.003 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/flux/schnell', 'steps'=>'8'),
				'flux-dev'				=> array('type'=>'image-gen', 'price_in'=>'$0.025 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/flux/dev', 'steps'=>'28'),
				'flux-pro'				=> array('type'=>'image-gen', 'price_in'=>'$0.050 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/flux-pro', 'steps'=>'28'),
				'fast-sdxl'				=> array('type'=>'image-gen', 'price_in'=>'$0.001 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/fast-sdxl', 'steps'=>'25'),
				'lightning-sdxl'		=> array('type'=>'image-gen', 'price_in'=>'$0.0004 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/fast-lightning-sdxl', 'steps'=>'4'),
				'sd-v3-medium'			=> array('type'=>'image-gen', 'price_in'=>'$0.035 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/stable-diffusion-v3-medium', 'steps'=>'28'),
				'nano-banana'			=> array('type'=>'image-gen', 'price_in'=>'$0.039 / 1Mpx', 'endpoint'=>'https://fal.run/fal-ai/nano-banana', 'steps'=>'12'),
			),
		),
	);

	return $presets;
}

/**
 * Return one preset by provider code
 *
 * @param	string	$code	Provider code (key of aibridge_presets())
 * @return	array|null
 */
function aibridge_preset($code)
{
	$presets = aibridge_presets();
	return isset($presets[$code]) ? $presets[$code] : null;
}

/**
 * Return the label of a protocol
 *
 * @param	string	$protocol	Protocol code
 * @return	string
 */
function aibridge_protocol_label($protocol)
{
	if ($protocol == 'openai_compatible')		return 'OpenAI-compatible (chat/completions + models)';
	if ($protocol == 'anthropic_compatible')	return 'Anthropic-compatible (messages)';
	if ($protocol == 'plugin_falai')			return 'fal.ai plugin (image generation)';
	return $protocol;
}
