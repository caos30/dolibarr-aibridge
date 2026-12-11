<a id="sec-1-09"></a>

## Surveiller l'utilisation : Appels API

> **Périmètre** : onglet Appels API (admin/calls.php) ; table `llx_aibridge_calls` par entité.

Chaque appel que fait n'importe quel module à un fournisseur d'IA est enregistré ici :
votre compteur et votre audit dans une seule table.

[CAPTURA: img/calls_fr.png — onglet Appels API avec des enregistrements]

- **Qui et d'où** : date, **utilisateur** et **module consommateur** de chaque appel.
- **Quoi et combien** : fournisseur, modèle, **tokens** d'entrée et de sortie, et durée en
  ms (les appels de plus de 30 secondes sont surlignés en jaune).
- **Comment ça s'est terminé** : la colonne **Motif de fin** — terminé normalement
  (`stop`), réponse **coupée** par le budget de sortie (`length` / `max_tokens`, surlignée
  pour la repérer d'un coup d'œil) ou le modèle a demandé à exécuter un outil
  (`tool_calls`).

Les colonnes sont triables : en deux clics vous savez quel utilisateur ou quel module
consomme le plus de tokens, et si des réponses arrivent coupées.

### Vider les enregistrements plus anciens

Le journal grandit avec l'usage et vous le gouvernez avec une seule opération :
**« Vider les enregistrements plus anciens »** vous laisse choisir la période à conserver
(dernière semaine … 12 derniers mois), demande une confirmation, supprime ce qui est plus
vieux et **le fixe comme rétention automatique** (« Rétention automatique actuelle : N
jours »). À partir de là, le nettoyage se maintient tout seul, sans tâche planifiée : de
temps en temps, quand un appel s'enregistre, les enregistrements périmés sont purgés.
