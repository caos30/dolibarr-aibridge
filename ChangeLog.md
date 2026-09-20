--------------------------------------
   AI-BRIDGE MODULE CHANGELOG
--------------------------------------

## v 1.3.0 [pendiente]
- Added: Anthropic prompt caching. The connector marks the stable prefix of every conversation (tools + system, via `cache_control: ephemeral` breakpoints on the system block and the last tool) — without those explicit marks Anthropic serves 100% of those tokens at full input price on every call. Consumers get it for free, no facade change.
- Added: `scripts/cache_probe.php` — manual CLI probe (fires 2 real calls, cents of a cent) that verifies per provider+model whether prefix caching is actually being served, reading the cache fields of each dialect (`prompt_tokens_details.cached_tokens` / `prompt_cache_hit_tokens` / `cache_read_input_tokens`). Born from the 99%-cache-miss investigation on deepseek-v4-flash-vision-exp.
- Added: complete tool-calling round-trip for both connectors. Responses now include a normalized `tool_calls` array (`id`, `name`, `args` as array — the OpenAI `arguments` JSON string is decoded, invalid JSON degrades to an empty array; Anthropic `tool_use` blocks map to the same shape). The conversation history accepts the normalized loop shapes: assistant turns may carry `tool_calls` (serialized to each dialect: OpenAI `function.arguments` JSON string / Anthropic `tool_use` blocks) and `role=>'tool'` turns carry `tool_call_id` (translated to a user turn with a `tool_result` block on the Anthropic protocol). Tool-result content is payload data and is never html-cleaned. Contract documented in INTEGRATION.md + facade docblocks.
- Added: DSML leak tolerance on the OpenAI connector. Some OpenAI-dialect models (observed on deepseek experimental builds) emit the tool call as plain text in their internal DSML dialect (`<｜｜DSML｜｜tool_calls>...`, fullwidth ｜) instead of the structured field — usually mid-conversation, after seeing previous calls. When the structured `tool_calls` are absent, the connector now parses complete leaked blocks into the normalized shape (values cast by the `string="true|false"` hint; self-closing invokes supported), removes the block from the text and lets the consumer engine execute the calls normally. Incomplete blocks are left untouched; the structured field always wins when present. Fixtures in `tests/tool_roundtrip_test.php` from a real production leak.
- Added: the Anthropic connector translates tool DECLARATIONS from the de-facto universal OpenAI shape (`{type:'function', function:{name, description, parameters}}`) into `{name, description, input_schema}`, so consumers declare their tools once in the OpenAI shape regardless of the provider protocol (declarations already in the Anthropic shape pass through).
- Fixed: the Anthropic connector REPLACED the `system` parameter when a `system` role arrived inside the history instead of appending to it (pre-existing bug, caught by the new deterministic tests).
- Added: `tests/tool_roundtrip_test.php` — offline deterministic test (fixtures, no network, no cost) covering normalize/buildMessages of both dialects, the loop shapes, normalized→dialect→normalized symmetry and the tools translation. The Anthropic message loop was extracted into a protected `buildMessages()` (same shape as the OpenAI one) to make it testable.
- Added: vector math helpers in the facade — `AIBridge::emb_similarity($v1, $v2)` and `AIBridge::emb_most_similar($vector, $candidates)`. Pure local computation (no network, no database) of the two primitives every RAG needs, with the normalized `{ok, ...}` shape and descriptive errors (dimension mismatch, zero magnitude, unknown metric) instead of silent nulls. Deterministic test included (`tests/emb_math_test.php`).
- Improved: the integration guide's dependency section now explains WHEN to declare the hard `depends` (AI essential for every feature of your module) versus the runtime soft check (module keeps non-AI features working), with both snippets (ecosystem rule D1).

## v 1.2.2 [pendiente]
- Fixed: provider error bodies no longer reach consumer modules HTML-escaped (`&quot;` soup in error modals). `aibridge_truncate_log()` stays telemetry-only; the error strings returned by connectors are now built by the shared `extractApiError()` helper (FastAPI `detail` arrays, flat `detail` strings — fal.ai billing/infra —, OpenAI/Anthropic `error.message`, raw-body fallback) and escaped with ENT_NOQUOTES (readable JSON, HTML-safe).
- Improved: fal.ai billing locks (HTTP 402/403 "User is locked. Reason: TOP_UP" — undocumented by fal) now surface an actionable message pointing to https://fal.ai/dashboard/billing instead of a cryptic code.

## v 1.2.1 [2026-09-01]
- Added: multimodal message content parts are now protocol-agnostic. Image parts are accepted in any known shape (normalized `image/source/base64`, OpenAI `image_url` array or data-URI string) and translated to the provider dialect by each connector, so consumer modules never need to know the protocol (first consumer: Assistants v23).
- Added: `AIBridge::models()` picker entries now include `price_in` / `price_out` (best-effort catalog prices, when known).
- Fixed: the facade file now includes its own lib — using `AIBridge::chat('', ...)` (the documented zero-config style) without loading `aibridge.lib.php` first was fatal ("undefined function").
- Improved: new degradation rule on empty final answers. Some experimental reasoning models occasionally return `finish_reason=stop` with ALL the output inside `reasoning_content` and an empty final content (verified: deepseek-v4-flash-vision-exp flakes), which made the chat UI show only the "Reasoning" box. Both connectors now retry once without the system message and adopt the retry when it produces text.

## v 1.2.0 [2026-08-31]
- Added: AIBridge::models($type, $provider='') in the facade, a cross-provider list of usable models (provider, label, model, default flag, capabilities) to feed model pickers in consumer modules' configuration (e.g. chatbot setup in TicketPlus).
- Added: retention lottery on the API calls log: 5% chance on each completed call to purge records older than the configured retention. Amortized self-compaction with no cron needed.
- Improved: "purge older records" on the calls page now also sets the automatic retention (7/30/90/180/365 days).
- Added: new admin "Changelog" tab (always-fresh from the release server) and update-available alert on the module configuration; new Catalan, German, French, Italian and Portuguese translations (7 languages).
- Added: per-task default models — new "Default models" admin tab to choose the default provider+model for text generation, image generation and embeddings. The facade becomes provider-agnostic: AIBridge::chat('', ...), image('', ...) and embed() without an explicit provider resolve the configured default and, when not set or stale, the first active provider with a usable model of that kind (graceful degradation, never an error). New AIBridge::defaultModel($verb) tells consumer modules what would answer (provider, model, source).

## v 1.1.0 [2026-08-31]
- Added: provider logos stored in the database (base64 + format, no file paths). Seeded from the bundled icons when the module is activated; upload/replace/remove on each provider card (PNG or script-free SVG, max 100 KB).
- Improved: providers page UX: presets in a single table with one connect button per row, ON/OFF toggle inside the Activated column, icon-only actions, alphabetical order, already-connected presets hidden, "back to list" link.
- Improved: tester page with dependent provider -> model selects (no page reload).
- Fixed: rekeying a custom provider no longer resets its label, protocol or base URL.

## v 1.0.0 [2026-08-31]
- First public release.
- Normalized @stable facade for consumer modules: AIBridge::chat(), embed(), image(), listModels(), getProviders(), getDefaultModel().
- Providers are data, not code: preset catalog (OpenAI, Anthropic, Perplexity, DeepSeek, Mistral, fal.ai) plus Custom providers (OpenAI-compatible / Anthropic-compatible, self-hosted like Ollama, LM Studio, vLLM or OpenRouter).
- API keys encrypted per entity (Dolibarr "_KEY" constants convention).
- Live model list autodetection through GET {base}/models when the key is saved, with a fallback catalog only for network failures (never for authentication errors).
- Per-protocol connectors (OpenAI, Anthropic) plus an isolated fal.ai image-generation plugin.
- Capabilities heuristic (vision, reasoning, web search) with manual override per model.
- Telemetry of every AI call (latency, tokens, consumer module) with automatic retention cleanup.
- Admin area: providers, API tester, API calls log.
- Compatible Dolibarr 15-23, PHP 7.4+.
