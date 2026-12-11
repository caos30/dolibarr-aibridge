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
