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
