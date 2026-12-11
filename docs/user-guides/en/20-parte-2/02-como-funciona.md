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
