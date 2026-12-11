<a id="sec-2-01"></a>

## Pourquoi l'intégrer plutôt que de le faire vous-même

L'alternative à AI-Bridge, c'est écrire votre propre client HTTP contre un fournisseur :
gérer la clé API de votre module (constantes, chiffrement, masquage, formulaire),
implémenter un protocole différent par fournisseur, analyser des réponses et des erreurs
qui ne se ressemblent pas, maintenir un catalogue de modèles qui périmé en trois mois, et
apprendre les caprices des modèles raisonneurs à coups de bugs. Tout cela est déjà fait
ici, partagé par tout l'écosystème.

| À faire vous-même | Avec AI-Bridge |
|---|---|
| Gérer des clés API dans votre module (UI, chiffrement, masquage) | Zéro : l'administrateur les connecte une fois, chiffrées, par entreprise |
| Un client par protocole (`chat/completions` vs `/v1/messages`) | Un verbe : `chat()`, `embed()`, `image()` |
| Analyser `choices[0]` vs `content[0]` + des erreurs propres à chaque fournisseur | Une réponse normalisée unique ; **jamais d'exceptions** (toujours `ok=false` + erreur lisible) |
| Un catalogue de modèles à vous, périmé et manuel | Autodétection en direct par `GET /models` + pickers avec capacités et prix |
| Votre propre télémétrie si besoin | Enregistrée d'office (tokens, latence, module consommateur) |
| Une robustesse apprise à coups d'incidents (réessais, modèles raisonneurs, prompt caching) | Intégrée et partagée : corrigé ici, corrigé pour tous |
| Accroché à un fournisseur | L'administrateur change de fournisseur sans toucher votre module |

Le module est gratuit (GPL-3), compatible Dolibarr 15–24 et PHP 7.4+, sans dépendances au-delà
de cURL, et `Assistants`, `TicketPlus` et `AI Writer` l'utilisent déjà en production.

> **De quoi ai-je besoin ?** AI-Bridge installé avec au moins un fournisseur connecté
> (PARTIE 1) et la dépendance déclarée dans votre module ([comment](#sec-2-06)).
