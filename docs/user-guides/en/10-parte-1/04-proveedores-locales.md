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
