<a id="sec-2-02"></a>

## Comment ça marche en 2 minutes

Votre module ne connaît que **la façade** : la classe `AIBridge` (fichier
`class/AIBridge.class.php`), qui est la SEULE API publique du module et la seule avec une
garantie de stabilité (semver). Tout le reste du module est interne et peut changer sans
préavis.

Trois idées et vous êtes dedans :

1. **Vous demandez des tâches, pas des fournisseurs.** Les verbes sont `chat()` (texte :
   résumer, traduire, classer, répondre avec un contexte RAG…), `embed()` (vecteurs pour
   la similarité/RAG) et `image()` (génération d'images avec fal.ai). Le fournisseur est
   l'affaire de l'administrateur.
2. **L'administrateur décide qui répond.** Dans l'onglet *Modèles par défaut* (PARTIE 1,
   [sec-1-07](#sec-1-07)), il fixe un modèle par tâche ; votre module appelle sans
   préciser de fournisseur et tout marche. L'utilitaire `defaultModel('chat')` vous dit
   AVANT d'appeler ce qui répondrait (ou si l'IA est disponible, pour masquer vos
   fonctions avec élégance).
3. **Il n'y a jamais d'exceptions.** Tout appel renvoie un tableau ; en cas d'échec
   `ok=false` et une `error` lisible. Votre module décide de sa dégradation (masquer la
   fonction IA, afficher un avis, continuer sans IA…).

Détails qui comptent : tout est **par entreprise** (entité) — chacune a ses propres clés
et défauts ; chaque appel est **télémétré** avec l'étiquette de votre module (paramètre
`consumer` — envoyez-le TOUJOURS) ; et les appels sont **synchrones** (pas de streaming).
