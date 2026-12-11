<a id="sec-1-03"></a>

## Conectar tu primer proveedor

> **Ámbito**: pestaña Proveedores (admin/config.php).

Todo empieza en la pestaña **Proveedores**. Bajo la lista de proveedores conectados (que
estará vacía la primera vez) está el catálogo **Proveedores disponibles**: OpenAI,
Anthropic, Perplexity, DeepSeek, Mistral y fal.ai, cada uno en una fila con su logotipo.

[CAPTURA: img/proveedores_es.png — pestaña Proveedores con un proveedor conectado]

Para conectar uno:

1. Pulsa el icono **Obtener clave**: abre la web del proveedor para crear tu clave API
   (se abre en otra pestaña).
2. Pega la clave en el campo **Clave API** de su fila y pulsa **Conectar**.
3. En ese momento AI-Bridge **valida la clave en vivo** contra el proveedor y recupera su
   lista real de modelos. Si la clave es incorrecta, verás el error del proveedor y no se
   guardará nada.

Si la conexión funciona, verás el mensaje *"Conectado con &lt;proveedor&gt;: N modelos
importados, M listos para usar"* seguido de un aviso destacado: **"Revisa los modelos y
desactiva los que no vayas a usar"**, con un enlace directo a la tabla de modelos. Es
normal que un proveedor devuelva cientos de modelos: los de tareas que AI-Bridge sabe
servir (generación de texto, embeddings, generación de imágenes) llegan **activos**, y el
resto quedan ocultos hasta que decidas lo contrario (ver [gestionar modelos](#sec-1-06)).

Si la clave se guardó pero la lista de modelos no se pudo recuperar (corte de red, por
ejemplo), no pasa nada: entra en la ficha del proveedor y pulsa **Resincronizar modelos**.

> ¿Usas varias empresas (entities) en tu Dolibarr? Cada empresa conecta sus propias claves
> y tiene sus propios modelos y preferencias: cambia de empresa y configura la suya.
