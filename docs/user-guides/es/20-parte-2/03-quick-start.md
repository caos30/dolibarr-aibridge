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
