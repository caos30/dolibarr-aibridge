# PART 2 — Use it from your own module (for developers)

If you develop (or adapt) a Dolibarr module with AI features, AI-Bridge gives you chat,
embeddings, images and reasoning with ANY provider the administrator connected —OpenAI,
Anthropic, Mistral, DeepSeek, Perplexity, fal.ai or a local server— without writing a
single HTTP client, without touching API keys and without being married to any provider.

It is a few lines of code and one decision: what your module does when AI is not
available. This part is the entry door; the complete technical contract lives in
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) at the root of the module
repository (written for humans and AI agents).
