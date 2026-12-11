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
