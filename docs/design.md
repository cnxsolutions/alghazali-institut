# Design : Institut Imam Malik

La maquette validée le 27/12/2026 est devenue le thème `imam-malik`. Pour le voir en local : `php tools/apercu-local.php <hôte>`.

## Direction

Sobre, lisible, fait main. Le vert et l'or du site actuel sont gardés (demandé le 27/12/2026). L'accueil s'ouvre sur une vraie
photo d'une mosquée du Maroc, et le nom arabe de l'institut s'écrit dans son ciel. Le reste se lit comme la table des matières
d'un livre.

Le luxe vient de la photo, de la typographie, de l'espace et de la précision, pas des effets.

**On évite** : dégradés, ombres, coins arrondis, cartes, pastilles, icônes décoratives, petits titres en capitales espacées, mot du
titre en italique coloré, motifs géométriques en fond, voile sombre sur la photo, fausses interfaces, chiffres clés, tout mouvement.

## Jetons

| Rôle | Valeur | Usage |
| --- | --- | --- |
| Ivoire | `#FCFAF6` | fond de toutes les pages |
| Vert nuit | `#0F2A2C` | en-tête, bandeau de l'accueil, pied de page, nom arabe sur la photo |
| Vert | `#0E5B4D` | liens et boutons |
| Or | `#C99A3B` | bouton de l'accueil, « S'inscrire » de l'en-tête, filets sous la photo ; toujours sur le vert nuit |
| Or sombre | `#7F5C1D` | nom des matières ; l'or clair serait illisible sur l'ivoire |
| Encre | `#1D2B2C` | texte, titres, filets forts |
| Encre légère | `#55625F` | public et niveau d'un cours |
| Filet | `#E6DDCC` | séparation entre deux cours |

Ces valeurs viennent du `theme.json` actuel, sans changement.

- **Alegreya** (titres et texte) : dessinée pour les livres, ses formes gardent la trace de la plume.
- **Alegreya Sans** (horaires, places, liens d'en-tête, boutons) : même famille, plus nette pour les informations à comparer.
- **Amiri** (nom arabe de l'institut, seules ses lettres sont dans le fichier) : fondée sur les caractères de l'imprimerie de Boulaq, au Caire. À remplacer par une vraie calligraphie si
  l'institut en fait faire une.
- Texte courant à 20 px, jamais moins de 18 px. Lignes de 70 signes au plus.
- Boutons à angles droits, au moins 48 px de haut.

## Photo d'ouverture

Minaret de la mosquée Bou Jeloud, médina de Fès, au matin. Auteur : Max Dawncat, licence CC BY 2.0
([page d'origine](https://commons.wikimedia.org/wiki/File:2018-12-27_12-28-20_IMG_7912_(32038369697).jpg)).

- La licence permet l'usage et le recadrage, à condition de citer l'auteur, la licence et la modification : la ligne du pied de page
  est **obligatoire** tant que cette photo est utilisée.
- Deux cadrages : large pour ordinateur, presque carré pour téléphone. Le minaret reste entier dans les deux.
- AVIF, 200 Ko et 80 Ko au plus (170 et 63 aujourd'hui), chargée en priorité, avec un JPEG pour les vieux téléphones.
- Écartées : la mosquée Hassan II, dont l'architecture récente reste protégée par le droit d'auteur, et Moulay Idriss, dont les
  toits verts au premier plan sont ceux d'un mausolée.

## Composants

| Besoin | Composant | États |
| --- | --- | --- |
| Se repérer | en-tête : nom et quatre liens, sur deux lignes au téléphone | lien « S'inscrire » en or |
| Annoncer l'institut | photo, puis bandeau vert avec le titre et le bouton, sur l'accueil seulement | aucun |
| Choisir un cours | ligne de cours : nom, public et niveau, horaires, places | places restantes, « Complet », sans horaire, sans places |
| Comparer les horaires | tableau groupe, jour, heure | un seul groupe : la colonne disparaît |
| Agir | bouton vert, doré sur le bandeau de l'accueil, un seul par section | survol, focus clavier |

## Écrans

| Écran | But | Action principale | Vide ou erreur | Téléphone |
| --- | --- | --- | --- | --- |
| Accueil | trouver un cours | voir les cours | aucun cours : phrase et contact | tout sur une colonne, 4 écrans au plus |
| Fiche d'un cours | décider | s'inscrire à ce cours | cours retiré : page 404 qui mène aux cours | 2 écrans au plus |
| L'institut | savoir qui enseigne et comment | voir les cours | sans objet | une colonne de texte |

## Écriture

Phrases courtes, à la deuxième personne. On dit ce que l'élève saura faire, pas que l'institut est excellent. Aucun texte
religieux sans relecture de l'institut ; ni verset, ni hadith utilisés comme décor.
