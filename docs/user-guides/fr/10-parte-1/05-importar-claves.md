<a id="sec-1-05"></a>

## Vous aviez déjà des clés API dans d'autres modules ? Elles arrivent toutes seules

> **Périmètre** : onglet Fournisseurs → section Importer les clés API d'autres modules (admin/config.php).

Si votre installation utilise déjà des modules IA —Assistants, AI Writer ou TicketPlus—
et qu'ils stockaient leurs propres clés API, inutile de tout reconfigurer : **chaque
module migre ses clés vers AI-Bridge par lui-même**, une seule fois par entreprise et de
façon non destructive, dès qu'il détecte AI-Bridge installé (quand le module est activé
ou mis à jour avec AI-Bridge présent).

Pressé de les avoir connectées tout de suite (par exemple, si vous avez installé
AI-Bridge après coup) ? La section **Importer les clés API d'autres modules**, au bas de
l'onglet **Fournisseurs**, détecte ces clés et les connecte **en un clic** par ligne
(bouton *Importer la clé*), avec le même résultat et la même garantie : les constantes
d'origine de ces modules ne sont **jamais modifiées**, seulement lues.
