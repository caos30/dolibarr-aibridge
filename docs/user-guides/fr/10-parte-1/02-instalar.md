<a id="sec-1-02"></a>

## Installer le module

> **Périmètre** : liste des modules + installeur externe (avant que les onglets du module n'existent).

1. Téléchargez le ZIP de la dernière version depuis la page officielle
   [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases/latest).
2. Dans Dolibarr, allez dans **Accueil → Configuration → Modules/applications** et
   téléversez le ZIP depuis l'onglet *Déployer un module externe*. Téléversez le fichier
   tel quel : Dolibarr n'accepte que les ZIP dont le nom correspond à
   `module_aibridge-X.Y.Z.zip` — si vous le renommez (par exemple en
   `aibridge-latest.zip`), il sera refusé.
3. De retour dans la liste des modules, cherchez **AI-Bridge** et activez-le.
4. Cliquez sur son bouton **Configurer** : les onglets d'AI-Bridge s'ouvrent
   (*Fournisseurs*, *Testeur*, *Appels API*, *Journal des modifications* et *Modèles par
   défaut*). Tout se gère depuis là.

Étape suivante : [connecter votre premier fournisseur](#sec-1-03).
