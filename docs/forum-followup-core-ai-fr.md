# Follow-up forum — FR (post proactivo en el HILO FR de AI-Bridge, sin responder a nadie)

> Borrador para que Sergi pegue (12-dic-2026). Es un post de SEGUIMIENTO en su propio hilo FR:
> anticipa la pregunta «¿por qué no el módulo IA del core?» rindiendo honores al proyecto y
> justificando AI-Bridge. Un enlace añadido: la issue del core (la de ELLOS — generoso y verificable).
> El @sonikf es un crédito público a su autor; quitar si prefiere anonimizar.

## Corps

**Avant que la question ne soit posée 😉 — un mot sur l'IA « native » du cœur de Dolibarr (v24 → v25)**

Je sais que plusieurs d'entre vous travaillent sur — ou suivent de près — le projet IA du cœur : un serveur MCP et un assistant intégrés officiellement à la v24 (expérimental, via `MAIN_FEATURES_LEVEL`), avec l'objectif de mûrir pour la v25. L'issue de référence, ouverte par @sonikf avec un appel à collaboration : https://github.com/Dolibarr/dolibarr/issues/38356

Chapeau à l'équipe et aux contributeurs : faire entrer un assistant et un serveur MCP dans le cœur est un vrai morceau de travail, et la règle des contributions « privacy-orientated » est exactement le bon réflexe. Le projet mérite toute l'attention de la communauté — l'appel à participation (doc, tests, idées, bugs) est le leur, et je le relaie ici volontiers.

Pourquoi AI-Bridge, alors ? Trois raisons très concrètes :

- Nos modules servent des clients Dolistore sur Dolibarr 15 à 24 ; tout ce sur quoi nous standardisons devait couvrir toute cette gamme (PHP 7.4+ compris). La couche du cœur, expérimentale en 24 et qui vise la 25, est une belle destination — mais pas encore une base sur laquelle poser sereinement des modules en production aujourd'hui.
- Nous ne sommes pas partis de zéro : TicketPlus et Assistants portaient leur propre code IA (chat, embeddings/RAG, génération d'images) depuis environ trois ans de production. AI-Bridge, c'est ce code éprouvé consolidé en une façade partagée — une extraction, pas une réécriture.
- Le périmètre est différent : le projet du cœur apporte un serveur MCP et un assistant *dans* Dolibarr ; AI-Bridge est une couche de connectivité pour les *auteurs* de modules — fournisseurs, clés et modèles configurés une fois par entité, façade stable (chat, embed, image, tool-calling normalisé), y compris vers des endpoints 100 % locaux (Ollama, LM Studio, vLLM), ce qui rejoint la priorité de confidentialité du projet du cœur.

Les deux approches cohabitent donc naturellement : celle du cœur pour l'agentique intégrée à Dolibarr quand la v25 la stabilisera ; AI-Bridge dès aujourd'hui, pour brancher des modules tiers sur n'importe quel fournisseur — du cloud au serveur local. Je suis le projet du cœur avec beaucoup d'intérêt, et si un jour un pont sensé existe entre les deux, je serais ravi d'explorer la piste.
