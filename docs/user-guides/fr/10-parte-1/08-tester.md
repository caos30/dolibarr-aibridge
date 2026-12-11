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
