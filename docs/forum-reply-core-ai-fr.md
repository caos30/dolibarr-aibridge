# Réponse forum — FR (réponse au commentaire sur le module IA/MCP du core, issue #38356)

> Borrador para que Sergi pegue (12-dic-2026). El comentarista es presumiblemente @sonikf;
> si lo es, añade @ delante al iniciar. Único enlace: GitHub (ya está en el hilo).
> Redactado nativo; mismo posicionamiento que la versión EN.

## Corps

Merci pour le lien !

Oui — nous avions vu l'issue en août et nous suivons le travail IA/MCP du core depuis. Faire entrer un assistant et un serveur MCP dans le core est un vrai morceau de travail, et votre règle des « contributions privacy-orientated » est exactement le bon réflexe. Chapeau à toi et aux contributeurs.

AI-Bridge n'est pas née en ignorant cet effort — elle sort de contraintes différentes :

- **Il nous fallait quelque chose qui tourne en production aujourd'hui, sur les majors que nos clients utilisent réellement.** Nos modules servent des clients Dolistore sur Dolibarr 15 à 24 ; tout ce sur quoi nous standardisons devait couvrir toute cette gamme (PHP 7.4+ compris). La couche assistant/MCP du core, expérimentale en 24 et qui vise la 25, est une belle destination — mais pas encore une base sur laquelle poser sereinement trois modules commerciaux.
- **Nous ne sommes pas partis de zéro.** TicketPlus et Assistants portaient leur propre code IA (chat, embeddings/RAG, génération d'images) depuis environ trois ans de production. AI-Bridge, c'est ce code éprouvé consolidé en une façade partagée — une extraction, pas une réécriture. Ce qui a aussi gardé le risque pour nos utilisateurs existants proche de zéro.
- **Le périmètre est différent, donc les deux peuvent cohabiter.** Le projet du core apporte un serveur MCP et un assistant *dans* Dolibarr ; AI-Bridge est une couche de connectivité pour les *auteurs* de modules : fournisseurs, clés et modèles configurés une fois par entité, et une façade stable (`chat()`, `embed()`, `image()`, tool-calling normalisé) que tout module tiers peut appeler — y compris vers des endpoints 100 % locaux (Ollama, LM Studio, vLLM), ce qui colle bien avec ton exigence de confidentialité.

Cela dit, j'échangerais volontiers : nous avons accumulé pas mal de savoir-faire peu glorieux sur les caprices des fournisseurs (les modèles raisonneurs qui mangent le budget `max_tokens`, le prompt caching d'Anthropic, les réessais dégradés quand un fournisseur refuse un paramètre optionnel...), et une partie pourrait servir à la feuille de route du core. Et si un jour un pont sensé existe entre l'assistant du core et des couches agnostiques du type AI-Bridge, je suis preneur pour explorer la piste.

Encore bravo pour l'intégration au core — c'était le plus dur.
