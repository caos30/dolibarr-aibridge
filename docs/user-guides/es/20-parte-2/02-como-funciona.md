<a id="sec-2-02"></a>

## Cómo funciona en 2 minutos

Tu módulo solo conoce **la fachada**: la clase `AIBridge` (archivo
`class/AIBridge.class.php`), que es la ÚNICA API pública del módulo y la única con garantía
de estabilidad (semver). Todo lo demás del módulo es interno y puede cambiar sin aviso.

Tres ideas y ya estás dentro:

1. **Pides tareas, no proveedores.** Los verbos son `chat()` (texto: resumir, traducir,
   clasificar, responder con contexto RAG…), `embed()` (vectores para similitud/RAG) e
   `image()` (generación de imágenes con fal.ai). El proveedor es un detalle del
   administrador.
2. **El administrador decide quién responde.** En la pestaña *Modelos por defecto* (PARTE 1,
   [sec-1-07](#sec-1-07)) fija un modelo por cada tarea; tu módulo llama sin especificar
   proveedor y todo funciona. La utilidad `defaultModel('chat')` te dice ANTES de llamar
   qué respondería (o si no hay IA disponible, para ocultar tus funciones con elegancia).
3. **Nunca hay excepciones.** Toda llamada devuelve un array; en caso de fallo
   `ok=false` y `error` legible. Tu módulo decide su degradación (ocultar la función IA,
   mostrar aviso, seguir sin IA…).

Detalles que importan: todo es **por empresa** (entity) — cada una tiene sus claves y sus
defectos; cada llamada queda **telemetrizada** con tu etiqueta de módulo (parámetro
`consumer` — envíalo SIEMPRE); y las llamadas son **síncronas** (sin streaming).
