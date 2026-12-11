<a id="sec-2-05"></a>

## Qué más hay (y dónde leerlo)

Resumen de las capacidades avanzadas de la fachada. El detalle con ejemplos listos para
copiar vive en [INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge) — esta guía
no lo duplica, para que nunca se desincronicen.

- **Multimodal / visión** — las imágenes en los mensajes se aceptan en cualquier formato
  conocido (base64, data-URI, `image_url`) y el conector las traduce al dialecto del
  proveedor: tu módulo no sabe qué protocolo hay detrás. (§4.1)
- **Tool-calling** — round-trip completo y normalizado: la respuesta trae `tool_calls`
  (`id`, `name`, `args` ya decodificados), tu módulo ejecuta sus herramientas y devuelve
  el historial extendido. Declaras las funciones en el formato universal de OpenAI y
  funcionan contra cualquier proveedor — el conector Anthropic las traduce a su dialecto.
  (§4.1)
- **Embeddings en lote + matemática de similitud** — `embed()` acepta un array de textos
  y devuelve los vectores en orden; `emb_similarity()` y `emb_most_similar()` son las dos
  primitivas que todo RAG necesita (coseno por defecto, top-N), calculadas localmente:
  sin red ni base de datos. El chunking y la persistencia siguen siendo tuyos. (§4.2–4.3)
- **Generación de imágenes** — `image()` con el plugin de fal.ai: devuelve URL, dimensiones
  y seed; descarga el fichero si quieres conservarlo. (§4.4)
- **Pickers de modelos** — `models('conversation')` (también `'embeddings'`,
  `'image-gen'`) devuelve proveedor, etiqueta, modelo, flags de capacidad (visión,
  razonamiento, búsqueda web) y precios best-effort, para construir tu propia UI de
  elección. (§5)
