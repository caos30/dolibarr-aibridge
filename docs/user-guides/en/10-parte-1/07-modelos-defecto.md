<a id="sec-1-07"></a>

## Default models: who answers each task

> **Scope**: Default models tab (admin/defaults.php); per-entity consts
> `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}`.

The **Default models** tab answers one simple question: when a module asks for "text",
"images" or "embeddings" without choosing a provider, who answers?

| AI task | Used for |
|---|---|
| **Text generation** | Summaries, translations, chatbots, classification… |
| **Image generation** | Illustrations and icons (via the connected image provider) |
| **Text embeddings** | Semantic search and RAG (TicketPlus, for example) |

Per task you choose **provider + model**, or leave it **(automatic)**: the first active
provider with a usable model of that kind answers (for images only image providers are
considered). If you change your mind later, you change it here — no module remains stuck
to yesterday's choice.

The **"In use right now"** row tells you what would answer TODAY without any API call:
"default set here" (your choice) or "first provider available" (the automatic at work).
And if a set model disappears from the provider, the automatic takes over gracefully:
there is never an error for a stale default.

A task with nothing available? The table itself warns you ("Nothing available for this
task yet") and links to the cards of the active providers so you can activate at least
one model of that kind ([managing models](#sec-1-06)).

> This is the heart of the zero-configuration experience: modules "that do not want to
> deal with providers" call without specifying and receive the default of each task. If
> you want to control cost or quality, this tab is your lever — what you set here, every
> module inherits. (The developer's view is in PART 2.)
