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
