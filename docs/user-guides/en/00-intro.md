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

<!-- TOC -->
