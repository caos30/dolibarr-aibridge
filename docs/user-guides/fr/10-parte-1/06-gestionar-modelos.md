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
