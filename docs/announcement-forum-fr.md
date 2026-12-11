# Annonce forum — FR (forum officiel Dolibarr, board francophone « Modules tiers »)

> Borrador para que Sergi pegue (10-dic-2026). Único enlace del hilo: GitHub.
> Los 3 módulos consumidores se citan POR NOMBRE, sin enlaces comerciales (decisión anti-moderadores).
> TÍTULO FIJO (convención de Sergi, siempre igual en sus anuncios): **My new module/tool: AI Bridge**
> Redactado nativo (no traducción): apóstrofes, perífrasis y registro técnico-francés reales.

## Sujet

**My new module/tool: AI Bridge**

## Corps

Bonjour à tous,

Depuis quelques mois, j'extrais toute la plomberie IA de mes propres modules pour la regrouper dans une brique partagée, et je viens de la packager comme module indépendant et gratuit : **AI-Bridge** (GPL-3).

L'idée est simple : **les clés API, les fournisseurs et les modèles se configurent UNE fois dans un panneau d'administration, et chaque module qui utilise l'IA demande des tâches** (« chat », « embed », « image ») au lieu de parler lui-même aux fournisseurs.

**Côté administration**

- Les fournisseurs sont des données, pas du code : presets pour OpenAI, Anthropic, Perplexity, DeepSeek, Mistral et fal.ai, plus une entrée « Fournisseur personnalisé » pour tout endpoint compatible OpenAI ou Anthropic (Ollama, LM Studio, vLLM, OpenRouter... — l'IA peut même tourner 100 % en local)
- Clés API chiffrées par entité (convention `_KEY` de Dolibarr), validation de la clé en direct à la connexion, liste de modèles autodétectée depuis le fournisseur
- Un modèle par défaut par tâche (texte / images / embeddings) : les modules demandent « chat » sans savoir qui répond
- Chaque appel IA est journalisé (module, utilisateur, tokens, latence, motif de fin) avec rétention automatique
- Compatible Dolibarr 15–24, PHP 7.4+ (appels synchrones — pas de streaming pour l'instant)

**Pour les développeurs de modules** (c'est là que ça devient intéressant)

- Une façade, trois verbes : `AIBridge::chat()`, `embed()`, `image()` — réponses normalisées, jamais d'exceptions, semver sur la façade
- **Tool-calling avec aller-retour normalisé** : déclarez vos outils au format universel d'OpenAI et ils marchent contre N'IMPORTE QUEL fournisseur (le connecteur Anthropic les traduit). C'est ce qui alimente les flux agentiques (outils qui lisent les données Dolibarr) de mon module Assistants
- Multimodal (images dans les messages) traduit au dialecte du fournisseur par le connecteur
- Embeddings en lot + math de similarité locale (`emb_similarity()` / `emb_most_similar()`), pour que chaque module RAG ne réinvente pas le cosinus
- Sélecteurs de modèles avec indicateurs de capacité (vision / raisonnement / recherche web) et modèles par défaut par tâche
- Un contrat documenté (INTEGRATION.md, écrit pour les humains ET les agents IA) + un testeur d'API intégré à l'administration

**Qui l'utilise aujourd'hui** : mes modules — Assistants, TicketPlus (chatbots du helpdesk public et RAG) et AI Writer. C'est gratuit, et je serais ravi que d'autres auteurs de modules l'utilisent — ou me disent simplement ce qui manque à la façade.

Code, téléchargement et doc : https://github.com/caos30/dolibarr-aibridge (l'onglet Releases contient le ZIP installable ; INTEGRATION.md est le contrat développeur)

Retours, issues et PR bienvenues sur GitHub. Et si vous ajoutez une fonction IA à votre module, je vous aiderai volontiers à la brancher sur AI-Bridge.
