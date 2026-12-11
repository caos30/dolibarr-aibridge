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
