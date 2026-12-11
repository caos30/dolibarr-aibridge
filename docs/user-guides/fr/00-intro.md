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

<!-- TOC -->
