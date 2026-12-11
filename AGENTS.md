# AGENTS.md — working on the AI-Bridge module

Guidance for AI agents (and humans) editing `htdocs/custom/aibridge/`.

## What this is

Free Dolibarr third-party module (id **570019**) implementing the shared AI connectivity layer:
providers/keys/models in DB (per entity), connectors per protocol, telemetry, and a **stable
facade** consumed by other modules (Assistants, TicketPlus, AI Writer, third parties).
This dir is the module's LIVING git repo (single living version policy, Sergi 18-nov-2026):
it is anchored in the dolibarr24 QA instance and debuted on Dolistore as **24.0.0**. Older
matrix copies (dolibarr23 and below) are frozen deployments WITHOUT `.git` — never commit
there, never sync from them. Commit here and push to Gitea (`Dolibarr/AIBridge`).

**Anchor document: `docs/doc.md` — read it FIRST.** It records every decision (D1..Dn),
the file map, release workflow and session log. If your session changes the module, update it.
If anything contradicts it, the doc wins (after being updated).

## Hard rules

1. **Facade is sacred**: `class/AIBridge.class.php` is `@stable` with semver. Only ADD
   methods/signals; never break signatures or normalized response shapes.
2. **Compat 15–24, PHP 7.4+**: NO core APIs newer than v15. Use `$conf->aibridge->enabled`
   (never `isModEnabled()`), `dol_include_once()`, `dol_buildpath()`, `dol_escape_htmltag()`.
   Never hardcode `custom/` in paths.
3. Code, comments and lang files structure: **English** (public Dolistore module). GPL-3
   header on every PHP file.
4. **Entity awareness everywhere**: every query on `llx_aibridge_*` filters by
   `$conf->entity`; provider keys live in per-entity consts `AIBRIDGE_<CODE>_API_KEY`
   (suffix `_KEY` = auto-encrypted by the core at rest).
5. Keys are never logged, never printed (masking like `sk-...abcd` when a preview is needed).
6. No streaming/websockets: facade calls are synchronous (decision D12; realtime would be a
   different connector family).
7. **Descriptor discipline** (`core/modules/modAibridge.class.php`): it IS the module
   (consts, update badge). Any descriptor edit requires a **disable → re-enable** cycle by the
   user in *Home → Setup → Modules*. Prefer non-descriptor solutions when possible.
8. Failure model: no exceptions. Facade returns `array('ok'=>false,'error'=>...)`.

## File map (short version — full version in docs/doc.md §3)

| Path | Role |
|---|---|
| `class/AIBridge.class.php` | @stable facade: chat/embed/image/models/listModels/defaultModel... |
| `class/AIBridgeConnector*.class.php` | connectors: openai_compatible, anthropic_compatible |
| `class/AIBridgePluginFalAI.class.php` | image plugin (fal.ai) |
| `lib/aibridge.lib.php` | entity-aware DAO: providers/models/sync/heuristics/telemetry/**defaults**/**key importer** |
| `lib/aibridge_presets.lib.php` | preset catalog (DATA: protocol, base_url, def_model...) |
| `lib/aibridge_admin.lib.php` | admin tabs + update check (TTL 1h) |
| `admin/{config,defaults,provider,tester,calls,changelog}.php` | admin pages |
| `tests/` | deterministic dev tests (no deps): `lang_keys_test.php` = i18n key/placeholder consistency, works on any module |
| `docs/doc.md` | ANCHOR doc (decisions, state, session log) |
| `INTEGRATION.md` | public contract for consumer modules (AI-friendly) |

## Conventions that repeat

- Admin pages: standard section header `load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback, 'title_setup')`
  + `dol_get_fiche_head(aibridge_admin_prepare_head(), '<tab>')`; admin-only access check.
- Multi-row forms with one action per row use array buttons (`connect[CODE]`, `import[module:code]`):
  only the clicked button is submitted.
- Per-verb defaults live in consts `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}` = `'provider|model'`
  (per entity, NOT in the descriptor). Validation happens on read (`aibridge_get_default`):
  stale settings degrade to auto, never to errors.
- Model types: `conversation`, `embeddings`, `image-gen`, `other` (inert). Heuristics in
  `aibridge_caps_heuristic()`; manual override on the provider card (`caps_source=manual`).

## Verification in this environment

- `php -l <file>` on everything you touch (primary check; no PHPUnit here).
- `php tests/lang_keys_test.php` after touching any `langs/` file (i18n consistency; also
  runnable against other modules passing their path). Run the whole `tests/` dir before commit.
- CLI bootstrap WORKS on this VM: `require 'htdocs/master.inc.php'` connects the real DB.
  Use it for server-side smoke tests of lib logic (see docs/doc.md §7 session 3), but
  **never fire real provider API calls from tests** (they cost money). Resolution/validation
  helpers are testable without network.
- Browser/visual verification is done by Sergi (the instance is live). Finish with a concrete
  checklist of URLs + steps + expected behaviour.

## Git

Commit inside `htdocs/custom/aibridge/` (own repo). ONE commit per working session with
everything pending, even if it mixes topics (Sergi's explicit preference); conventional-ish
lowercase message, Spanish body explaining the why.

## Consumers (context, do not break)

Assistants (chat + image), TicketPlus (chat + batch embeddings RAG), AI Writer (chat), plus
future third parties via `INTEGRATION.md`. Zero-config consumers call with `''` provider and
depend on the defaults tab; pickers use `AIBridge::models()`. The key importer
(`aibridge_import_*`) migrates installs that saved keys in legacy modules — it NEVER writes to
the source module's constants.
