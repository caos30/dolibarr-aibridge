<a id="sec-2-06"></a>

## Déclarer la dépendance dans votre descripteur

Deux modes, et la règle pour choisir (décision D1 de l'écosystème) : dépendance dure
SEULEMENT si l'IA est essentielle pour TOUTE l'activité de votre module ; dans les autres
cas, soft-check.

**Dépendance dure** — votre module ne peut pas être activé sans AI-Bridge (le cas
Assistants ou AI Writer : sans IA rien ne tient) :

```php
$this->depends = array('modAibridge');	// in your modYourModule constructor
```

**Soft-check** (recommandé par défaut) — sans `depends` : vérifier en runtime et dégrader
avec un message clair, pendant que le reste des fonctions non-IA reste vivante (le cas
TicketPlus : son HelpDesk public marche avec AI-Bridge éteint) :

```php
$ai_available = false;
if (!empty($conf->aibridge->enabled)) {
	dol_include_once('/aibridge/class/AIBridge.class.php');
	if (class_exists('AIBridge')) $ai_available = AIBridge::defaultModel('chat')['ok'];
}
if (!$ai_available) {
	// masque/désactive vos fonctions IA avec un message à l'administrateur :
	// "requiert AI-Bridge avec un fournisseur connecté"
}
```

Vous utilisez une primitive nouvelle (par exemple `emb_similarity`) et votre module peut
cohabiter avec des versions anciennes d'AI-Bridge (installs Dolistore mélangées) ? Garde
avec `method_exists('AIBridge', 'emb_similarity')` et un fallback à vous. (INTEGRATION.md §6)
