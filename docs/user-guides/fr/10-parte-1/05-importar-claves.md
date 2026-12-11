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
