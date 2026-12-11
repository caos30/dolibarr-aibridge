# Forum announcement — EN (official Dolibarr forum, "Third-party modules" board)

> Borrador para que Sergi pegue (10-dic-2026). Único enlace del hilo: GitHub.
> Los 3 módulos consumidores se citan POR NOMBRE, sin enlaces comerciales (decisión anti-moderadores).
> TÍTULO FIJO (convención de Sergi para anuncios, siempre igual): **My new module/tool: AI Bridge**

## Asunto

**My new module/tool: AI Bridge**

## Cuerpo

Hi everyone,

Over the past few months I have been extracting the AI plumbing out of my own modules into one shared building block, and I finally packaged it as a free, standalone module: **AI-Bridge** (GPL-3).

The idea is simple: **the API keys, providers and models are configured ONCE in one admin panel, and every AI-powered module asks for tasks** ("chat", "embed", "image") instead of talking to providers itself.

**Admin side**

- Providers are data, not code: presets for OpenAI, Anthropic, Perplexity, DeepSeek, Mistral and fal.ai, plus a "Custom provider" entry for any OpenAI-compatible or Anthropic-compatible endpoint (Ollama, LM Studio, vLLM, OpenRouter... — you can even run AI fully offline)
- API keys encrypted per entity (Dolibarr's `_KEY` convention), live key validation when connecting, model list auto-detected from the provider
- A default model per task (text / images / embeddings), so modules simply ask "chat" without knowing who answers
- Every AI call is logged (module, user, tokens, latency, finish reason) with automatic retention
- Works on Dolibarr 15–24, PHP 7.4+ (synchronous calls — no streaming yet)

**For module developers** (this is where it gets interesting)

- One facade, three verbs: `AIBridge::chat()`, `embed()`, `image()` — normalized responses, no exceptions ever, semver on the facade
- **Tool calling with a normalized round-trip**: declare your tools in the universal OpenAI shape and they work against ANY provider (the Anthropic connector translates them). This is what powers the agentic flows (tools that read Dolibarr data) in my Assistants module
- Multimodal (images in messages) translated to the provider dialect for you
- Batch embeddings + local vector math (`emb_similarity()` / `emb_most_similar()`), so every RAG module does not re-implement cosine
- Model pickers with capability flags (vision / reasoning / web search) and per-task defaults
- A documented contract (INTEGRATION.md, written for humans AND AI agents) + an API tester inside the admin

**Who uses it today**: my own modules — Assistants, TicketPlus (its public helpdesk chatbots and RAG) and AI Writer. It is free, and I would love to see other module authors use it — or simply tell me what is missing in the facade.

Code, download and docs: https://github.com/caos30/dolibarr-aibridge (the Releases tab has the installable ZIP; INTEGRATION.md is the developer contract)

Feedback, issues and PRs are welcome on GitHub. And if you are adding an AI feature to your module, I will gladly help you wire it through AI-Bridge.
