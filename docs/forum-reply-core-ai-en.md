# Forum reply — EN (respuesta al comentario sobre el core AI/MCP, issue #38356)

> Borrador para que Sergi pegue (12-dic-2026). El comentarista es presumiblemente @sonikf
> (autor del issue y del módulo IA/MCP de core); si lo es, añade @ delante de su nombre al
> iniciar. Único enlace: GitHub (ya está en el hilo — no re-enlazar salvo que citas INTEGRATION.md).
> Tonos clave: cero defensividad, reconocimiento real de su trabajo, tu decisión como
> respuesta a restricciones (compat 15–24 + 3 años de código en producción), puerta abierta.

## Cuerpo

Thanks for the pointer!

Yes — we saw the issue back in August and have followed the core AI/MCP work since. Getting an assistant and an MCP server merged into core is a serious piece of work, and your "privacy orientated contributions" rule is exactly the right call. Kudos to you and the contributors.

AI-Bridge did not come out of ignoring that effort — it came out of different constraints:

- **We needed something running in production today, on the majors our customers actually use.** Our modules serve Dolistore customers on Dolibarr 15 through 24, so whatever we standardized on had to cover that whole range (PHP 7.4+ included). The core assistant/MCP layer being experimental on 24 and targeting 25 makes it a great destination — but not a base we could safely put three commercial modules on yet.
- **We did not start from zero.** TicketPlus and Assistants had been carrying their own AI code (chat, embeddings/RAG, image generation) for about three years of production use. AI-Bridge is that battle-tested code consolidated into one shared facade — an extraction, not a rewrite. That also kept the risk to our existing users near zero.
- **The scope is different, so the two can coexist.** The core project brings an MCP server and an assistant *inside* Dolibarr; AI-Bridge is a connectivity layer for module *authors*: providers, keys and models configured once per entity, and a stable facade (`chat()`, `embed()`, `image()`, normalized tool-calling round-trip) that any third-party module can call — including fully local endpoints (Ollama, LM Studio, vLLM), which fits your privacy-first requirement nicely.

That said, I would genuinely love to trade notes. We have accumulated a fair amount of unglamorous knowledge about provider quirks (reasoning models eating the `max_tokens` budget, Anthropic prompt caching, degraded retries when a provider rejects optional parameters...), and some of it might be useful for the core roadmap. And if a sensible bridge between the core assistant and provider-agnostic layers like AI-Bridge ever makes sense, I am happy to explore it.

Congrats again on getting it into core — that was the hard part.
