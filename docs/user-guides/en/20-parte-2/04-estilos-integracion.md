<a id="sec-2-04"></a>

## The 3 integration styles (pick ONE)

| Style | Your module says | When to use it |
|---|---|---|
| **Zero-config** (recommended default) | "Translate/summarize/generate with whatever the administrator configured" | Most cases: no settings UI, no provider knowledge |
| Model picker | "Let the administrator choose provider+model FOR THIS feature of mine" | Features with per-feature choice (chatbots, writers): `models()` gives you the list with capabilities and prices |
| Explicit provider | "Call exactly this provider" | Rare: logic tied to one vendor's capability |

The three coexist nicely: a module can be zero-config for summaries and offer a picker in
its chatbot. Examples of each style are in INTEGRATION.md (§3, §5).
