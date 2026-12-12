# Forum reply v2 (EN, respuesta al segundo mensaje de sonikf: coordinación + documentar quirks)

> Versión final reescrita 12-dic (feedback Sergi: párrafos cortos, títulos numerados en vez de
> narración, CERO guiones largos). Requiere PROVIDER-NOTES.md commitado y pushado (el post
> apunta a master).

## Cuerpo

Thanks, glad it sounds useful, and fair point on both counts.

On joining the conversation: agreed. AI-Bridge stays deliberately thin: it is a provider-connectivity facade (chat, embed, image, with a normalized tool-calling round-trip), not an assistant or an MCP layer. There is little functional surface to collide with the core assistant/MCP work, and we follow your issue and the PRs it references. You will see us in the conversation.

On the notes: deal. They are now documented and public: PROVIDER-NOTES.md at the root of the repository. What three years of production AI calls taught us, in one line per finding:

1. max_tokens is a trap for reasoning models
2. Prompt caching in the Anthropic dialect is opt-in
3. Providers reject optional parameters: retry degraded instead of failing
4. Some reasoning models answer with an empty final message
5. Tool-calling dialects differ, and some models leak their internal format
6. finish_reason / stop_reason need normalization
7. Error bodies are chaos: build one extractor
8. /models catalogs give no capability metadata
9. Multimodal image shapes multiply
10. Telemetry is your teacher

The stable contract for module authors remains INTEGRATION.md, and each fix above is documented with its real-world case in the ChangeLog. Corrections and additions welcome.
