<a id="sec-1-04"></a>

## Proveedores propios y auto-alojados (Ollama, LM Studio, vLLM, OpenRouter…)

> **Ámbito**: pestaña Proveedores → formulario Proveedor personalizado (admin/config.php).

¿Quieres que los datos de tu negocio **nunca salgan de tu servidor**? ¿O usas un proveedor
que no está en el catálogo? La sección **Proveedor personalizado** de la pestaña
**Proveedores** conecta cualquier endpoint compatible con los dos protocolos estándar de
la industria:

- **OpenAI-compatible** (el más común): Ollama (`http://localhost:11434/v1`), LM Studio,
  vLLM, OpenRouter y casi cualquier servicio auto-alojado moderno.
- **Anthropic-compatible**: servidores que replican la API de mensajes de Anthropic.

Solo se piden tres cosas: una **etiqueta** para identificarlo, el **protocolo** y la **URL
base** (debe empezar por `http://` o `https://`). La clave API va aparte, en el mismo
formulario; si tu servidor local no exige clave, pon un valor cualquiera.

[CAPTURA: img/proveedor-custom_es.png — formulario Proveedor personalizado]

Ventajas de un servidor local:

- **Privacidad absoluta**: los prompts y los datos de tus clientes no salen de tu empresa.
- **Coste cero por llamada**: sin facturas de tokens.
- **Los mismos verbos para tus módulos**: para Assistants, TicketPlus o AI Writer da igual
  que detrás haya GPT, Mistral o tu Ollama de la oficina — el panel decide quién responde.

> Nota técnica: el catálogo está abierto — un "proveedor" para AI-Bridge son datos (protocolo
> + URL + clave), no código. Por eso un endpoint nuevo casi nunca requiere actualizar el
> módulo: solo dos protocolos sirven a todos los proveedores del mundo.
