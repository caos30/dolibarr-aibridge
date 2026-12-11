# Manuel d'utilisation du module AI-Bridge

> Et si toute l'IA de votre Dolibarr se pilotait depuis un seul panneau ? Connectez
> OpenAI, Anthropic, Mistral, fal.ai ou votre propre serveur local une seule fois —clés
> chiffrées, par entreprise— et laissez Assistants, TicketPlus ou AI Writer hériter de la
> configuration instantanément. Ce guide vous mène de zéro à une IA connectée, testée et
> sous contrôle en une après-midi.
>
> AI-Bridge est la couche de connectivité IA partagée de Dolibarr : connectez vos
> fournisseurs d'IA —OpenAI, Anthropic, Mistral, DeepSeek, Perplexity, fal.ai ou votre
> propre serveur (Ollama, LM Studio, vLLM, OpenRouter)— en un seul endroit, avec des clés
> chiffrées et par entreprise, pour que tous les modules IA (Assistants, TicketPlus, AI
> Writer et ceux à venir) partagent la même configuration. Le module est gratuit (GPL-3).

> **[📥 Télécharger la dernière version (ZIP)](https://github.com/caos30/dolibarr-aibridge/releases/latest)**
>
> La page officielle de téléchargement et d'historique des versions est
> [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases). Téléversez le
> ZIP tel quel, **sans le renommer** : Dolibarr n'accepte que des installeurs nommés
> `module_aibridge-X.Y.Z.zip`.

[CAPTURA: img/proveedores_fr.png — onglet Fournisseurs avec un fournisseur connecté]

**Prérequis** : Dolibarr 15–24, PHP 7.4+ et l'extension cURL de PHP.

**Par où commencer ?** Le guide comporte deux parties, une par public :

- Si vous êtes l'**administrateur** qui installe le module pour que d'autres modules
  utilisent l'IA : allez à la **PARTIE 1 — Installer et configurer (pour les
  administrateurs)**.
- Si vous êtes **développeur de modules** et voulez donner des fonctions IA à votre
  module sans vous battre avec des fournisseurs ni des clés API : allez à la **PARTIE 2 —
  L'utiliser depuis votre module (pour les développeurs)**.

[CAPTURA: img/defaults_fr.png — onglet Modèles par défaut : qui répond à chaque tâche]


### Installer et configurer (pour les administrateurs)

- [Pourquoi AI-Bridge (et ce qu'il vous apporte)](#sec-1-01)
- [Installer le module](#sec-1-02)
- [Connecter votre premier fournisseur](#sec-1-03)
- [Fournisseurs personnalisés et auto-hébergés (Ollama, LM Studio, vLLM, OpenRouter…)](#sec-1-04)
- [Vous aviez déjà des clés API dans d'autres modules ? Elles arrivent toutes seules](#sec-1-05)
- [Gérer les modèles de chaque fournisseur](#sec-1-06)
- [Modèles par défaut : qui répond à chaque tâche](#sec-1-07)
- [Tester la connexion : le Testeur](#sec-1-08)
- [Surveiller l'utilisation : Appels API](#sec-1-09)
- [Rester à jour](#sec-1-10)
- [FAQ et problèmes fréquents](#sec-1-11)

### L'utiliser depuis votre module (pour les développeurs)

- [Pourquoi l'intégrer plutôt que de le faire vous-même](#sec-2-01)
- [Comment ça marche en 2 minutes](#sec-2-02)
- [Démarrage rapide : du chat en 10 lignes](#sec-2-03)
- [Les 3 styles d'intégration (choisissez-en UN)](#sec-2-04)
- [Ce qu'il y a en plus (et où le lire)](#sec-2-05)
- [Déclarer la dépendance dans votre descripteur](#sec-2-06)
- [Le contrat complet (source unique)](#sec-2-07)

# PARTIE 1 — Installer et configurer (pour les administrateurs)

Cette partie vous mène de zéro à une installation fonctionnelle : installer le module,
connecter votre premier fournisseur d'IA, décider quels modèles répondent à chaque tâche
et apprendre à surveiller l'usage et à rester à jour. À la fin, tous les modules IA de
votre Dolibarr (Assistants, TicketPlus, AI Writer…) seront desservis par AI-Bridge sans
toucher à rien d'autre.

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

<a id="sec-1-02"></a>

## Installer le module

> **Périmètre** : liste des modules + installeur externe (avant que les onglets du module n'existent).

1. Téléchargez le ZIP de la dernière version depuis la page officielle
   [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases/latest).
2. Dans Dolibarr, allez dans **Accueil → Configuration → Modules/applications** et
   téléversez le ZIP depuis l'onglet *Déployer un module externe*. Téléversez le fichier
   tel quel : Dolibarr n'accepte que les ZIP dont le nom correspond à
   `module_aibridge-X.Y.Z.zip` — si vous le renommez (par exemple en
   `aibridge-latest.zip`), il sera refusé.
3. De retour dans la liste des modules, cherchez **AI-Bridge** et activez-le.
4. Cliquez sur son bouton **Configurer** : les onglets d'AI-Bridge s'ouvrent
   (*Fournisseurs*, *Testeur*, *Appels API*, *Journal des modifications* et *Modèles par
   défaut*). Tout se gère depuis là.

Étape suivante : [connecter votre premier fournisseur](#sec-1-03).

<a id="sec-1-03"></a>

## Connecter votre premier fournisseur

> **Périmètre** : onglet Fournisseurs (admin/config.php).

Tout commence dans l'onglet **Fournisseurs**. Sous la liste des fournisseurs connectés
(vide la première fois) se trouve le catalogue **Fournisseurs disponibles** : OpenAI,
Anthropic, Perplexity, DeepSeek, Mistral et fal.ai, un par ligne avec son logo.

[CAPTURA: img/proveedores_fr.png — onglet Fournisseurs avec un fournisseur connecté]

Pour en connecter un :

1. Cliquez sur l'icône **Obtenir une clé** : elle ouvre le site du fournisseur pour créer
   votre clé API (dans un autre onglet).
2. Collez la clé dans le champ **Clé API** de sa ligne et cliquez sur **Connecter**.
3. À ce moment, AI-Bridge **valide la clé en direct** auprès du fournisseur et récupère sa
   liste réelle de modèles. Si la clé est incorrecte, vous voyez l'erreur du fournisseur
   et rien n'est enregistré.

Si la connexion réussit, vous voyez *« Connecté à &lt;fournisseur&gt; : N modèles
importés, M prêts à l'emploi »* suivis d'un avis bien visible : **« Vérifie les modèles
et désactive ceux que tu ne vas pas utiliser »**, avec un lien direct vers la table des
modèles. Il est normal qu'un fournisseur renvoie des centaines de modèles : ceux des
tâches qu'AI-Bridge sait servir (génération de texte, embeddings, génération d'images)
arrivent **actifs**, et le reste reste masqué jusqu'à ce que vous décidiez le contraire
(voir [gérer les modèles](#sec-1-06)).

Si la clé a été enregistrée mais que la liste des modèles n'a pas pu être récupérée (un
souci réseau, par exemple), pas de panique : ouvrez la fiche du fournisseur et cliquez
sur **Resynchroniser les modèles**.

> Vous gérez plusieurs entreprises (entités) dans votre Dolibarr ? Chaque entreprise
> connecte ses propres clés et a ses propres modèles et préférences : changez
> d'entreprise et configurez la sienne.

<a id="sec-1-04"></a>

## Fournisseurs personnalisés et auto-hébergés (Ollama, LM Studio, vLLM, OpenRouter…)

> **Périmètre** : onglet Fournisseurs → formulaire Fournisseur personnalisé (admin/config.php).

Vous voulez que les données de votre entreprise **ne sortent jamais de votre serveur** ?
Ou vous utilisez un fournisseur qui n'est pas dans le catalogue ? La section
**Fournisseur personnalisé** de l'onglet **Fournisseurs** connecte tout endpoint
compatible avec les deux protocoles standards de l'industrie :

- **Compatible OpenAI** (le plus courant) : Ollama (`http://localhost:11434/v1`), LM
  Studio, vLLM, OpenRouter et presque tout service auto-hébergé moderne.
- **Compatible Anthropic** : serveurs qui reproduisent l'API de messages d'Anthropic.

On ne demande que trois choses : un **libellé** pour l'identifier, le **protocole** et
l'**URL de base** (elle doit commencer par `http://` ou `https://`). La clé API va à part,
dans le même formulaire ; si votre serveur local n'exige pas de clé, mettez une valeur
quelconque.

[CAPTURA: img/proveedor-custom_fr.png — formulaire Fournisseur personnalisé]

Avantages d'un serveur local :

- **Confidentialité absolue** : les prompts et les données de vos clients ne quittent
  jamais votre entreprise.
- **Coût nul par appel** : pas de facture de tokens.
- **Les mêmes verbes pour vos modules** : pour Assistants, TicketPlus ou AI Writer, peu
  importe que GPT, Mistral ou l'Ollama du bureau soit derrière — le panneau décide qui
  répond.

> Note technique : le catalogue est ouvert — un « fournisseur » pour AI-Bridge, ce sont
> des données (protocole + URL + clé), pas du code. C'est pourquoi un nouveau endpoint ne
> demande presque jamais de mise à jour du module : deux protocoles servent tous les
> fournisseurs du monde.

<a id="sec-1-05"></a>

## Vous aviez déjà des clés API dans d'autres modules ? Elles arrivent toutes seules

> **Périmètre** : onglet Fournisseurs → encadré Importer les clés API d'autres modules (admin/config.php).

Si votre installation utilise déjà des modules IA —Assistants, AI Writer ou TicketPlus—
et qu'ils stockaient leurs propres clés API, inutile de tout reconfigurer : **chaque
module migre ses clés vers AI-Bridge par lui-même**, une seule fois par entreprise et de
façon non destructive, dès qu'il détecte AI-Bridge installé (quand le module est activé
ou mis à jour avec AI-Bridge présent).

Pressé de les avoir connectées tout de suite (par exemple, si vous avez installé
AI-Bridge après coup) ? Quand l'un de ces modules a une clé de fournisseur enregistrée
dont le fournisseur n'est pas encore connecté ici, AI-Bridge affiche en bas de l'onglet
**Fournisseurs** l'encadré **« Importer les clés API d'autres modules »** : une ligne par
clé —avec la clé masquée— et le bouton *Importer la clé* qui la connecte **en un clic**,
avec le même résultat et la même garantie : les constantes d'origine de ces modules ne
sont **jamais modifiées**, seulement lues.

[CAPTURA: img/import-keys_fr.png — l'encadré « Importer les clés API d'autres modules »]

Vous ne le voyez pas dans votre installation ? Ce n'est pas une anomalie : l'encadré
**ne s'affiche que tant qu'il y a des clés en attente d'importation**. Dès que vous les
importez —ou connectez ces fournisseurs par la voie normale— il se vide et disparaît :
c'est pourquoi beaucoup d'installations ne l'ont jamais vu.

<a id="sec-1-06"></a>

## Gérer les modèles de chaque fournisseur

> **Périmètre** : fiche d'un fournisseur (onglet Fournisseurs → nom du fournisseur ; admin/provider.php).

La fiche d'un fournisseur est son centre de commande : liste de modèles, capacités, logo
et opérations de maintenance. La table peut être longue (un fournisseur peut proposer des
centaines de modèles) et est pensée pour se ranger en quelques gestes.

[CAPTURA: img/proveedor-ficha_fr.png — fiche d'un fournisseur : modèles et capacités]

### Utilisable et Visible

Chaque modèle a deux interrupteurs :

- **Utilisable** : marque les modèles qui peuvent répondre — c'est ce que voient les
  modules et ce que consulte le « (automatique) » des [Modèles par défaut](#sec-1-07). La
  coche maître de l'en-tête bascule toute la colonne d'un coup.
- **Visible** : contrôle seulement quels modèles s'affichent sur CETTE fiche (pratique
  pour mettre hors de vue ce que vous savez ne pas utiliser, sans toucher au reste).

À la connexion d'un fournisseur, les modèles des tâches qu'AI-Bridge sait servir (texte,
embeddings, images) arrivent actifs, et les familles qui ne correspondent à aucune tâche
(voix, « other »…) arrivent masqués : le lien **« Afficher N modèles masqués »** les
ramène à la vue si l'un vous intéresse.

### Activer ou masquer en bloc

Le bloc **« Activer ou masquer tous les modèles d'un type »** applique une action (*Tout
activer* / *Tout masquer*) à tous les modèles d'un type choisi, d'un coup. Pensé pour deux
moments : annuler une activation massive dont vous vous repentez, et remettre de l'ordre
dans de grandes installations sans cocher des cases une à une. Désactiver ce que vous
n'utilisez pas laisse les sélecteurs des modules propres et évite les surprises.

### Capacités de chaque modèle

Les indicateurs modifiables par modèle — **Vision** (accepte les images),
**Raisonnement**, **Recherche web** et **Sortie max.** — se déduisent automatiquement du
nom du modèle et peuvent être corrigés à la main. Qui propose le choix du modèle dans sa
configuration utilise ces indicateurs pour filtrer (par exemple, un chatbot avec images
ne proposera que des modèles avec vision).

### Maintenance de la fiche

- **Resynchroniser les modèles** : récupère la liste actuelle du fournisseur. Conserve vos
  décisions (utilisable/visible/capacités) pour les modèles qui existent encore et
  supprime ceux que le fournisseur ne propose plus.
- **Logo du fournisseur** : téléverser, remplacer ou retirer (PNG ou SVG sans scripts,
  max 100 Ko ; stocké en base de données, pas comme fichier).
- **Changer la clé API** : si vous rotez la clé chez le fournisseur, changez-la ici —
  revalidation en direct et resynchronisation des modèles.
- **Supprimer** le fournisseur : seulement depuis la fiche et avec confirmation (supprime
  fournisseur, modèles et clé stockée). Il n'y a délibérément pas de bouton de suppression
  dans les listes : la suppression est une opération rare et délibérée qui mérite un arrêt
  sur la fiche.

<a id="sec-1-07"></a>

## Modèles par défaut : qui répond à chaque tâche

> **Périmètre** : onglet Modèles par défaut (admin/defaults.php) ; consts par entité
> `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}`.

L'onglet **Modèles par défaut** répond à une question simple : quand un module demande
« texte », « images » ou « embeddings » sans choisir de fournisseur, qui répond ?

| Tâche IA | Utilisée pour |
|---|---|
| **Génération de texte** | Résumés, traductions, chatbots, classification… |
| **Génération d'images** | Illustrations et icônes (via le fournisseur d'images connecté) |
| **Embeddings de texte** | Recherche sémantique et RAG (TicketPlus, par exemple) |

Pour chaque tâche, vous choisissez **fournisseur + modèle**, ou laissez **(automatique)** :
répond le premier fournisseur actif avec un modèle utilisable de ce type (pour les images,
seuls les fournisseurs d'images sont pris en compte). Si vous changez d'avis plus tard,
vous le changez ici — aucun module ne reste collé au choix d'hier.

La ligne **« En cours d'utilisation »** vous dit ce qui répondrait AUJOURD'HUI sans
appeler l'API : « valeur par défaut définie ici » (votre choix) ou « premier fournisseur
disponible » (l'automatique en marche). Et si un modèle fixé disparaît chez le
fournisseur, l'automatique prend le relais sans drame : il n'y a jamais d'erreur pour un
défaut périmé.

Une tâche sans rien de disponible ? La table elle-même vous prévient (« Rien encore de
disponible pour cette tâche ») et renvoie vers les fiches des fournisseurs actifs pour
activer au moins un modèle de ce type ([gérer les modèles](#sec-1-06)).

> C'est le cœur de l'expérience sans configuration : les modules « qui ne veulent pas
> gérer de fournisseurs » appellent sans préciser et reçoivent le défaut de chaque tâche.
> Si vous voulez contrôler le coût ou la qualité, cet onglet est votre levier — ce que
> vous fixez ici, tous les modules l'héritent. (La vue du développeur est dans la PARTIE 2.)

<a id="sec-1-08"></a>

## Tester la connexion : le Testeur

> **Périmètre** : onglet Testeur (admin/tester.php).

Le Testeur est votre banc d'essai : il envoie un prompt réel et affiche la réponse, en
empruntant EXACTEMENT le même chemin que vos modules (la façade d'AI-Bridge). Si le
Testeur répond bien, les fonctions IA d'Assistants, TicketPlus ou AI Writer le feront
aussi.

[CAPTURA: img/tester_fr.png — onglet Testeur avec un test effectué]

- **Fournisseur et Modèle** : deux listes dépendantes (choisir un fournisseur filtre la
  liste de modèles à la volée, sans recharger la page) avec seulement des modèles
  utilisables. À l'ouverture, il est préchargé avec le modèle par défaut de Génération de
  texte ([Modèles par défaut](#sec-1-07)).
- **Message système** (facultatif) et **Prompt** (obligatoire) : la question.
- **Tokens max.** et **Température** (facultatifs) : rappelez-vous que tokens max est une
  taille indicative, pas une coupe dure ([pourquoi](#sec-1-11)).
- **Envoyer** affiche le **Résultat** et la consommation de tokens de l'appel.

Les tests sont enregistrés dans [Appels API](#sec-1-09) sous le module consommateur
« **aibridge-tester** » : ainsi vous distinguez vos expériences de l'usage réel des
modules.

Utilisez-le après avoir connecté un nouveau fournisseur, après avoir changé le modèle par
défaut, ou quand un module vous dit « IA non disponible » : cela sépare si le problème est
dans AI-Bridge (ça échoue ici aussi) ou dans le module consommateur (ça marche ici).

<a id="sec-1-09"></a>

## Surveiller l'utilisation : Appels API

> **Périmètre** : onglet Appels API (admin/calls.php) ; table `llx_aibridge_calls` par entité.

Chaque appel que fait n'importe quel module à un fournisseur d'IA est enregistré ici :
votre compteur et votre audit dans une seule table.

[CAPTURA: img/calls_fr.png — onglet Appels API avec des enregistrements]

- **Qui et d'où** : date, **utilisateur** et **module consommateur** de chaque appel.
- **Quoi et combien** : fournisseur, modèle, **tokens** d'entrée et de sortie, et durée en
  ms (les appels de plus de 30 secondes sont surlignés en jaune).
- **Comment ça s'est terminé** : la colonne **Motif de fin** — terminé normalement
  (`stop`), réponse **coupée** par le budget de sortie (`length` / `max_tokens`, surlignée
  pour la repérer d'un coup d'œil) ou le modèle a demandé à exécuter un outil
  (`tool_calls`).

Les colonnes sont triables : en deux clics vous savez quel utilisateur ou quel module
consomme le plus de tokens, et si des réponses arrivent coupées.

### Vider les enregistrements plus anciens

Le journal grandit avec l'usage et vous le gouvernez avec une seule opération :
**« Vider les enregistrements plus anciens »** vous laisse choisir la période à conserver
(dernière semaine … 12 derniers mois), demande une confirmation, supprime ce qui est plus
vieux et **le fixe comme rétention automatique** (« Rétention automatique actuelle : N
jours »). À partir de là, le nettoyage se maintient tout seul, sans tâche planifiée : de
temps en temps, quand un appel s'enregistre, les enregistrements périmés sont purgés.

<a id="sec-1-10"></a>

## Rester à jour

> **Périmètre** : onglet Journal des modifications (admin/changelog.php) + alerte de mise à
> jour (config.php et liste des modules).

AI-Bridge vous prévient tout seul quand il y a une nouvelle version, avec deux signaux :

- **Badge dans la liste des modules** et **alerte dans la configuration** : « Des mises à
  jour sont disponibles pour ce module ».
- L'onglet **Journal des modifications** interroge TOUJOURS le serveur de releases : vous y
  voyez les nouveautés de la dernière version publiée avec **votre version installée
  marquée en rouge**, et le lien vers la page officielle
  [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases).

Mettre à jour, c'est le même geste qu'installer ([Installer le module](#sec-1-02)) :
télécharger le nouveau ZIP depuis Releases et le téléverser. La configuration
(fournisseurs, clés, modèles, modèles par défaut) et l'historique des appels sont
conservés.

> Conseil : jetez un œil au journal des modifications avant de mettre à jour — chaque
> version raconte en langage clair ce qu'elle améliore ou corrige.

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

# PARTIE 2 — L'utiliser depuis votre module (pour les développeurs)

Si vous développez (ou adaptez) un module Dolibarr avec des fonctions IA, AI-Bridge vous
donne le chat, les embeddings, les images et le raisonnement avec N'IMPORTE QUEL
fournisseur connecté par l'administrateur —OpenAI, Anthropic, Mistral, DeepSeek,
Perplexity, fal.ai ou un serveur local— sans écrire un seul client HTTP, sans toucher aux
clés API et sans vous marier avec un fournisseur.

Quelques lignes de code et une décision : ce que fait votre module quand l'IA n'est pas
disponible. Cette partie est la porte d'entrée ; le contrat technique complet se trouve
dans [`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) à la racine du dépôt
du module (écrit pour les humains et les agents IA).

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

<a id="sec-2-02"></a>

## Comment ça marche en 2 minutes

Votre module ne connaît que **la façade** : la classe `AIBridge` (fichier
`class/AIBridge.class.php`), qui est la SEULE API publique du module et la seule avec une
garantie de stabilité (semver). Tout le reste du module est interne et peut changer sans
préavis.

Trois idées et vous êtes dedans :

1. **Vous demandez des tâches, pas des fournisseurs.** Les verbes sont `chat()` (texte :
   résumer, traduire, classer, répondre avec un contexte RAG…), `embed()` (vecteurs pour
   la similarité/RAG) et `image()` (génération d'images avec fal.ai). Le fournisseur est
   l'affaire de l'administrateur.
2. **L'administrateur décide qui répond.** Dans l'onglet *Modèles par défaut* (PARTIE 1,
   [sec-1-07](#sec-1-07)), il fixe un modèle par tâche ; votre module appelle sans
   préciser de fournisseur et tout marche. L'utilitaire `defaultModel('chat')` vous dit
   AVANT d'appeler ce qui répondrait (ou si l'IA est disponible, pour masquer vos
   fonctions avec élégance).
3. **Il n'y a jamais d'exceptions.** Tout appel renvoie un tableau ; en cas d'échec
   `ok=false` et une `error` lisible. Votre module décide de sa dégradation (masquer la
   fonction IA, afficher un avis, continuer sans IA…).

Détails qui comptent : tout est **par entreprise** (entité) — chacune a ses propres clés
et défauts ; chaque appel est **télémétré** avec l'étiquette de votre module (paramètre
`consumer` — envoyez-le TOUJOURS) ; et les appels sont **synchrones** (pas de streaming).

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

<a id="sec-2-04"></a>

## Les 3 styles d'intégration (choisissez-en UN)

| Style | Votre module dit | Quand l'utiliser |
|---|---|---|
| **Zéro-configuration** (recommandé par défaut) | « Traduis/résume/génère avec ce que l'administrateur a configuré » | La plupart des cas : sans UI de configuration, sans connaître les fournisseurs |
| Picker de modèles | « Que l'administrateur choisisse fournisseur+modèle POUR CETTE fonction de mon module » | Fonctions avec choix par fonction (chatbots, rédacteurs) : `models()` vous donne la liste avec capacités et prix |
| Fournisseur explicite | « Appelle exactement ce fournisseur » | Rare : logique liée à la capacité d'un vendeur précis |

Les trois cohabitent bien : un module peut être zéro-configuration pour les résumés et
proposer un picker dans son chatbot. Les exemples de chaque style sont dans INTEGRATION.md
(§3, §5).

<a id="sec-2-05"></a>

## Ce qu'il y a en plus (et où le lire)

Résumé des capacités avancées de la façade. Le détail avec des exemples prêts à copier se
trouve dans [INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge) — ce guide ne le
duplique pas, pour qu'ils ne se désynchronisent jamais.

- **Multimodal / vision** — les images dans les messages sont acceptées dans tout format
  connu (base64, data-URI, `image_url`) et le connecteur les traduit au dialecte du
  fournisseur : votre module ne sait jamais quel protocole il y a derrière. (§4.1)
- **Tool-calling** — aller-retour complet et normalisé : la réponse apporte `tool_calls`
  (`id`, `name`, `args` déjà décodés), votre module exécute ses outils et renvoie
  l'historique étendu. Déclarez vos fonctions au format universel d'OpenAI et elles
  marchent contre n'importe quel fournisseur — le connecteur Anthropic les traduit dans
  son dialecte. (§4.1)
- **Embeddings en lot + math de similarité** — `embed()` accepte un tableau de textes et
  renvoie les vecteurs dans l'ordre ; `emb_similarity()` et `emb_most_similar()` sont les
  deux primitives que tout RAG demande (cosinus par défaut, top-N), calculées localement :
  sans réseau ni base de données. Le chunking et la persistance restent les vôtres.
  (§4.2–4.3)
- **Génération d'images** — `image()` avec le plugin fal.ai : renvoie URL, dimensions et
  seed ; téléchargez le fichier si vous voulez le garder. (§4.4)
- **Pickers de modèles** — `models('conversation')` (aussi `'embeddings'`,
  `'image-gen'`) renvoie fournisseur, libellé, modèle, indicateurs de capacité (vision,
  raisonnement, recherche web) et prix best-effort, pour construire votre propre UI de
  choix. (§5)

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

<a id="sec-2-07"></a>

## Le contrat complet (source unique)

Le guide ne duplique PAS le contrat technique : la source unique est
[INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge), à la racine du dépôt du
module (si vous l'avez installé, aussi dans `htdocs/custom/aibridge/INTEGRATION.md`).
Il est écrit pour les humains **et les agents IA** — si votre développement est assisté,
donnez le fichier à votre agent tel quel.

Ce qu'INTEGRATION.md garantit et que ce guide ne fait que pointer :

- **Semver seulement sur la façade** `AIBridge` : les méthodes publiques ne changent pas
  de forme sans bump majeur ; tout le reste est interne.
- **Jamais d'exceptions** : tout appel renvoie un tableau ; l'échec est `{ok:false, error}`.
- **Tout appel est télémétré** avec votre étiquette `consumer` : l'administrateur voit le
  coût et la latence par module.
- **Configuration par entreprise** (entité) et appels **synchrones** (pas de streaming).
- Fonctionne pareil depuis `htdocs/module/` et `htdocs/custom/module/`.

