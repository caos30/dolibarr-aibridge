<a id="sec-1-03"></a>

## Connect your first provider

> **Scope**: Providers tab (admin/config.php).

Everything starts in the **Providers** tab. Below the list of connected providers (empty
the first time) is the **Available providers** catalog: OpenAI, Anthropic, Perplexity,
DeepSeek, Mistral and fal.ai, one row each with its logo.

[CAPTURA: img/proveedores_en.png — Providers tab with a connected provider]

To connect one:

1. Click the **Get key** icon: it opens the provider's website to create your API key
   (it opens in another tab).
2. Paste the key into the **API key** field of its row and click **Connect**.
3. At that moment AI-Bridge **validates the key live** against the provider and fetches
   its real list of models. If the key is wrong, you see the provider's error and nothing
   is saved.

If the connection works, you see *"Connected to &lt;provider&gt;: N models imported, M
ready to use"* followed by a prominent notice: **"Check the models and deactivate the
ones you are not going to use"**, with a direct link to the model table. It is normal for
a provider to return hundreds of models: the ones for tasks AI-Bridge can serve (text
generation, embeddings, image generation) arrive **active**, and the rest stay hidden
until you decide otherwise (see [managing models](#sec-1-06)).

If the key was saved but the model list could not be fetched (a network hiccup, for
example), no worries: open the provider card and click **Re-synchronize models**.

> Running several companies (entities) in your Dolibarr? Each company connects its own
> keys and has its own models and preferences: switch company and configure theirs.
