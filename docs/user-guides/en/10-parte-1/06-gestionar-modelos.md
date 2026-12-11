<a id="sec-1-06"></a>

## Managing each provider's models

> **Scope**: provider card (Providers tab → provider name; admin/provider.php).

A provider's card is its control center: model list, capabilities, logo and maintenance
operations. The table can be long (a provider may offer hundreds of models) and is built
to be organized in a few gestures.

[CAPTURA: img/proveedor-ficha_en.png — provider card: models and capabilities]

### Usable and Visible

Each model has two switches:

- **Usable**: marks the models that may answer — what modules see and what the
  "(automatic)" fallback of [Default models](#sec-1-07) consults. The master checkbox in
  the header toggles the whole column at once.
- **Visible**: only controls which models are shown on THIS card (handy to hide from
  sight what you know you will not use, without touching anything else).

When you connect a provider, the models for tasks AI-Bridge can serve (text, embeddings,
images) arrive active, and families that match no task (voice, "other"…) arrive hidden:
the **"Show N hidden models"** link brings them back into view in case one interests you.

### Bulk activate or hide

The **"Activate or hide all models of a type"** block applies one action (*Activate all* /
*Hide all*) to every model of a chosen type at once. Built for two moments: undoing a
massive activation you regret, and tidying up large installations without ticking boxes
one by one. Deactivating what you do not use keeps the modules' selectors clean and
avoids surprises.

### Per-model capabilities

The editable flags per model — **Vision** (accepts images), **Reasoning**, **Web search**
and **Max output** — are deduced automatically from the model name and can be corrected
by hand. Whoever offers model choice in their settings uses these flags to filter (for
example, a chatbot with images will only propose vision-capable models).

### Card maintenance

- **Re-synchronize models**: fetches the provider's current list. Keeps your decisions
  (usable/visible/capabilities) for models that still exist and removes the ones the
  provider no longer offers.
- **Provider logo**: upload, replace or remove (PNG or script-free SVG, max 100 KB;
  stored in the database, not as a file).
- **Change the API key**: if you rotate the key at the provider, change it here — it gets
  revalidated live and the models re-synced.
- **Delete** the provider: only from the card and with confirmation (deletes provider,
  models and stored key). There is deliberately no delete button in the listings:
  deletion is a rare, deliberate operation that deserves a stop at the card.
