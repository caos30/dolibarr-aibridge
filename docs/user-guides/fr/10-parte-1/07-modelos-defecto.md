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
