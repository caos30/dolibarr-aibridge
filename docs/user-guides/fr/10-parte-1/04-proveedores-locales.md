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
