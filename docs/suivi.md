# Suivi

Mis à jour le 27/12/2026.

**En cours** : L3, branche `feat/L3-bascule`.
**Prochaine action** : fusionner les PR n° 4, 5, 6, puis celle de L3, dans cet ordre. Le public ne voit aucun changement.
**Bloqué par** : l'ouverture au public attend les éléments du § 5 du cadrage. `basculer.php essai` dit lesquels.

| Lot | État | Vérifié par |
| --- | --- | --- |
| L0 | PR n° 4, CI verte | `composer test`, `tests/nouveau-site.php` |
| L1 | PR n° 5, CI verte | `tests/nouveau-site.php`, partie « Lecture dans Madrasapp » |
| L2 | PR n° 6, CI verte | `tests/nouveau-site.php`, parties « Réglages » et « Pages de texte » |
| L3 | en relecture | `tests/bascule.php` |
| L4 | après quelques semaines en ligne | |

## Mesures de L0 (six cours d'exemple, 375 × 812)

Accueil 3,9 écrans, fiche 1,4. Aucun débordement de 320 à 1920 px. Aucun fichier JavaScript. Contraste le plus faible : 5,84:1.

## Vérification de L1 (27/12/2026)

Trois réponses produites par le code de Madrasapp en production, données au site : deux cours cochés apparaissent avec leurs
groupes, leurs places et leur matière ; après deux inscriptions, « Complet » ; un cours décoché disparaît. Reste à faire avec le vrai
institut, une fois son identifiant connu.

## Mesures de L3 (27/12/2026)

Lighthouse mobile, sur le poste : accueil 98 en performance, fiche 99 ; accessibilité, bonnes pratiques et référencement à 100 sur les
deux. Les 18 anciennes adresses du contenu de départ mènent à une page qui répond 200. Après un retour à l'ancien site, contenus et
réglages sont identiques à l'octet près.

« Ghazali » ne reste que dans le nom de domaine, qui change avec la décision D2.
