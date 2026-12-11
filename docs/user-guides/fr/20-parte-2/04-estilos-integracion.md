<a id="sec-2-04"></a>

## Les 3 styles d'intégration (choisissez-en UN)

| Style | Votre module dit | Quand l'utiliser |
|---|---|---|
| **Zéro-configuration** (recommandé par défaut) | « Traduis/résume/génère avec ce que l'administrateur a configuré » | La plupart des cas : sans UI de configuration, sans connaître les fournisseurs |
| Picker de modèles | « Que l'administrateur choisisse fournisseur+modèle POUR CETTE fonction de mon module » | Fonctions avec choix par fonction (chatbots, rédacteurs) : `models()` vous donne la liste avec capacités et prix |
| Fournisseur explicite | « Appelle exactement ce fournisseur » | Rare : logique liée à la capacité d'un vendeur précis |

Les trois cohabitent bien : un module peut être zéro-configuration pour les résumés et
proposer un picker dans son chatbot. Les exemples de chaque style sont dans INTEGRATION.md
(§3, §5).
