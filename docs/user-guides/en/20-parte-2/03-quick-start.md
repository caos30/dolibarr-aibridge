<a id="sec-2-03"></a>

## Quick start: chat in 10 lines

The recommended style is **zero-config** (style 1 of [the three](#sec-2-04)): your module
knows nothing about providers and inherits whatever the administrator configured.

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

// Is AI available? {ok, provider, model, source} — to hide features if not
$def = AIBridge::defaultModel('chat');

$result = AIBridge::chat('', array(
    array('role' => 'user', 'content' => 'Summarize in one paragraph: '.$text),
), array('consumer' => 'mymodule'));          // audit tag: YOUR module

if (!empty($result['ok'])) {
    $summary = $result['text'];               // the answer
    // $result['usage']['in'/'out'], $result['finish_reason'], $result['model']…
} else {
    // AI not available or error: $result['error'] is readable
    // degrade gracefully (notice to the admin, hidden feature, AI-less flow…)
}
```

That is all: the default model of **Text generation** answers. The `''` as provider means
"the administrator's default"; `max_tokens`, `temperature`, `system`, images in messages
and more options go in `$options` (see INTEGRATION.md §4.1).

> Golden rule: `consumer` ALWAYS with your module's name — it is the tag the administrator
> sees for your calls in the telemetry ([API calls](#sec-1-09)).
