# PARTIE 2 — L'utiliser depuis votre module (pour les développeurs)

Si vous développez (ou adaptez) un module Dolibarr avec des fonctions IA, AI-Bridge vous
donne le chat, les embeddings, les images et le raisonnement avec N'IMPORTE QUEL
fournisseur connecté par l'administrateur —OpenAI, Anthropic, Mistral, DeepSeek,
Perplexity, fal.ai ou un serveur local— sans écrire un seul client HTTP, sans toucher aux
clés API et sans vous marier avec un fournisseur.

Quelques lignes de code et une décision : ce que fait votre module quand l'IA n'est pas
disponible. Cette partie est la porte d'entrée ; le contrat technique complet se trouve
dans [`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) à la racine du dépôt
du module (écrit pour les humains et les agents IA).
