<a id="sec-2-03"></a>

## Démarrage rapide : du chat en 10 lignes

Le style recommandé est le **zéro-configuration** (style 1 sur [les trois](#sec-2-04)) :
votre module ne sait rien des fournisseurs et hérite de ce que l'administrateur a configuré.

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

// L'IA est-elle disponible ? {ok, provider, model, source} — pour masquer sinon
$def = AIBridge::defaultModel('chat');

$result = AIBridge::chat('', array(
    array('role' => 'user', 'content' => 'Résume en un paragraphe : '.$texte),
), array('consumer' => 'monmodule'));          // étiquette d'audit : VOTRE module

if (!empty($result['ok'])) {
    $resume = $result['text'];                 // la réponse
    // $result['usage']['in'/'out'], $result['finish_reason'], $result['model']…
} else {
    // IA non disponible ou erreur : $result['error'] est lisible
    // dégradez avec élégance (avis à l'admin, fonction masquée, flux sans IA…)
}
```

C'est tout : c'est le modèle par défaut de **Génération de texte** qui répond. Le `''`
comme fournisseur signifie « le défaut de l'administrateur » ; `max_tokens`,
`temperature`, `system`, les images dans les messages et d'autres options vont dans
`$options` (voir INTEGRATION.md §4.1).

> Règle d'or : `consumer` TOUJOURS avec le nom de votre module — c'est l'étiquette que
> l'administrateur voit pour vos appels dans la télémétrie ([Appels API](#sec-1-09)).
