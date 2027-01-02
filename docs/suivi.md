# Suivi

Mis à jour le 02/01/2027.

**En cours** : ouverture du nouveau site, branche `feat/L3-ouvrir-sans-cours`. Il est sur le serveur, fermé : le public voit toujours
l'ancien, à l'ancienne adresse.
**Prochaine action** : réunir les derniers faits légaux, puis `basculer.php essai` et `basculer` (`docs/deploiement.md`).
**Bloqué par** : adresse et téléphone de l'éditeur ; zone Cloudflare de `institut-imam-malik.com`, dont dépend l'e-mail de contact.

| Lot | État | Vérifié par |
| --- | --- | --- |
| L0 | fusionné, PR n° 4 | `composer test`, `tests/nouveau-site.php` |
| L1 | fusionné, PR n° 5 | `tests/nouveau-site.php`, partie « Lecture dans Madrasapp » |
| L2 | fusionné, PR n° 6 | `tests/nouveau-site.php`, parties « Réglages » et « Pages de texte » |
| L3 | fusionné, PR n° 7 | `tests/bascule.php` |
| L4 | après quelques semaines en ligne | |

## Mesures de L0 (six cours d'exemple, 375 × 812)

Accueil 3,9 écrans, fiche 1,5. Aucun débordement de 320 à 1920 px. Aucun fichier JavaScript. Contraste le plus faible : 5,84:1.

## Vérification de L1 (27/12/2026)

Trois réponses produites par le code de Madrasapp en production, données au site : deux cours cochés apparaissent avec leurs
groupes, leurs places et leur matière ; après deux inscriptions, « Complet » ; un cours décoché disparaît. Reste à faire avec le vrai
institut, une fois son identifiant connu.

## Mesures de L3 (27/12/2026)

Lighthouse mobile, sur le poste : accueil 98 en performance, fiche 99 ; accessibilité, bonnes pratiques et référencement à 100 sur les
deux. Les 18 anciennes adresses du contenu de départ mènent à une page qui répond 200. Après un retour à l'ancien site, contenus et
réglages sont identiques à l'octet près.

« Ghazali » ne reste que dans le nom de domaine, qui change juste après l'ouverture (`docs/deploiement.md`).
