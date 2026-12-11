# Manual de usuario del módulo AI-Bridge

> ¿Y si toda la IA de tu Dolibarr se gobernara desde un único panel? Conecta OpenAI,
> Anthropic, Mistral, fal.ai o tu propio servidor local una sola vez —claves cifradas y
> por empresa— y deja que Assistants, TicketPlus o AI Writer hereden la configuración al
> instante. Esta guía te lleva de cero a tu IA conectada, probada y bajo control en una
> tarde.
>
> AI-Bridge es la capa de conexión con IA compartida de Dolibarr: conecta tus proveedores
> de IA —OpenAI, Anthropic, Mistral, DeepSeek, Perplexity, fal.ai o tu propio servidor
> (Ollama, LM Studio, vLLM, OpenRouter)— en un único lugar, con claves cifradas y por
> empresa, para que todos los módulos con IA (Assistants, TicketPlus, AI Writer y los que
> vengan) usen la misma configuración. El módulo es gratuito (GPL-3).

> **[📥 Descargar la última versión (ZIP)](https://github.com/caos30/dolibarr-aibridge/releases/latest)**
>
> La página oficial de descarga y de historial de versiones es
> [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases). Sube el ZIP
> tal cual, **sin renombrarlo**: Dolibarr solo acepta instaladores llamados
> `module_aibridge-X.Y.Z.zip`.

[CAPTURA: img/proveedores_es.png — pestaña Proveedores con un proveedor conectado]

**Requisitos**: Dolibarr 15–24, PHP 7.4+ y la extensión cURL de PHP.

**¿Por dónde empiezo?** La guía tiene dos partes, una para cada público:

- Si eres el **administrador** que instala el módulo para que otros módulos usen la IA:
  ve a la **PARTE 1 — Instalar y configurar (para administradores)**.
- Si eres **desarrollador de módulos** y quieres dar funciones de IA a tu módulo sin
  pelear con proveedores ni claves API: ve a la **PARTE 2 — Integrarlo con tu módulo
  (para desarrolladores)**.

[CAPTURA: img/defaults_es.png — pestaña Modelos por defecto: quién responde a cada tarea]


### Instalar y configurar (para administradores)

- [Por qué AI-Bridge (y qué te da)](#sec-1-01)
- [Instalar el módulo](#sec-1-02)
- [Conectar tu primer proveedor](#sec-1-03)
- [Proveedores propios y auto-alojados (Ollama, LM Studio, vLLM, OpenRouter…)](#sec-1-04)
- [¿Ya tenías claves API en otros módulos? Llegan solas](#sec-1-05)
- [Gestionar los modelos de cada proveedor](#sec-1-06)
- [Modelos por defecto: quién responde a cada tarea](#sec-1-07)
- [Probar la conexión: el Probador](#sec-1-08)
- [Vigilar el uso: Llamadas API](#sec-1-09)
- [Mantenerse al día](#sec-1-10)
- [Preguntas frecuentes y problemas comunes](#sec-1-11)

### Integrarlo con tu módulo (para desarrolladores)

- [Por qué integrarlo en vez de hacerlo a mano](#sec-2-01)
- [Cómo funciona en 2 minutos](#sec-2-02)
- [Quick-start: chat en 10 líneas](#sec-2-03)
- [Los 3 estilos de integración (elige UNO)](#sec-2-04)
- [Qué más hay (y dónde leerlo)](#sec-2-05)
- [Declarar la dependencia en tu descriptor](#sec-2-06)
- [El contrato completo (fuente única)](#sec-2-07)

# PARTE 1 — Instalar y configurar (para administradores)

Esta parte te lleva de cero a una instalación funcionando: instalar el módulo, conectar tu
primer proveedor de IA, decidir qué modelos responde a cada tarea y aprender a vigilar el
uso y mantener la instalación al día. Al terminar, cualquier módulo con IA de tu Dolibarr
(Assistants, TicketPlus, AI Writer…) estará servido por AI-Bridge sin tocar nada más.

<a id="sec-1-01"></a>

## Por qué AI-Bridge (y qué te da)

Si usas módulos con IA en Dolibarr, antes o después te pasa lo mismo: cada módulo te pide
su propia clave API, cada uno habla con su proveedor favorito, y cambiar de proveedor o de
modelo significa repasar configuraciones sueltas por media instalación. AI-Bridge
centraliza todo eso en un único lugar.

| Beneficio | Qué significa en la práctica |
|---|---|
| Un solo sitio para toda tu IA | Conectas cada proveedor una vez; Assistants, TicketPlus, AI Writer y cualquier módulo compatible usan esa misma conexión. Se acabaron las claves dispersas. |
| Cero dependencia del proveedor | ¿Subieron el precio? ¿Apareció un modelo mejor? ¿Un proveedor te falla? Cambias de proveedor o de modelo desde el panel y todos los módulos lo heredan al instante. |
| Privacidad total opcional | Puedes conectar un servidor de IA local (Ollama, LM Studio, vLLM…): tus datos de negocio nunca salen de tu servidor y el coste de API es cero. |
| Coste bajo control | Cada llamada queda registrada (módulo, usuario, tokens, duración) y las respuestas de los modelos "razonadores" no se pierden a medias por recortes de presupuesto. |
| Auditoría completa | Sabes quién usó la IA, desde qué módulo, cuántos tokens costó y si alguna respuesta quedó cortada. |
| Claves seguras y por empresa | Las claves API se guardan cifradas, nunca se muestran completas ni se registran en logs, y cada empresa (multi-entity) de tu Dolibarr tiene su propia configuración. |
| Fiabilidad | Respuestas siempre con el mismo formato, reintentos automáticos ante caprichos del proveedor y mensajes de error que una persona puede leer (incluida la pista de "recarga créditos" de fal.ai). |
| Gratuito | El módulo es GPL-3 y no cuesta nada: solo pagas —si quieres— a tu proveedor de IA. |

La interfaz del módulo está disponible en 7 idiomas (español, inglés, catalán, alemán,
francés, italiano y portugués).

> **¿Qué necesito?** Un Dolibarr 15–24 con PHP 7.4+ y cURL, y una clave API de al menos un
> proveedor (o un servidor de IA local, que no requiere clave de pago). Nada más: los
> módulos consumidores no se configuran con IA — leen toda su configuración de aquí.

<a id="sec-1-02"></a>

## Instalar el módulo

> **Ámbito**: listado de módulos + instalador externo (antes de que existan las pestañas del módulo).

1. Descarga el ZIP de la última versión desde la página oficial de
   [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases/latest).
2. En Dolibarr, entra en **Inicio → Configuración → Módulos** y sube el ZIP desde la
   pestaña *Instalar módulo externo*. Sube el fichero tal cual: el instalador de Dolibarr
   solo acepta ZIPs cuyo nombre casen con `module_aibridge-X.Y.Z.zip` — si lo renombras
   (por ejemplo, a `aibridge-latest.zip`) lo rechazará.
3. De vuelta en el listado de módulos, busca **AI-Bridge** y actívalo.
4. Pulsa el botón **Configurar** de su fila: se abren las pestañas de AI-Bridge
   (*Proveedores*, *Probador*, *Llamadas API*, *Registro de cambios* y *Modelos por
   defecto*). Desde aquí se gestiona todo el módulo.

Siguiente paso: [conectar tu primer proveedor](#sec-1-03).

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

<a id="sec-1-05"></a>

## ¿Ya tenías claves API en otros módulos? Llegan solas

> **Ámbito**: pestaña Proveedores → recuadro Importar claves API de otros módulos (admin/config.php).

Si tu instalación ya usa módulos con IA —Assistants, AI Writer o TicketPlus— y ellos
guardaban sus propias claves API, no tienes que reconfigurar nada: **cada módulo migra
sus claves a AI-Bridge por su cuenta**, una sola vez por empresa y de forma no destructiva,
en cuanto detecta AI-Bridge instalado (cuando el módulo se activa o se actualiza con
AI-Bridge presente).

¿Prisa por tenerlas conectadas ya (por ejemplo, si instalaste AI-Bridge después)? Cuando
alguno de esos módulos tiene una clave de proveedor guardada cuyo proveedor aún no está
conectado aquí, AI-Bridge muestra al pie de la pestaña **Proveedores** el recuadro
**"Importar claves API de otros módulos"**: una fila por clave —con la clave enmascarada—
y el botón *Importar clave* que la conecta **con un clic**, con el mismo resultado y la
misma garantía: las constantes originales de esos módulos **nunca se modifican**, solo se
leen.

[CAPTURA: img/import-keys_es.png — recuadro "Importar claves API de otros módulos"]

¿Que no lo ves en tu instalación? No es un error: el recuadro **solo aparece mientras
haya claves pendientes de importar**. En cuanto importas las claves —o conectas esos
proveedores por la vía normal— se queda vacío y desaparece: por eso en muchas
instalaciones nunca llega a verse.

<a id="sec-1-06"></a>

## Gestionar los modelos de cada proveedor

> **Ámbito**: ficha de un proveedor (pestaña Proveedores → nombre del proveedor; admin/provider.php).

La ficha de un proveedor es su centro de mando: lista de modelos, capacidades, logotipo y
las operaciones de mantenimiento. La tabla puede ser larga (un proveedor puede ofrecer
cientos de modelos), y está pensada para ordenarla en pocos gestos.

[CAPTURA: img/proveedor-ficha_es.png — ficha de un proveedor: modelos y capacidades]

### Utilizable y Visible

Cada modelo tiene dos interruptores:

- **Utilizable**: marca los modelos que pueden responder — es lo que ven los módulos y lo
  que consulta el "(automático)" de [Modelos por defecto](#sec-1-07). El checkbox maestro
  de la cabecera activa o desactiva toda la columna de golpe.
- **Visible**: solo controla qué modelos se muestran en ESTA ficha (útil para esconder de
  la vista lo que sabes que no usarás, sin tocar lo demás).

Al conectar un proveedor, los modelos de tareas que AI-Bridge sabe servir (texto,
embeddings, imágenes) llegan activos, y las familias que no corresponden a ninguna tarea
(voz, "other"…) llegan ocultos: el enlace **"Mostrar N modelos ocultos"** los saca a la
luz por si alguno te interesa.

### Activar u ocultar en bloque

El bloque **"Activar u ocultar todos los modelos de un tipo"** aplica una acción
(*Activar todos* / *Ocultar todos*) a todos los modelos de un tipo elegido, de una vez.
Pensado para dos momentos: deshacer una activación masiva de la que te arrepientes, y
ordenar instalaciones grandes sin marcar casillas una a una. Desactivar lo que no uses
deja limpios los selectores de los módulos y evita sorpresas.

### Capacidades de cada modelo

Los flags editables por modelo — **Visión** (acepta imágenes), **Razonamiento**,
**Búsqueda web** y **Salida máx.** — se deducen automáticamente del nombre del modelo y
puedes corregirlos a mano. Quien ofrece elegir modelo en su configuración usa estos flags
para filtrar (por ejemplo, un chatbot con imágenes solo propondrá modelos con visión).

### Mantenimiento de la ficha

- **Resincronizar modelos**: trae la lista actual del proveedor. Conserva tus decisiones
  (utilizable/visible/capacidades) de los modelos que siguen existiendo y elimina los que
  el proveedor ya no ofrece.
- **Logotipo del proveedor**: subir, sustituir o quitar (PNG o SVG sin scripts, máx
  100 KB; se guarda en la base de datos, no como fichero).
- **Cambiar la clave API**: si rotas la clave en el proveedor, cambia aquí — se revalida
  en vivo y se resincronizan los modelos.
- **Eliminar** el proveedor: solo desde la ficha y con confirmación (borra proveedor,
  modelos y clave almacenada). Deliberadamente no hay botón de eliminar en los listados:
  la eliminación es una operación poco frecuente y merece un alto en la ficha.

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

<a id="sec-1-08"></a>

## Probar la conexión: el Probador

> **Ámbito**: pestaña Probador (admin/tester.php).

El Probador es tu banco de pruebas: envía un prompt real y muestra la respuesta, usando
EXACTAMENTE el mismo camino que usarán tus módulos (la fachada de AI-Bridge). Si el
Probador responde bien, las funciones de IA de Assistants, TicketPlus o AI Writer también
lo harán.

[CAPTURA: img/tester_es.png — pestaña Probador con una prueba hecha]

- **Proveedor y Modelo**: dos listas dependientes (al elegir proveedor, la lista de
  modelos se filtra sola, sin recargar la página) con solo modelos utilizables. Al entrar
  viene precargado con el modelo por defecto de Generación de texto
  ([Modelos por defecto](#sec-1-07)).
- **Mensaje de sistema** (opcional) y **Prompt** (obligatorio): la pregunta.
- **Máx. tokens** y **Temperatura** (opcionales): recuerda que máx. tokens es una guía de
  tamaño, no un corte duro ([por qué](#sec-1-11)).
- **Enviar** muestra el **Resultado** y el consumo de tokens de la llamada.

Las pruebas quedan registradas en [Llamadas API](#sec-1-09) con el módulo consumidor
"**aibridge-tester**": así distingues tus experimentos del uso real de los módulos.

Úsalo tras conectar un proveedor nuevo, tras cambiar el modelo por defecto, o cuando un
módulo te diga "IA no disponible": separa si el problema está en AI-Bridge (aquí falla
también) o en el módulo consumidor (aquí funciona).

<a id="sec-1-09"></a>

## Vigilar el uso: Llamadas API

> **Ámbito**: pestaña Llamadas API (admin/calls.php); tabla `llx_aibridge_calls` por entity.

Cada llamada que cualquier módulo hace a un proveedor de IA queda registrada aquí: es tu
contador y tu auditoría en una sola tabla.

[CAPTURA: img/calls_es.png — pestaña Llamadas API con registros]

- **Quién y desde dónde**: fecha, **usuario** y **módulo consumidor** de cada llamada.
- **Qué y cuánto**: proveedor, modelo, **tokens** de entrada y salida, y duración en ms
  (las llamadas de más de 30 segundos se resaltan en amarillo).
- **Cómo terminó**: la columna **Motivo de finalización** — terminó con normalidad
  (`stop`), la respuesta quedó **cortada** por el presupuesto de salida (`length` /
  `max_tokens`, resaltada para verla de un vistazo) o el modelo pidió ejecutar una
  herramienta (`tool_calls`).

Las columnas se ordenan: en dos clics sabes qué usuario o qué módulo está consumiendo más
tokens, y si alguna respuesta está llegando cortada.

### Vaciar registros más antiguos

El log crece con el uso y aquí lo gobiernas con una sola operación: **"Vaciar registros
más antiguos"** te deja elegir el periodo a conservar (última semana … últimos 12 meses),
pide confirmación, elimina lo anterior y **queda fijado como retención automática** ("Retención
automática actual: N días"). A partir de ahí la limpieza se mantiene sola, sin tareas
programadas: de vez en cuando, al registrarse una llamada, se purga lo caducado.

<a id="sec-1-10"></a>

## Mantenerse al día

> **Ámbito**: pestaña Registro de cambios (admin/changelog.php) + alerta de actualización
> (config.php y listado de módulos).

AI-Bridge avisa solo cuando hay versión nueva, con dos señales:

- **Insignia en el listado de módulos** y **alerta en la configuración**: "Existen
  actualizaciones para este módulo".
- La pestaña **Registro de cambios** pregunta SIEMPRE al servidor de releases: ahí ves las
  novedades de la última versión publicada con **tu versión instalada marcada en rojo**,
  y el enlace a la página oficial de [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases).

Actualizar es el mismo gesto que instalar ([Instalar el módulo](#sec-1-02)): bajar el ZIP
nuevo de Releases y subirlo. La configuración (proveedores, claves, modelos, modelos por
defecto) y el histórico de llamadas se conservan.

> Consejo: mira el registro de cambios antes de actualizar — cada versión cuenta en
> lenguaje llano qué mejora o corrige.

<a id="sec-1-11"></a>

## Preguntas frecuentes y problemas comunes

> **Ámbito**: transversal — cada respuesta enlaza a la sección que lo explica a fondo.

**¿Son seguras mis claves API?**

Sí. Se guardan **cifradas** en la base de datos (es la convención propia de Dolibarr para
constantes acabadas en `_KEY`), nunca se muestran completas (si acaso, un aperitivo del
estilo `sk-...abcd`), nunca se escriben en los logs, y cada empresa tiene las suyas
([beneficios](#sec-1-01)).

**No puedo subir el ZIP al instalarlo**

Dolibarr solo acepta instaladores llamados `module_aibridge-X.Y.Z.zip`: no renombres el
fichero descargado de [Releases](https://github.com/caos30/dolibarr-aibridge/releases).
([Instalar el módulo](#sec-1-02))

**"Todavía no hay proveedor activo con modelos utilizables para esta tarea"**

El proveedor está conectado, pero no tiene ningún modelo ACTIVO de ese tipo: entra en su
ficha y activa al menos uno ([gestionar modelos](#sec-1-06)) — el activado en bloque por
tipo lo resuelve en un clic.

**fal.ai dice "User is locked. Reason: TOP_UP"**

La cuenta de fal.ai se quedó sin créditos y bloquea la generación de imágenes. Recarga en
su panel de facturación — el propio mensaje de error de AI-Bridge ya te da el enlace. No
hay nada que reparar en Dolibarr.

**¿Por qué el límite de tokens de salida ("Máx. tokens") es aproximado?**

Porque los modelos razonadores gastan parte del presupuesto "pensando" de forma
invisible: un corte duro dejaría respuestas a medias (o directamente vacías). AI-Bridge
convierte tu cifra en una guía de tamaño que el modelo entiende y **nunca poda** la
respuesta. Si necesitas textos cortos, pídelo en el propio mensaje.

**¿Hay streaming (ver la respuesta palabra a palabra)?**

No. Las llamadas son síncronas: esperan y devuelven la respuesta completa. Para los usos
de los módulos de Dolibarr (resúmenes, chatbots, embeddings) es el modo adecuado.

**¿Puedo usar IA sin internet, o sin dar datos a terceros?**

Sí: conecta un servidor local como Ollama o LM Studio ([proveedores
auto-alojados](#sec-1-04)). Tus datos nunca salen de tu servidor y el coste por llamada
es cero.

# PARTE 2 — Integrarlo con tu módulo (para desarrolladores)

Si desarrollas (o adaptas) un módulo Dolibarr con funciones de IA, AI-Bridge te da chat,
embeddings, imágenes y capacidades de razonamiento con **cualquier** proveedor que el
administrador haya conectado —OpenAI, Anthropic, Mistral, DeepSeek, Perplexity, fal.ai o
un servidor local— sin escribir un solo cliente HTTP, sin tocar claves API y sin casarte
con ningún proveedor.

Son unas pocas líneas de código y una decisión: qué hace tu módulo cuando la IA no está
disponible. Esta parte es la puerta de entrada; el contrato técnico completo vive en
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) en la raíz del repositorio
del módulo (escrito para humanos y para agentes IA).

<a id="sec-2-01"></a>

## Por qué integrarlo en vez de hacerlo a mano

La alternativa a AI-Bridge es escribir tu propio cliente HTTP contra un proveedor: gestionar
la clave API de tu módulo (constantes, cifrado, enmascarado, formulario), implementar un
protocolo distinto por cada proveedor, parsear respuestas y errores que no se parecen entre
sí, mantener un catálogo de modelos que caduca a los tres meses, y aprender a base de bugs
las peculiaridades de los modelos razonadores. Todo eso ya está hecho aquí, compartido por
todo el ecosistema.

| Hazlo tú | Con AI-Bridge |
|---|---|
| Gestionar claves API en tu módulo (UI, cifrado, masking) | Cero: el administrador las conecta una vez, cifradas y por empresa |
| Un cliente por protocolo (`chat/completions` vs `/v1/messages`) | Un verbo: `chat()`, `embed()`, `image()` |
| Parsear `choices[0]` vs `content[0]` + errores distintos por proveedor | Respuesta normalizada única; **nunca excepciones** (siempre `ok=false` + error legible) |
| Catálogo de modelos propio, desfasado y a mano | Autodetección viva por `GET /models` + pickers con capacidades y precios |
| Telemetría propia si la necesitas | Registrada de serie (tokens, latencia, módulo consumidor) |
| Robustez aprendida a base de incidentes (reintentos, modelos razonadores, prompt caching) | Baked-in y compartida: lo que se arregla aquí, se arregla para todos |
| Acoplamiento a un proveedor | El administrador cambia de proveedor sin tocar tu módulo |

El módulo es gratuito (GPL-3), compatible con Dolibarr 15–24 y PHP 7.4+, sin dependencias
más allá de cURL, y `Assistants`, `TicketPlus` y `AI Writer` ya lo usan en producción.

> **¿Qué necesito?** AI-Bridge instalado y con al menos un proveedor conectado (PARTE 1) y
> declarar la dependencia en tu módulo ([cómo](#sec-2-06)).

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

<a id="sec-2-03"></a>

## Quick-start: chat en 10 líneas

El estilo recomendado es **zero-config** (estilo 1 de [los tres](#sec-2-04)): tu módulo
no sabe nada de proveedores y hereda lo que el administrador configure.

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

// ¿Hay IA disponible? {ok, provider, model, source} — para ocultar funciones si no
$def = AIBridge::defaultModel('chat');

$result = AIBridge::chat('', array(
    array('role' => 'user', 'content' => 'Resume en un párrafo: '.$texto),
), array('consumer' => 'mimodulo'));          // etiqueta de auditoría: TU módulo

if (!empty($result['ok'])) {
    $resumen = $result['text'];               // la respuesta
    // $result['usage']['in'/'out'], $result['finish_reason'], $result['model']…
} else {
    // IA no disponible o error: $result['error'] es legible
    // degrada con elegancia (aviso al admin, función oculta, flujo sin IA…)
}
```

Eso es todo: responde el modelo por defecto de **Generación de texto**. El `''` como
proveedor significa "el default del administrador"; `max_tokens`, `temperature`, `system`,
imágenes en los mensajes y más opciones van en `$options` (ver INTEGRATION.md §4.1).

> Regla de oro: `consumer` SIEMPRE con el nombre de tu módulo — es la etiqueta con la que
> el administrador verá tus llamadas en la telemetría ([Llamadas API](#sec-1-09)).

<a id="sec-2-04"></a>

## Los 3 estilos de integración (elige UNO)

| Estilo | Tu módulo dice | Cuándo usarlo |
|---|---|---|
| **Zero-config** (recomendado por defecto) | "Traduce/resume/genera con lo que el administrador haya configurado" | La mayoría de los casos: sin UI de configuración, sin conocer proveedores |
| Picker de modelos | "Que el administrador elija proveedor+modelo PARA ESTA función mía" | Funciones con elección por función (chatbots, redactores): `models()` te da la lista con capacidades y precios |
| Proveedor explícito | "Llama exactamente a este proveedor" | Raro: lógica atada a una capacidad de un vendedor concreto |

Los tres conviven bien: un módulo puede ser zero-config para resúmenes y ofrecer picker en
su chatbot. Los ejemplos de cada estilo están en INTEGRATION.md (§3, §5).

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

<a id="sec-2-06"></a>

## Declarar la dependencia en tu descriptor

Dos modos, y la regla para elegir (decisión D1 del ecosistema): dependencia dura SOLO si
la IA es esencial para TODA actividad de tu módulo; en cualquier otro caso, soft-check.

**Dependencia dura** — tu módulo no se puede activar sin AI-Bridge (caso Assistants o
AI Writer: sin IA no queda nada en pie):

```php
$this->depends = array('modAibridge');	// en el constructor de modTuModulo
```

**Soft-check** (recomendado por defecto) — sin `depends`: comprobar en runtime y degradar
con un mensaje claro, mientras el resto de funciones no-IA siguen vivas (caso TicketPlus,
cuyo HelpDesk público funciona con AI-Bridge apagado):

```php
$ai_available = false;
if (!empty($conf->aibridge->enabled)) {
	dol_include_once('/aibridge/class/AIBridge.class.php');
	if (class_exists('AIBridge')) $ai_available = AIBridge::defaultModel('chat')['ok'];
}
if (!$ai_available) {
	// oculta/desactiva tus funciones IA con un mensaje al administrador:
	// "requiere AI-Bridge con un proveedor conectado"
}
```

¿Y si usas una primitiva nueva (por ejemplo `emb_similarity`) y tu módulo puede convivir
con versiones antiguas de AI-Bridge (instalaciones Dolistore mezcladas)? Guard con
`method_exists('AIBridge', 'emb_similarity')` y un fallback propio. (INTEGRATION.md §6)

<a id="sec-2-07"></a>

## El contrato completo (fuente única)

La guía NO duplica el contrato técnico: la fuente única es
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge), en la raíz del repositorio
del módulo (si lo tienes instalado, también en `htdocs/custom/aibridge/INTEGRATION.md`).
Está escrito para humanos **y para agentes IA** — si tu desarrollo es asistido, dale el
fichero a tu agente tal cual.

Lo que INTEGRATION.md te garantiza y esta guía solo apunta:

- **Semver solo sobre la fachada** `AIBridge`: los métodos públicos no cambian de forma
  sin cambio de major; el resto es interno.
- **Nunca excepciones**: toda llamada devuelve array; el fallo es `{ok:false, error}`.
- **Toda llamada telemetrizada** con tu `consumer` tag: el administrador ve coste y
  latencia por módulo.
- **Configuración por empresa** (entity) y llamadas **síncronas** (sin streaming).
- Funciona igual desde `htdocs/module/` y `htdocs/custom/module/`.

