<a id="sec-2-05"></a>

## What else is there (and where to read it)

Summary of the facade's advanced capabilities. The detail with copy-paste examples lives
in [INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge) — this guide does not
duplicate it, so they never drift apart.

- **Multimodal / vision** — images in messages are accepted in any known format (base64,
  data-URI, `image_url`) and the connector translates them to the provider's dialect:
  your module never knows the protocol behind. (§4.1)
- **Tool-calling** — complete normalized round-trip: the response brings `tool_calls`
  (`id`, `name`, `args` already decoded), your module runs its tools and feeds the
  extended history back. Declare functions in OpenAI's universal format and they work
  against any provider — the Anthropic connector translates them to its dialect. (§4.1)
- **Batch embeddings + similarity math** — `embed()` accepts an array of texts and
  returns the vectors in order; `emb_similarity()` and `emb_most_similar()` are the two
  primitives every RAG needs (cosine by default, top-N), computed locally: no network, no
  database. Chunking and persistence remain yours. (§4.2–4.3)
- **Image generation** — `image()` with the fal.ai plugin: returns URL, dimensions and
  seed; download the file if you want to keep it. (§4.4)
- **Model pickers** — `models('conversation')` (also `'embeddings'`, `'image-gen'`)
  returns provider, label, model, capability flags (vision, reasoning, web search) and
  best-effort prices, to build your own selection UI. (§5)
