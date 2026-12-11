<a id="sec-1-01"></a>

## Pourquoi AI-Bridge (et ce qu'il vous apporte)

Si vous utilisez des modules IA dans Dolibarr, vous avez probablement buté sur le même
mur : chaque module demande sa propre clé API, chacun parle à son fournisseur favori, et
changer de fournisseur ou de modèle signifie passer en revue des configurations éparses
dans toute l'installation. AI-Bridge centralise tout cela en un seul endroit.

| Bénéfice | Ce que ça veut dire en pratique |
|---|---|
| Un seul endroit pour toute votre IA | Vous connectez chaque fournisseur une fois ; Assistants, TicketPlus, AI Writer et tout module compatible partagent cette même connexion. Fini les clés éparpillées. |
| Zéro dépendance au fournisseur | Hausse de prix ? Un meilleur modèle est sorti ? Un fournisseur déraille ? Vous changez de fournisseur ou de modèle depuis le panneau et tous les modules en héritent instantanément. |
| Confidentialité totale en option | Vous pouvez connecter un serveur d'IA local (Ollama, LM Studio, vLLM…) : vos données métier ne quittent jamais votre serveur et le coût d'API est zéro. |
| Coût sous contrôle | Chaque appel est enregistré (module, utilisateur, tokens, durée) et les réponses des modèles « raisonneurs » ne se perdent jamais à moitié par coupure de budget. |
| Audit complet | Vous savez qui a utilisé l'IA, depuis quel module, combien de tokens ça a coûté et si une réponse a été tronquée. |
| Clés sûres, par entreprise | Les clés API sont stockées chiffrées, jamais affichées en entier, jamais écrites dans les logs, et chaque entreprise (multi-entités) de votre Dolibarr a sa propre configuration. |
| Fiabilité | Des réponses toujours au même format, des réessais automatiques face aux caprices du fournisseur et des messages d'erreur qu'un humain peut lire (y compris l'indice « rechargez vos crédits » de fal.ai). |
| Gratuit | Le module est GPL-3 et ne coûte rien : vous ne payez —si vous le voulez— que votre fournisseur d'IA. |

L'interface du module est disponible en 7 langues (espagnol, anglais, catalan, allemand,
français, italien et portugais).

> **De quoi ai-je besoin ?** Un Dolibarr 15–24 avec PHP 7.4+ et cURL, et une clé API
> d'au moins un fournisseur (ou un serveur d'IA local, qui ne demande aucune clé payante).
> Rien d'autre : les modules consommateurs ne se configurent pas avec l'IA — ils lisent
> toute leur configuration ici.
