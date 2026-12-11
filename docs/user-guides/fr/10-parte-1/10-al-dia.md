<a id="sec-1-10"></a>

## Rester à jour

> **Périmètre** : onglet Journal des modifications (admin/changelog.php) + alerte de mise à
> jour (config.php et liste des modules).

AI-Bridge vous prévient tout seul quand il y a une nouvelle version, avec deux signaux :

- **Badge dans la liste des modules** et **alerte dans la configuration** : « Des mises à
  jour sont disponibles pour ce module ».
- L'onglet **Journal des modifications** interroge TOUJOURS le serveur de releases : vous y
  voyez les nouveautés de la dernière version publiée avec **votre version installée
  marquée en rouge**, et le lien vers la page officielle
  [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases).

Mettre à jour, c'est le même geste qu'installer ([Installer le module](#sec-1-02)) :
télécharger le nouveau ZIP depuis Releases et le téléverser. La configuration
(fournisseurs, clés, modèles, modèles par défaut) et l'historique des appels sont
conservés.

> Conseil : jetez un œil au journal des modifications avant de mettre à jour — chaque
> version raconte en langage clair ce qu'elle améliore ou corrige.
