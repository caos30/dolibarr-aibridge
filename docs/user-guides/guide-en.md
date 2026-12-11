# User guide for the AI-Bridge module

> What if ALL the AI of your Dolibarr were governed from a single panel? Connect OpenAI,
> Anthropic, Mistral, fal.ai or your own local server once —encrypted keys, per company—
> and let Assistants, TicketPlus or AI Writer inherit the configuration instantly. This
> guide takes you from zero to your AI connected, tested and under control in an
> afternoon.
>
> AI-Bridge is Dolibarr's shared AI connectivity layer: connect your AI providers —OpenAI,
> Anthropic, Mistral, DeepSeek, Perplexity, fal.ai or your own server (Ollama, LM Studio,
> vLLM, OpenRouter)— in one single place, with encrypted keys and per company, so that
> every AI module (Assistants, TicketPlus, AI Writer and those to come) shares the same
> configuration. The module is free (GPL-3).

> **[📥 Download the latest version (ZIP)](https://github.com/caos30/dolibarr-aibridge/releases/latest)**
>
> The official download and release-history page is
> [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases). Upload the ZIP
> as is, **without renaming it**: Dolibarr only accepts installers named
> `module_aibridge-X.Y.Z.zip`.

[CAPTURA: img/proveedores_en.png — Providers tab with a connected provider]

**Requirements**: Dolibarr 15–24, PHP 7.4+ and the PHP cURL extension.

**Where do I start?** The guide has two parts, one per audience:

- If you are the **administrator** who installs the module so other modules can use AI:
  go to **PART 1 — Install and configure (for administrators)**.
- If you are a **module developer** who wants to give AI features to your module without
  fighting providers or API keys: go to **PART 2 — Use it from your own module (for
  developers)**.

[CAPTURA: img/defaults_en.png — Default models tab: who answers each task]


### Install and configure (for administrators)

- [Why AI-Bridge (and what it gives you)](#sec-1-01)
- [Install the module](#sec-1-02)
- [Connect your first provider](#sec-1-03)
- [Self-hosted and custom providers (Ollama, LM Studio, vLLM, OpenRouter…)](#sec-1-04)
- [Already have API keys in other modules? They arrive by themselves](#sec-1-05)
- [Managing each provider's models](#sec-1-06)
- [Default models: who answers each task](#sec-1-07)
- [Test the connection: the Tester](#sec-1-08)
- [Monitor usage: API calls](#sec-1-09)
- [Staying up to date](#sec-1-10)
- [FAQ and common issues](#sec-1-11)

### Use it from your own module (for developers)

- [Why integrate instead of building it yourself](#sec-2-01)
- [How it works in 2 minutes](#sec-2-02)
- [Quick start: chat in 10 lines](#sec-2-03)
- [The 3 integration styles (pick ONE)](#sec-2-04)
- [What else is there (and where to read it)](#sec-2-05)
- [Declaring the dependency in your descriptor](#sec-2-06)
- [The complete contract (single source)](#sec-2-07)

# PART 1 — Install and configure (for administrators)

This part takes you from zero to a working installation: install the module, connect your
first AI provider, decide which models answer each task, and learn how to monitor usage
and stay up to date. When you are done, every AI module in your Dolibarr (Assistants,
TicketPlus, AI Writer…) will be served by AI-Bridge without touching anything else.

<a id="sec-1-01"></a>

## Why AI-Bridge (and what it gives you)

If you use AI modules in Dolibarr, you have probably hit the same wall: every module asks
for its own API key, each one talks to its favorite provider, and switching provider or
model means reviewing loose configurations all over your installation. AI-Bridge
centralizes all of that in a single place.

| Benefit | What it means in practice |
|---|---|
| One single place for all your AI | You connect each provider once; Assistants, TicketPlus, AI Writer and any compatible module share that same connection. No more scattered keys. |
| Zero vendor lock-in | Price hike? A better model appeared? A provider failing? You switch provider or model from the panel and every module inherits it instantly. |
| Full privacy option | You can connect a local AI server (Ollama, LM Studio, vLLM…): your business data never leaves your server and the API cost is zero. |
| Cost under control | Every call is logged (module, user, tokens, duration) and reasoning models' answers are never lost halfway by budget cuts. |
| Complete audit | You know who used the AI, from which module, how many tokens it cost and whether any answer got truncated. |
| Secure keys, per company | API keys are stored encrypted, never shown in full, never written to logs, and each company (multi-entity) of your Dolibarr has its own configuration. |
| Reliability | Answers always in the same format, automatic retries against provider quirks and error messages a human can read (including fal.ai's "top up credits" hint). |
| Free | The module is GPL-3 and costs nothing: you only pay —if you want— your AI provider. |

The module UI is available in 7 languages (Spanish, English, Catalan, German, French,
Italian and Portuguese).

> **What do I need?** A Dolibarr 15–24 with PHP 7.4+ and cURL, and an API key from at
> least one provider (or a local AI server, which needs no paid key). Nothing else:
> consumer modules are not configured with AI — they read all their configuration from
> here.

<a id="sec-1-02"></a>

## Install the module

> **Scope**: module list + external installer (before the module's tabs exist).

1. Download the ZIP of the latest version from the official
   [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases/latest) page.
2. In Dolibarr go to **Home → Setup → Modules/applications** and upload the ZIP from the
   *Deploy an external module* tab. Upload the file as is: Dolibarr only accepts ZIPs
   whose name matches `module_aibridge-X.Y.Z.zip` — if you rename it (for example to
   `aibridge-latest.zip`) it will be rejected.
3. Back in the module list, search for **AI-Bridge** and enable it.
4. Click its **Configure** button: AI-Bridge's tabs open up (*Providers*, *Tester*,
   *API calls*, *Changelog* and *Default models*). Everything is managed from here.

Next step: [connect your first provider](#sec-1-03).

<a id="sec-1-03"></a>

## Connect your first provider

> **Scope**: Providers tab (admin/config.php).

Everything starts in the **Providers** tab. Below the list of connected providers (empty
the first time) is the **Available providers** catalog: OpenAI, Anthropic, Perplexity,
DeepSeek, Mistral and fal.ai, one row each with its logo.

[CAPTURA: img/proveedores_en.png — Providers tab with a connected provider]

To connect one:

1. Click the **Get key** icon: it opens the provider's website to create your API key
   (it opens in another tab).
2. Paste the key into the **API key** field of its row and click **Connect**.
3. At that moment AI-Bridge **validates the key live** against the provider and fetches
   its real list of models. If the key is wrong, you see the provider's error and nothing
   is saved.

If the connection works, you see *"Connected to &lt;provider&gt;: N models imported, M
ready to use"* followed by a prominent notice: **"Check the models and deactivate the
ones you are not going to use"**, with a direct link to the model table. It is normal for
a provider to return hundreds of models: the ones for tasks AI-Bridge can serve (text
generation, embeddings, image generation) arrive **active**, and the rest stay hidden
until you decide otherwise (see [managing models](#sec-1-06)).

If the key was saved but the model list could not be fetched (a network hiccup, for
example), no worries: open the provider card and click **Re-synchronize models**.

> Running several companies (entities) in your Dolibarr? Each company connects its own
> keys and has its own models and preferences: switch company and configure theirs.

<a id="sec-1-04"></a>

## Self-hosted and custom providers (Ollama, LM Studio, vLLM, OpenRouter…)

> **Scope**: Providers tab → Custom provider form (admin/config.php).

Want your business data to **never leave your server**? Or do you use a provider that is
not in the catalog? The **Custom provider** section in the **Providers** tab connects any
endpoint compatible with the two industry-standard protocols:

- **OpenAI-compatible** (the most common): Ollama (`http://localhost:11434/v1`), LM
  Studio, vLLM, OpenRouter and almost any modern self-hosted service.
- **Anthropic-compatible**: servers replicating Anthropic's messages API.

Only three things are asked: a **label** to identify it, the **protocol** and the **base
URL** (it must start with `http://` or `https://`). The API key goes apart, in the same
form; if your local server does not require a key, type any value.

[CAPTURA: img/proveedor-custom_en.png — Custom provider form]

Advantages of a local server:

- **Absolute privacy**: prompts and your customers' data never leave your company.
- **Zero cost per call**: no token bills.
- **The same verbs for your modules**: for Assistants, TicketPlus or AI Writer it makes
  no difference whether GPT, Mistral or your office's Ollama is behind — the panel
  decides who answers.

> Technical note: the catalog is open — a "provider" for AI-Bridge is data (protocol +
> URL + key), not code. That is why a new endpoint almost never requires updating the
> module: two protocols serve every provider in the world.

<a id="sec-1-05"></a>

## Already have API keys in other modules? They arrive by themselves

> **Scope**: Providers tab → Import API keys from other modules box (admin/config.php).

If your installation already uses AI modules —Assistants, AI Writer or TicketPlus— and
they stored their own API keys, you do not need to reconfigure anything: **each module
migrates its keys to AI-Bridge on its own**, once per company and non-destructively, as
soon as it detects AI-Bridge installed (when the module is enabled or upgraded with
AI-Bridge present).

In a hurry to get them connected (for instance, if you installed AI-Bridge later)? When
any of those modules has a provider key stored whose provider is not connected here yet,
AI-Bridge shows the **"Import API keys from other modules"** box at the bottom of the
**Providers** tab: one row per key —with the key masked— and the *Import key* button that
connects it **in one click**, same result and same guarantee: the source constants of
those modules are **never modified**, only read.

[CAPTURA: img/import-keys_en.png — the "Import API keys from other modules" box]

Not seeing it on your installation? That is not a bug: the box **only shows up while
there are keys pending import**. As soon as you import them —or connect those providers
the regular way— it empties out and disappears: that is why many installations never see
it at all.

<a id="sec-1-06"></a>

## Managing each provider's models

> **Scope**: provider card (Providers tab → provider name; admin/provider.php).

A provider's card is its control center: model list, capabilities, logo and maintenance
operations. The table can be long (a provider may offer hundreds of models) and is built
to be organized in a few gestures.

[CAPTURA: img/proveedor-ficha_en.png — provider card: models and capabilities]

### Usable and Visible

Each model has two switches:

- **Usable**: marks the models that may answer — what modules see and what the
  "(automatic)" fallback of [Default models](#sec-1-07) consults. The master checkbox in
  the header toggles the whole column at once.
- **Visible**: only controls which models are shown on THIS card (handy to hide from
  sight what you know you will not use, without touching anything else).

When you connect a provider, the models for tasks AI-Bridge can serve (text, embeddings,
images) arrive active, and families that match no task (voice, "other"…) arrive hidden:
the **"Show N hidden models"** link brings them back into view in case one interests you.

### Bulk activate or hide

The **"Activate or hide all models of a type"** block applies one action (*Activate all* /
*Hide all*) to every model of a chosen type at once. Built for two moments: undoing a
massive activation you regret, and tidying up large installations without ticking boxes
one by one. Deactivating what you do not use keeps the modules' selectors clean and
avoids surprises.

### Per-model capabilities

The editable flags per model — **Vision** (accepts images), **Reasoning**, **Web search**
and **Max output** — are deduced automatically from the model name and can be corrected
by hand. Whoever offers model choice in their settings uses these flags to filter (for
example, a chatbot with images will only propose vision-capable models).

### Card maintenance

- **Re-synchronize models**: fetches the provider's current list. Keeps your decisions
  (usable/visible/capabilities) for models that still exist and removes the ones the
  provider no longer offers.
- **Provider logo**: upload, replace or remove (PNG or script-free SVG, max 100 KB;
  stored in the database, not as a file).
- **Change the API key**: if you rotate the key at the provider, change it here — it gets
  revalidated live and the models re-synced.
- **Delete** the provider: only from the card and with confirmation (deletes provider,
  models and stored key). There is deliberately no delete button in the listings:
  deletion is a rare, deliberate operation that deserves a stop at the card.

<a id="sec-1-07"></a>

## Default models: who answers each task

> **Scope**: Default models tab (admin/defaults.php); per-entity consts
> `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}`.

The **Default models** tab answers one simple question: when a module asks for "text",
"images" or "embeddings" without choosing a provider, who answers?

| AI task | Used for |
|---|---|
| **Text generation** | Summaries, translations, chatbots, classification… |
| **Image generation** | Illustrations and icons (via the connected image provider) |
| **Text embeddings** | Semantic search and RAG (TicketPlus, for example) |

Per task you choose **provider + model**, or leave it **(automatic)**: the first active
provider with a usable model of that kind answers (for images only image providers are
considered). If you change your mind later, you change it here — no module remains stuck
to yesterday's choice.

The **"In use right now"** row tells you what would answer TODAY without any API call:
"default set here" (your choice) or "first provider available" (the automatic at work).
And if a set model disappears from the provider, the automatic takes over gracefully:
there is never an error for a stale default.

A task with nothing available? The table itself warns you ("Nothing available for this
task yet") and links to the cards of the active providers so you can activate at least
one model of that kind ([managing models](#sec-1-06)).

> This is the heart of the zero-configuration experience: modules "that do not want to
> deal with providers" call without specifying and receive the default of each task. If
> you want to control cost or quality, this tab is your lever — what you set here, every
> module inherits. (The developer's view is in PART 2.)

<a id="sec-1-08"></a>

## Test the connection: the Tester

> **Scope**: Tester tab (admin/tester.php).

The Tester is your test bench: it sends a real prompt and shows the answer, going through
EXACTLY the same path your modules will use (the AI-Bridge facade). If the Tester answers
well, the AI features of Assistants, TicketPlus or AI Writer will too.

[CAPTURA: img/tester_en.png — Tester tab with a test run]

- **Provider and Model**: two dependent selects (picking a provider filters the model
  list on the fly, no page reload) with usable models only. On entry it comes preloaded
  with the default model of Text generation ([Default models](#sec-1-07)).
- **System message** (optional) and **Prompt** (required): the question.
- **Max tokens** and **Temperature** (optional): remember max tokens is a size guideline,
  not a hard cut ([why](#sec-1-11)).
- **Send** shows the **Result** and the token usage of the call.

Tests are logged in [API calls](#sec-1-09) under the "**aibridge-tester**" consumer:
that way you tell your experiments apart from the real usage of the modules.

Use it after connecting a new provider, after changing the default model, or whenever a
module tells you "AI not available": it splits whether the problem is in AI-Bridge (it
fails here too) or in the consumer module (it works here).

<a id="sec-1-09"></a>

## Monitor usage: API calls

> **Scope**: API calls tab (admin/calls.php); `llx_aibridge_calls` table per entity.

Every call any module makes to an AI provider is logged here: your meter and your audit
in a single table.

[CAPTURA: img/calls_en.png — API calls tab with records]

- **Who and from where**: date, **user** and **consumer module** of each call.
- **What and how much**: provider, model, input/output **tokens**, and duration in ms
  (calls over 30 seconds are highlighted in yellow).
- **How it ended**: the **Finish reason** column — ended normally (`stop`), the answer
  got **truncated** by the output budget (`length` / `max_tokens`, highlighted to spot it
  at a glance) or the model asked to run a tool (`tool_calls`).

Columns are sortable: in two clicks you know which user or module is consuming the most
tokens, and whether answers are arriving truncated.

### Purge older records

The log grows with usage and you govern it with a single operation: **"Purge older
records"** lets you pick the period to keep (last week … last 12 months), asks for
confirmation, deletes what is older and **sets it as the automatic retention** ("Current
automatic retention: N days"). From then on the cleanup keeps itself going without cron
jobs: from time to time, as a call gets logged, the expired records get purged.

<a id="sec-1-10"></a>

## Staying up to date

> **Scope**: Changelog tab (admin/changelog.php) + update alert (config.php and the
> module list).

AI-Bridge warns you on its own when there is a new version, with two signals:

- **Badge on the module list** and **alert in the configuration**: "There are updates
  available for this module".
- The **Changelog** tab ALWAYS asks the release server: there you see the latest
  published version's news with **your installed version marked in red**, and the link to
  the official [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases)
  page.

Updating is the same gesture as installing ([Install the module](#sec-1-02)): download
the new ZIP from Releases and upload it. The configuration (providers, keys, models,
default models) and the call history are preserved.

> Tip: glance at the changelog before updating — each release tells in plain language
> what it improves or fixes.

<a id="sec-1-11"></a>

## FAQ and common issues

> **Scope**: cross-cutting — each answer links to the section that explains it in depth.

**Are my API keys safe?**

Yes. They are stored **encrypted** in the database (Dolibarr's own convention for
constants ending in `_KEY`), never shown in full (at most, a snack like `sk-...abcd`),
never written to logs, and each company has its own ([benefits](#sec-1-01)).

**I cannot upload the ZIP when installing**

Dolibarr only accepts installers named `module_aibridge-X.Y.Z.zip`: do not rename the
file downloaded from [Releases](https://github.com/caos30/dolibarr-aibridge/releases).
([Install the module](#sec-1-02))

**"No active provider with usable models for this task yet"**

The provider is connected, but it has no ACTIVE model of that kind: open its card and
activate at least one ([managing models](#sec-1-06)) — the per-type bulk activation
solves it in one click.

**fal.ai says "User is locked. Reason: TOP_UP"**

The fal.ai account ran out of credits and blocks image generation. Top up in its billing
panel — AI-Bridge's own error message already gives you the link. There is nothing to fix
in Dolibarr.

**Why is the output token limit ("Max tokens") approximate?**

Because reasoning models spend part of the budget "thinking" invisibly: a hard cut would
leave answers half-done (or outright empty). AI-Bridge turns your number into a size
guideline the model understands and **never prunes** the answer. If you need short texts,
ask for them in the message itself.

**Is there streaming (seeing the answer word by word)?**

No. Calls are synchronous: they wait and return the complete answer. For Dolibarr
modules' use cases (summaries, chatbots, embeddings) that is the right mode.

**Can I use AI without internet, or without giving data to third parties?**

Yes: connect a local server like Ollama or LM Studio ([self-hosted providers](#sec-1-04)).
Your data never leaves your server and the cost per call is zero.

# PART 2 — Use it from your own module (for developers)

If you develop (or adapt) a Dolibarr module with AI features, AI-Bridge gives you chat,
embeddings, images and reasoning with ANY provider the administrator connected —OpenAI,
Anthropic, Mistral, DeepSeek, Perplexity, fal.ai or a local server— without writing a
single HTTP client, without touching API keys and without being married to any provider.

It is a few lines of code and one decision: what your module does when AI is not
available. This part is the entry door; the complete technical contract lives in
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) at the root of the module
repository (written for humans and AI agents).

<a id="sec-2-01"></a>

## Why integrate instead of building it yourself

The alternative to AI-Bridge is writing your own HTTP client against a provider: manage
your module's API key (constants, encryption, masking, form), implement a different
protocol per provider, parse responses and errors that do not look alike, maintain a
model catalog that gets stale in three months, and learn reasoning models' quirks the
hard way, bug after bug. All of that is already done here, shared by the whole ecosystem.

| DIY | With AI-Bridge |
|---|---|
| Manage API keys in your module (UI, encryption, masking) | Zero: the administrator connects them once, encrypted, per company |
| One client per protocol (`chat/completions` vs `/v1/messages`) | One verb: `chat()`, `embed()`, `image()` |
| Parse `choices[0]` vs `content[0]` + per-provider errors | One normalized response; **no exceptions ever** (always `ok=false` + a readable error) |
| Your own model catalog, stale and manual | Live autodetection via `GET /models` + pickers with capabilities and prices |
| Your own telemetry if you need it | Logged out of the box (tokens, latency, consumer module) |
| Robustness learned through incidents (retries, reasoning models, prompt caching) | Baked in and shared: fixed here, fixed for everyone |
| Coupled to one provider | The administrator switches provider without touching your module |

The module is free (GPL-3), compatible with Dolibarr 15–24 and PHP 7.4+, with no
dependencies beyond cURL, and `Assistants`, `TicketPlus` and `AI Writer` already use it
in production.

> **What do I need?** AI-Bridge installed with at least one provider connected (PART 1)
> and the dependency declared in your module ([how](#sec-2-06)).

<a id="sec-2-02"></a>

## How it works in 2 minutes

Your module only knows **the facade**: the `AIBridge` class (file
`class/AIBridge.class.php`), which is the module's ONLY public API and the only part with
a stability guarantee (semver). Everything else in the module is internal and may change
without notice.

Three ideas and you are in:

1. **You ask for tasks, not providers.** The verbs are `chat()` (text: summarize,
   translate, classify, answer with RAG context…), `embed()` (vectors for
   similarity/RAG) and `image()` (image generation with fal.ai). The provider is the
   administrator's business.
2. **The administrator decides who answers.** In the *Default models* tab (PART 1,
   [sec-1-07](#sec-1-07)) they set a model per task; your module calls without specifying
   a provider and everything works. The `defaultModel('chat')` utility tells you BEFORE
   calling what would answer (or whether AI is available at all, to hide your features
   gracefully).
3. **There are never exceptions.** Every call returns an array; on failure `ok=false` and
   a readable `error`. Your module decides its degradation (hide the AI feature, show a
   notice, keep working without AI…).

Details that matter: everything is **per company** (entity) — each one has its own keys
and defaults; every call is **telemetered** with your module tag (the `consumer`
parameter — send it ALWAYS); and calls are **synchronous** (no streaming).

<a id="sec-2-03"></a>

## Quick start: chat in 10 lines

The recommended style is **zero-config** (style 1 of [the three](#sec-2-04)): your module
knows nothing about providers and inherits whatever the administrator configured.

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

// Is AI available? {ok, provider, model, source} — to hide features if not
$def = AIBridge::defaultModel('chat');

$result = AIBridge::chat('', array(
    array('role' => 'user', 'content' => 'Summarize in one paragraph: '.$text),
), array('consumer' => 'mymodule'));          // audit tag: YOUR module

if (!empty($result['ok'])) {
    $summary = $result['text'];               // the answer
    // $result['usage']['in'/'out'], $result['finish_reason'], $result['model']…
} else {
    // AI not available or error: $result['error'] is readable
    // degrade gracefully (notice to the admin, hidden feature, AI-less flow…)
}
```

That is all: the default model of **Text generation** answers. The `''` as provider means
"the administrator's default"; `max_tokens`, `temperature`, `system`, images in messages
and more options go in `$options` (see INTEGRATION.md §4.1).

> Golden rule: `consumer` ALWAYS with your module's name — it is the tag the administrator
> sees for your calls in the telemetry ([API calls](#sec-1-09)).

<a id="sec-2-04"></a>

## The 3 integration styles (pick ONE)

| Style | Your module says | When to use it |
|---|---|---|
| **Zero-config** (recommended default) | "Translate/summarize/generate with whatever the administrator configured" | Most cases: no settings UI, no provider knowledge |
| Model picker | "Let the administrator choose provider+model FOR THIS feature of mine" | Features with per-feature choice (chatbots, writers): `models()` gives you the list with capabilities and prices |
| Explicit provider | "Call exactly this provider" | Rare: logic tied to one vendor's capability |

The three coexist nicely: a module can be zero-config for summaries and offer a picker in
its chatbot. Examples of each style are in INTEGRATION.md (§3, §5).

<a id="sec-2-05"></a>

## What else is there (and where to read it)

Summary of the facade's advanced capabilities. The detail with copy-paste examples lives
in [INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge) — this guide does not
duplicate it, so they never drift apart.

- **Multimodal / vision** — images in messages are accepted in any known format (base64,
  data-URI, `image_url`) and the connector translates them to the provider's dialect:
  your module never knows the protocol behind. (§4.1)
- **Tool-calling** — complete normalized round-trip: the response brings `tool_calls`
  (`id`, `name`, `args` already decoded), your module runs its tools and feeds the
  extended history back. Declare functions in OpenAI's universal format and they work
  against any provider — the Anthropic connector translates them to its dialect. (§4.1)
- **Batch embeddings + similarity math** — `embed()` accepts an array of texts and
  returns the vectors in order; `emb_similarity()` and `emb_most_similar()` are the two
  primitives every RAG needs (cosine by default, top-N), computed locally: no network, no
  database. Chunking and persistence remain yours. (§4.2–4.3)
- **Image generation** — `image()` with the fal.ai plugin: returns URL, dimensions and
  seed; download the file if you want to keep it. (§4.4)
- **Model pickers** — `models('conversation')` (also `'embeddings'`, `'image-gen'`)
  returns provider, label, model, capability flags (vision, reasoning, web search) and
  best-effort prices, to build your own selection UI. (§5)

<a id="sec-2-06"></a>

## Declaring the dependency in your descriptor

Two modes, and the rule to choose (ecosystem decision D1): a hard dependency ONLY if AI
is essential for EVERY activity of your module; anything else, soft-check.

**Hard dependency** — your module cannot be enabled without AI-Bridge (the Assistants or
AI Writer case: without AI nothing stands):

```php
$this->depends = array('modAibridge');	// in your modYourModule constructor
```

**Soft-check** (recommended default) — no `depends`: check at runtime and degrade with a
clear message, while the rest of the non-AI features stay alive (the TicketPlus case: its
public HelpDesk works with AI-Bridge off):

```php
$ai_available = false;
if (!empty($conf->aibridge->enabled)) {
	dol_include_once('/aibridge/class/AIBridge.class.php');
	if (class_exists('AIBridge')) $ai_available = AIBridge::defaultModel('chat')['ok'];
}
if (!$ai_available) {
	// hide/disable your AI features with a message to the administrator:
	// "requires AI-Bridge with a connected provider"
}
```

Using a new primitive (say `emb_similarity`) and your module may coexist with older
AI-Bridge versions (mixed Dolistore installs)? Guard with
`method_exists('AIBridge', 'emb_similarity')` plus your own fallback. (INTEGRATION.md §6)

<a id="sec-2-07"></a>

## The complete contract (single source)

The guide does NOT duplicate the technical contract: the single source is
[INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge), at the root of the module
repository (if you have it installed, also at `htdocs/custom/aibridge/INTEGRATION.md`).
It is written for humans **and AI agents** — if your development is assisted, hand the
file to your agent as is.

What INTEGRATION.md guarantees and this guide only points at:

- **Semver on the `AIBridge` facade only**: public methods never change shape without a
  major bump; everything else is internal.
- **Never exceptions**: every call returns an array; failure is `{ok:false, error}`.
- **Every call is telemetered** with your `consumer` tag: the administrator sees cost and
  latency per module.
- **Per-company configuration** (entity) and **synchronous** calls (no streaming).
- Works the same from `htdocs/module/` and `htdocs/custom/module/`.

