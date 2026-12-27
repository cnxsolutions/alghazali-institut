# Suivi

Mis à jour le 27/12/2026.

**En cours** : L2, branche `feat/L2-reglages-pages`.
**Prochaine action** : L3, bascule et redirections.
**Bloqué par** : rien pour le code. Voir le § 5 du cadrage pour ce que l'institut doit fournir avant L3.

| Lot | État | Vérifié par |
| --- | --- | --- |
| L0 | PR n° 4, CI verte | `composer test`, `tests/nouveau-site.php` |
| L1 | PR n° 5, CI verte | `tests/nouveau-site.php`, partie « Lecture dans Madrasapp » |
| L2 | en relecture | `tests/nouveau-site.php`, parties « Réglages » et « Pages de texte » |
| L3 | à faire | |

## Mesures de L0 (six cours d'exemple, 375 × 812)

Accueil 3,9 écrans, fiche 1,4. Aucun débordement de 320 à 1920 px. Aucun fichier JavaScript. Contraste le plus faible : 5,84:1.

## Vérification de L1 (27/12/2026)

Trois réponses produites par le code de Madrasapp en production, données au site : deux cours cochés apparaissent avec leurs
groupes, leurs places et leur matière ; après deux inscriptions, « Complet » ; un cours décoché disparaît. Reste à faire avec le vrai
institut, une fois son identifiant connu.
