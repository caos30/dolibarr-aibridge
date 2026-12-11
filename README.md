# AI-Bridge for Dolibarr

**Shared AI connectivity layer for Dolibarr 15–24** (free module, GPL-3).

AI-Bridge decouples Dolibarr modules from AI providers:

- **Providers are data, not code**: OpenAI, Anthropic, Perplexity, DeepSeek, Mistral and fal.ai presets ship built-in, and a **Custom** entry (base URL + key + protocol) covers self-hosted endpoints like **Ollama, LM Studio, vLLM or OpenRouter**.
- **Two protocol connectors only**: `openai_compatible` (`POST {base}/chat/completions`, `GET {base}/models`) and `anthropic_compatible` (`POST {base}/v1/messages`). Multimedia (fal.ai image generation) lives behind an isolated plugin.
- **Model autodetection**: when you save an API key, AI-Bridge calls `GET /models` and stores the live model list. You then mark models as usable/visible — the pattern assistants users already know.
- **Encrypted keys, per entity**: API keys are stored as Dolibarr constants ending in `_KEY` (auto-encrypted by core) and everything is multi-company aware.
- **Telemetry built in**: latency (ms), token usage and consumer module of every call, with retention control.
- **Robustness rules baked in**: minimal payload by default, and one degraded retry (bare payload) when a provider rejects an optional parameter (`gpt-5/temperature`, `haiku/max_tokens`...).

## The stable facade (for module developers)

Consumer modules (assistants, ticketplus, ai-writer, yours) only rely on `AIBridge`:

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

$result = AIBridge::chat('openai', array(
    array('role' => 'user', 'content' => 'Summarize this...'),
), array('consumer' => 'mymodule', 'model' => 'gpt-4o-mini'));

if ($result['ok']) {
    echo $result['text'];                 // normalized answer
    echo $result['usage']['in'].'/'. $result['usage']['out'];  // tokens
} else {
    echo $result['error'];
}
```

Normalized chat response: `{ok, error, text, reasoning, citations[], usage:{in,out}, model, provider, ms, raw}` — no more parsing `choices[0]` vs `content[0]` per provider.

Also available: `AIBridge::embed()`, `AIBridge::image()` (fal.ai plugin), `AIBridge::listModels()`, `AIBridge::getProviders()`.

Semver applies to the facade only; everything else is `@internal`.

## Requirements

- Dolibarr 15–24
- PHP 7.4+
- cURL

## Install

1. Copy the module into `htdocs/custom/aibridge/` (or install the zip from Dolistore).
2. Enable it in *Home → Setup → Modules* (search "AI-Bridge").
3. Open its configuration page, paste an API key for a provider (or add a Custom one), and mark the models you want.
4. Check the **Tester** tab: it exercises the facade exactly like a consumer module.
5. The **Changelog** tab shows what's new in the latest published release and points out your installed version.

## Releases and version files

Each published release is mirrored at `https://imasdeweb.com/UserFiles/dolibarr/aibridge/` with three files (a single FTP upload from the module root):

- `version.txt` — version number of the last published release (used by the update check).
- `ChangeLog.md` — its changelog, rendered by the module **Changelog** tab (local `ChangeLog.md` is the fallback when the remote is unreachable).
- `providers.json` — public snapshot of the preset catalog (regenerate with `php scripts/build_providers_json.php` after changing `lib/aibridge_presets.lib.php`).

## License

GPL-3 or later. Copyright (c) 2026 Sergi Rodrigues / Imasdeweb - https://imasdeweb.com
