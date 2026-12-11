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
