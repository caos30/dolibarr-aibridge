<a id="sec-1-07"></a>

## Modelos por defecto: quién responde a cada tarea

> **Ámbito**: pestaña Modelos por defecto (admin/defaults.php); consts por entity
> `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}`.

La pestaña **Modelos por defecto** responde a una pregunta simple: cuando un módulo pide
"texto", "imágenes" o "embeddings" sin elegir proveedor, ¿quién responde?

| Tarea de IA | Para qué se usa |
|---|---|
| **Generación de texto** | Resúmenes, traducciones, chatbots, clasificación… |
| **Generación de imágenes** | Ilustraciones e iconos (vía el proveedor de imágenes conectado) |
| **Embeddings de texto** | Búsqueda semántica y RAG (por ejemplo, TicketPlus) |

En cada tarea eliges **proveedor + modelo**, o dejas **(automático)**: responde el primer
proveedor activo con un modelo utilizable de ese tipo (para imágenes solo se consideran
proveedores de imagen). Si cambias de opinión en el futuro, se cambia aquí — ningún módulo
queda atado a lo que era ayer.

La fila **"En uso ahora mismo"** te dice qué respondería HOY sin hacer ninguna llamada:
"por defecto fijado aquí" (tu elección) o "primer proveedor disponible" (el automático en
marcha). Y si un modelo fijado desaparece del proveedor, el automático entra sin drama:
nunca hay un error por un default caducado.

¿Una tarea sin nada disponible? La propia tabla lo avisa ("Todavía no hay nada disponible
para esta tarea") y te enlaza a las fichas de los proveedores activos para activar al
menos un modelo de ese tipo ([gestionar modelos](#sec-1-06)).

> Este es el corazón del uso sin configuración: los módulos "que no quieren ocuparse de
> proveedores" llaman sin especificar y reciben el defecto de cada tarea. Si quieres
> controlar coste o calidad, esta pestaña es tu palanca — lo que fijes aquí lo heredan
> todos. (La vista del desarrollador está en la PARTE 2.)
