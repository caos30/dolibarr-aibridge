<a id="sec-2-06"></a>

## Declaring the dependency in your descriptor

Two modes, and the rule to choose (ecosystem decision D1): a hard dependency ONLY if AI
is essential for EVERY activity of your module; anything else, soft-check.

**Hard dependency** — your module cannot be enabled without AI-Bridge (the Assistants or
AI Writer case: without AI nothing stands):

```php
$this->depends = array('modAibridge');	// in your modYourModule constructor
```

**Soft-check** (recommended default) — no `depends`: check at runtime and degrade with a
clear message, while the rest of the non-AI features stay alive (the TicketPlus case: its
public HelpDesk works with AI-Bridge off):

```php
$ai_available = false;
if (!empty($conf->aibridge->enabled)) {
	dol_include_once('/aibridge/class/AIBridge.class.php');
	if (class_exists('AIBridge')) $ai_available = AIBridge::defaultModel('chat')['ok'];
}
if (!$ai_available) {
	// hide/disable your AI features with a message to the administrator:
	// "requires AI-Bridge with a connected provider"
}
```

Using a new primitive (say `emb_similarity`) and your module may coexist with older
AI-Bridge versions (mixed Dolistore installs)? Guard with
`method_exists('AIBridge', 'emb_similarity')` plus your own fallback. (INTEGRATION.md §6)
