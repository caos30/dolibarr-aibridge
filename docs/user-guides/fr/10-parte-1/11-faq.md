<a id="sec-1-11"></a>

## FAQ et problèmes fréquents

> **Périmètre** : transversal — chaque réponse renvoie à la section qui l'explique en détail.

**Mes clés API sont-elles en sécurité ?**

Oui. Elles sont stockées **chiffrées** en base de données (c'est la convention propre de
Dolibarr pour les constantes finissant par `_KEY`), jamais affichées en entier (au pire,
un aperçu du style `sk-...abcd`), jamais écrites dans les logs, et chaque entreprise a les
siennes ([bénéfices](#sec-1-01)).

**Je ne peux pas téléverser le ZIP à l'installation**

Dolibarr n'accepte que des installeurs nommés `module_aibridge-X.Y.Z.zip` : ne renommez
pas le fichier téléchargé depuis
[Releases](https://github.com/caos30/dolibarr-aibridge/releases).
([Installer le module](#sec-1-02))

**« Pas encore de fournisseur actif avec des modèles utilisables pour cette tâche »**

Le fournisseur est connecté, mais il n'a aucun modèle ACTIF de ce type : ouvrez sa fiche
et activez-en au moins un ([gérer les modèles](#sec-1-06)) — l'activation en bloc par type
le résout en un clic.

**fal.ai dit « User is locked. Reason: TOP_UP »**

Le compte fal.ai est à court de crédits et bloque la génération d'images. Rechargez depuis
son panneau de facturation — le message d'erreur d'AI-Bridge vous donne déjà le lien. Il
n'y a rien à réparer dans Dolibarr.

**Pourquoi la limite de tokens de sortie (« Tokens max. ») est-elle approximative ?**

Parce que les modèles raisonneurs dépensent une partie du budget à « réfléchir » de façon
invisible : une coupe dure laisserait des réponses à moitié faites (ou carrément vides).
AI-Bridge transforme votre chiffre en taille indicative que le modèle comprend et ne
**taille jamais** la réponse. Si vous voulez des textes courts, demandez-le dans le
message lui-même.

**Y a-t-il du streaming (voir la réponse mot à mot) ?**

Non. Les appels sont synchrones : ils attendent et renvoient la réponse complète. Pour les
usages des modules de Dolibarr (résumés, chatbots, embeddings), c'est le mode adéquat.

**Puis-je utiliser l'IA sans internet, ou sans donner mes données à des tiers ?**

Oui : connectez un serveur local comme Ollama ou LM Studio ([fournisseurs
auto-hébergés](#sec-1-04)). Vos données ne quittent jamais votre serveur et le coût par
appel est nul.
