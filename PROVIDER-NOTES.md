# Provider quirks and compatibility notes

> Field notes from ~3 years of production AI traffic through our modules (TicketPlus, Assistants,
> AI Writer) and now AI-Bridge. Every item below is implemented in AI-Bridge and verified against
> real provider payloads, most were diagnosed from telemetry, not from documentation. Providers
> change fast: verify against yours. Corrections and additions welcome.

## 1. `max_tokens` is a trap for reasoning models

Reasoning models spend their hidden reasoning tokens INSIDE the same output budget. A hard cap
truncates the visible answer, or empties it entirely with small budgets. Real case: a JSON
summary cut at exactly 300 output tokens, `finish_reason=length`, broken mid-word.

What we do: the requested size becomes a word-count instruction merged into `system`
(deterministic per value → prompt caches keep hitting) and no hard cap is sent. Anthropic keeps
its protocol-required default.

## 2. Prompt caching in the Anthropic dialect is opt-in

Without explicit `cache_control: ephemeral` breakpoints (on the system block and the last tool),
Anthropic serves 100% of those tokens at full input price on every call. Mark the stable prefix
yourself.

Related, OpenAI-dialect APIs: there are no conversation ids: prefix caching is purely byte-based. Keep the head of the payload byte-identical within a turn: no timestamps, nonces or
per-request noise near the head; a size instruction derived deterministically from the requested
value keeps the prefix stable.

## 3. Providers reject optional parameters: retry degraded instead of failing

gpt-5 rejects `temperature`; some Anthropic models reject small `max_tokens`. Send the minimal
payload first and, on a 4xx parameter error, retry ONCE with the optional parameters stripped.
A degraded answer beats a parameter error surfaced to the user.

## 4. Some reasoning models answer with an empty final message

Verified in the wild: `finish_reason=stop` with everything inside `reasoning_content` and an
empty `content`, a non-deterministic flake (the same call works most of the time). What we do:
retry once without the system message and adopt the retry if it produces text.

## 5. Tool-calling dialects differ, and some models leak their internal format

- Declarations: the OpenAI shape (`{type:'function', function:{name, description, parameters}}`)
  is the de-facto universal. Anthropic needs `{name, description, input_schema}`. Translate.
- Responses: OpenAI `tool_calls[].function.arguments` is a JSON STRING (decode it; invalid JSON →
  empty array, never a crash), Anthropic `tool_use.input` is already an object.
- Round-trip: assistant turns may carry `tool_calls`; a `role:'tool'` turn carries `tool_call_id`
  → on the Anthropic dialect that becomes a user turn with a `tool_result` block. Tool-result
  content is payload: never HTML-clean it.
- Some OpenAI-dialect models emit their internal DSML tool-call format as plain text
  (`<｜｜DSML｜｜tool_calls>...` with fullwidth pipes), usually mid-conversation after seeing
  previous calls. When the structured field is absent, parse complete leaked blocks into the
  normalized shape and strip them from the text; incomplete blocks stay untouched; the structured
  field always wins when present.

## 6. `finish_reason` / `stop_reason` normalization

OpenAI speaks `stop | length | tool_calls`; Anthropic speaks `end_turn | max_tokens | tool_use`.
Map them to one vocabulary and watch `length`/`max_tokens`; those rows are the audit trail for
"why is this JSON half-broken?" (silently truncated answers).

## 7. Error bodies are chaos: build one extractor

FastAPI `detail` arrays (join the messages), flat `detail` strings (fal.ai billing/infra, e.g.
their undocumented "User is locked. Reason: TOP_UP"), OpenAI/Anthropic `error.message`, and
finally the raw body truncated. Escape with ENT_NOQUOTES so JSON stays readable inside HTML
contexts (no `&quot;` soup in error modals). Add actionable hints where you can: a billing lock
should link to the billing page.

## 8. `/models` catalogs give you no capability metadata

Vision / reasoning / web-search / max-output must come from name heuristics plus manual override.
And assume the catalog changes under you: re-sync live, preserve per-model admin decisions across
syncs, delete what disappeared. Catalog fallbacks: NEVER fall back to a cached catalog on
401/403 (a failed key must fail loudly, not silently serve a stale list); fallback only for 404/5xx/network.

## 9. Multimodal shapes multiply

The same image arrives as normalized `image/source/base64`, OpenAI `image_url` arrays or data-URI
strings depending on the code path. Accept every known shape and translate to the dialect at the
connector. Do not police attachments beyond your own UX: a model that rejects an image answers
4xx and you surface it normalized.

## 10. Telemetry is your teacher

Log every call (module/consumer, user, tokens in/out, latency, finish reason) and give it
retention. Most of the notes above were diagnosed from telemetry, not from provider docs:
`finish_reason=length` rows find silently truncated answers; >30s rows find timeouts before your
users do.

---

**Where this lives in AI-Bridge**: `INTEGRATION.md` is the stable facade contract for module
authors; `ChangeLog.md` documents each of these fixes with its real-world case. PRs with
additions (or disagreements!) are welcome. Half of these notes came from bugs other people's
models threw at us.
