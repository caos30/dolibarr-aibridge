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
