<a id="sec-2-07"></a>

## Le contrat complet (source unique)

Le guide ne duplique PAS le contrat technique : la source unique est
[INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge), à la racine du dépôt du
module (si vous l'avez installé, aussi dans `htdocs/custom/aibridge/INTEGRATION.md`).
Il est écrit pour les humains **et les agents IA** — si votre développement est assisté,
donnez le fichier à votre agent tel quel.

Ce qu'INTEGRATION.md garantit et que ce guide ne fait que pointer :

- **Semver seulement sur la façade** `AIBridge` : les méthodes publiques ne changent pas
  de forme sans bump majeur ; tout le reste est interne.
- **Jamais d'exceptions** : tout appel renvoie un tableau ; l'échec est `{ok:false, error}`.
- **Tout appel est télémétré** avec votre étiquette `consumer` : l'administrateur voit le
  coût et la latence par module.
- **Configuration par entreprise** (entité) et appels **synchrones** (pas de streaming).
- Fonctionne pareil depuis `htdocs/module/` et `htdocs/custom/module/`.
