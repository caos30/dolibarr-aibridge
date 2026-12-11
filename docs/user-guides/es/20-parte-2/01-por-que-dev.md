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
