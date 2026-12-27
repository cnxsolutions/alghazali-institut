# Site de l'Institut Imam Malik

Site vitrine WordPress : il montre les cours publiés dans Madrasapp et mène à l'inscription. Cadrage : `docs/cadrage.md`.
Apparence : `docs/design.md`. Où on en est : `docs/suivi.md`. Mise en ligne : `docs/deploiement.md`.

## Commandes

- Installer les outils de test : `composer install`
- Vérifier avant de pousser, comme la CI : `composer test && composer style`
- Voir le nouveau site en local, avec des cours d'exemple : `php tools/apercu-local.php al-ghazzali-institut.test`
  (`--ancien` pour revenir en arrière), puis `php tests/nouveau-site.php al-ghazzali-institut.test`
- Tester la bascule et le retour, sur l'ancien site : `php tests/bascule.php al-ghazzali-institut.test`

## Où est quoi

- `wp-content/plugins/institut-imam-malik` : cours, réglages. `src/Domain` ne connaît pas WordPress et porte toutes les règles.
- `wp-content/themes/imam-malik` : affichage seul, une feuille de style, aucun JavaScript.
- `al-ghazzali` et `al-ghazzali-institut` : l'ancien site, en ligne jusqu'à la bascule. Ne plus y ajouter de fonction.
- `tools/Bascule.php` : ouvre le nouveau site et remet l'ancien, sur le poste comme en production (`docs/deploiement.md`).

## Invariants

- Une page n'interroge jamais Madrasapp : elle lit la copie locale (`Courses`), que `Madrasapp` remplit toutes les 5 minutes.
- La copie n'est remplacée que par une réponse complète et lisible.
- Tout texte reçu est échappé à l'affichage (`tests/nouveau-site.php`, « balises reçues »).
- Un prix absent ne s'affiche pas : il ne veut pas dire « gratuit » (`tests/unit/CourseTest.php`).
- Aucune matière n'est écrite dans le code (`tests/unit/CatalogueTest.php`).
- Aucun texte religieux publié sans relecture de l'institut.
- Le crédit de la photo reste au pied de l'accueil : sa licence l'exige.

## Livraison

Branche `feat/L<n>-<sujet>` → PR → CI verte → squash merge. **Un merge sur `main` met en ligne** : il n'y a pas de serveur de test.
Le dépôt est public : ni adresse de serveur, ni secret, ni donnée de l'institut non publiée.

## Pièges

- `.gitignore` et `.dockerignore` sont des listes blanches : un nouveau dossier est invisible tant qu'il n'y est pas ajouté.
- Dans `style.css`, le raccourci `font` remet les chiffres elzéviriens : `font-variant-numeric` vient après.
