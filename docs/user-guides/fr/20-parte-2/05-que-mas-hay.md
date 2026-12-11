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
