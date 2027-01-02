# Cadrage : refonte du site de l'Institut Imam Malik

Source qui prévaut : la demande du 27/12/2026, puis la maquette validée ce jour-là, puis ce document.
Référence de l'existant : commit `0497f93`, en ligne sur alghazali-institut.fr.
État : validé le 27/12/2026, les quatre lots se font l'un après l'autre. Avancement : `docs/suivi.md`.

## 1. Le projet en une page

| | |
| --- | --- |
| Objectif | Trouver un cours, comprendre à qui il s'adresse et quand il a lieu, puis s'inscrire |
| Pour qui | Adultes et parents, surtout sur téléphone, parfois peu à l'aise avec le web |
| Nom | Institut Imam Malik (remplace « Al Ghazali Institut ») |
| Matières | Langue arabe, Coran, sciences religieuses, et toute matière ajoutée plus tard dans Madrasapp |
| Cours | Lus dans Madrasapp par son API publique. Rien n'est saisi deux fois |
| Échéance | Non donnée |
| Distribution | Même VPS et même chaîne Docker qu'aujourd'hui |

**Hors périmètre** : espace élève, paiement, formulaire d'inscription (ils sont dans Madrasapp), blog, agenda d'événements,
formulaire de contact. On ne construit donc ni compte, ni base de données propre au site, ni envoi d'e-mail.

### Pourquoi on refait

Mesures du 27/12/2026, sur un écran de téléphone de 390 × 844 :

| | Aujourd'hui | Visé |
| --- | --- | --- |
| Longueur de l'accueil | 16,5 écrans, 969 mots | 4 écrans au plus |
| Longueur d'une fiche de cours | 11 à 14 écrans | 2 écrans au plus |
| Modèles de page | 12 adresses différentes, dont 2 presque vides | 3, plus 2 pages légales |
| Champs et réglages dans l'administration | 62 | 6 |
| Thème et extension | 7 800 lignes | moins de 1 500 |
| Mouvements | compteurs, parallaxe, apparitions, rotation, onglets, filtres | aucun |

## 2. Fonctionnalités

| Id | Fonctionnalité | État | Lot |
| --- | --- | --- | --- |
| `UI-1` | En-tête à quatre liens visibles, sans menu à ouvrir | ❌ | L0 |
| `UI-2` | Accueil : titre, tous les cours, inscription, institut, contact | ❌ | L0 |
| `COURS-1` | Lister les cours, rangés par matière | 🟡 saisis à la main | L0 |
| `COURS-2` | Afficher la fiche d'un cours : texte, horaires, places, inscription | 🟡 trop longue | L0 |
| `API-1` | Lire les cours dans Madrasapp toutes les 5 minutes | ❌ | L1 |
| `API-2` | Garder la dernière bonne copie si Madrasapp ne répond pas | ❌ | L1 |
| `API-3` | Signaler dans la page de santé (`/up`) une copie trop vieille | ❌ | L1 |
| `PAGE-1` | Page « L'institut », modifiable dans l'éditeur WordPress | 🟡 à réécrire | L2 |
| `PAGE-2` | Mentions légales et confidentialité complètes | 🟡 en ligne avec des crochets vides | L2 |
| `REG-1` | Un seul écran de réglages, six champs | ❌ | L2 |
| `SEO-1` | Titres, descriptions, plan du site, données structurées des cours | 🟡 à réduire | L3 |
| `MIG-1` | Rediriger chaque ancienne adresse vers la nouvelle (301) | ❌ | L3 |
| `MIG-2` | Ouvrir le nouveau site et pouvoir revenir à l'ancien (D9) | ❌ | L3 |
| `MIG-3` | Retirer l'ancien thème, l'ancienne extension, leurs contenus et `deploy/changer-domaine.sh` | ❌ | L4 |

Les six champs de `REG-1` : identifiant de l'institut dans Madrasapp, lien d'inscription, e-mail, téléphone, WhatsApp, adresse.

**Ce qui disparaît** : formations, équipe et événements saisis dans WordPress, page emploi du temps (les horaires sont sur chaque
cours), deux pages écrites pour Google, blog, niveaux en onglets, réductions, questions fréquentes, chiffres clés, fausse classe
virtuelle, bouton flottant, retour en haut.

## 3. Règles d'affichage

| Règle | Comment on la garantit |
| --- | --- |
| Le site n'affiche que ce que l'API renvoie. Une nouvelle matière apparaît seule, avec le nom donné dans Madrasapp | aucune liste de matières dans le code ; test avec une matière inconnue |
| Public : `enfant` → « Enfants », `adulte` → « Adultes », `mixte` → « Adultes et enfants » | test |
| Classes hommes et femmes : on affiche le nom du groupe tel qu'il est écrit dans Madrasapp | test |
| Places : absentes → rien ; 0 → « Complet », et le bouton propose la liste d'attente (Madrasapp en tient une pour tout cours limité) ; sinon le nombre restant | test des trois cas |
| Matière ou niveau non renseigné dans Madrasapp → rien ; les cours sans matière sont à la fin, sous « Autres cours » | test |
| Matières dans l'ordre alphabétique : l'API ne donne pas d'ordre | test |
| Prix : absent → rien, car l'absence ne veut pas dire gratuit (l'institut peut encaisser à l'inscription) ; sinon « 25 € par séance » | test des deux cas |
| Horaires absents → « Horaires bientôt annoncés » : l'API les lit dans les séances à venir, un cours sans séance n'en a pas | test |
| Description : les retours à la ligne sont gardés | test |
| Aucun cours publié → « Les inscriptions ne sont pas encore ouvertes » et les moyens de contact | test |
| Madrasapp ne répond pas → dernière copie. Après 24 h, on n'affiche plus les places, qui seraient fausses | test avec une erreur simulée |
| Tout texte reçu est échappé, aucune balise n'est acceptée | test avec une balise `<script>` dans un nom |
| Adresse d'un cours : `/cours/<nom>-<numéro>`. Le numéro fait foi : un cours renommé redirige vers sa nouvelle adresse | test |
| Aucun nom de personne : l'API n'en donne pas, le site n'en demande pas | contrat de l'API |

## 4. Architecture

- **WordPress conservé, réduit au minimum.** La chaîne de mise en ligne (2 270 lignes : image, tests, retour arrière) fonctionne et
  reste. On remplace le thème et l'extension.
- **Extension `institut-imam-malik`** : un client de l'API, la copie locale des cours, l'écran de réglages. Pas de type de contenu.
  Le client reprend celui de la PR n° 3.
- **Thème `imam-malik`** : affichage seul, un seul fichier CSS, aucun JavaScript.
- **Lecture des cours** : la tâche planifiée du serveur (déjà en place, chaque minute) appelle l'API toutes les 5 minutes et range le
  résultat dans une option WordPress. Une page visitée n'attend donc jamais Madrasapp, et Google lit du HTML complet.
- **Tests** : le client et les règles du § 3 en PHPUnit, sans WordPress ; le test de fumée existant est adapté.

### Contrat attendu de l'API

Vérifié dans Madrasapp le 27/12/2026 (PR n° 24) : en production depuis ce jour, version `v2.14.0-beta`.

`GET https://app.madrasapp.com/api/public/v1/organisations/{identifiant}/courses`, sans clé, lecture seule.
Par cours : `id`, `name`, `description`, `category`, `level`, `audience`, `price`, `seats`, `slots` (jour, début, fin, groupe,
prochaine date). La réponse est paginée par 50, le site lit toutes les pages.

| Élément de la maquette | Champ de l'API |
| --- | --- |
| « Langue arabe », en or | `category.label` |
| « Lire et écrire l'arabe » | `name` |
| « Adultes, débutant » | `audience` et `level.label` |
| « Lundi, 19 h 30 à 21 h (hommes) » | `slots[].day`, `start`, `end`, `group` |
| « 6 places » ou « Complet » | `seats.left` ; il compte tout le cours, pas chaque groupe |
| Texte de la fiche | `description`, 1 000 caractères au plus, sans mise en forme |

Le client déjà écrit côté site (`Catalogue.php`) garde le nom, le prix, les places et les horaires. Il jette la description, la
matière, le niveau et le public : le lot L1 les ajoute, sinon ni la liste par matière ni la fiche ne sont possibles. Il ajoute aussi
la règle des 24 h, absente aujourd'hui.

Ce que ce contrat ne dit pas, et ce qu'on fait :

| Manque | Conséquence | Réponse |
| --- | --- | --- |
| Lien d'inscription du cours | le formulaire s'ouvre sans cours coché, même depuis la fiche d'un cours | un lien commun ; plus tard, une petite évolution de Madrasapp pour cocher le cours d'avance |
| Cours proposés par le formulaire | ils se choisissent à la main sur le lien, à part de la case « Afficher sur le site web » : un cours visible peut manquer au formulaire | à vérifier par l'institut à chaque nouveau cours |
| En ligne ou sur place | impossible à afficher cours par cours | à écrire dans la description, ou un champ à ajouter dans Madrasapp |

## 5. À obtenir

| Élément | Pour quoi | Qui | Avant |
| --- | --- | --- | --- |
| Identifiant de l'institut dans Madrasapp, cours saisis et cochés « Afficher sur le site web » | L1 | institut | L1 |
| ✅ API publique en ligne (27/12) | L1 | CNX (Madrasapp) | L1 |
| Institut créé dans Madrasapp en mode « formation » : les groupes (hommes, femmes) et la liste d'attente n'existent que dans ce mode | horaires par groupe | institut, CNX | L1 |
| Matières créées dans Madrasapp (« Sciences religieuses », « Fiqh »…) : seules « Coran » et « Langue arabe » existent d'origine | rangement des cours | institut | L1 |
| Lien d'inscription Madrasapp couvrant tous les cours | bouton « S'inscrire » | institut | L3 |
| E-mail, téléphone, adresse | contact | institut | L3 |
| Éditeur, adresse, téléphone, numéro RNA ou SIREN s'il existe, responsable de publication, hébergeur | mentions légales (obligatoires) | institut, CNX | L3 |
| Relecture du texte « L'institut » (`tools/pages-institut.php`) et des termes religieux | L3 | institut | L3 |
| Durée de conservation des journaux du serveur, à écrire dans « Confidentialité » | L3 | CNX | L3 |
| Logo ou calligraphie du nom, deux ou trois photos de l'institut | finition ; le site tient sans | institut | L3 |
| ✅ Nom de domaine acheté (02/01) ; reste la zone Cloudflare | mise en ligne sous le nouveau nom | institut, CNX | L3 |

## 6. Lots

| Lot | On peut essayer | Couvre | Dépend de | Taille |
| --- | --- | --- | --- | --- |
| L0 | l'accueil et une fiche de cours, en local, avec un fichier d'exemple au format de l'API | `UI-1` `UI-2` `COURS-1` `COURS-2` | validation de la maquette | M |
| L1 | cocher un cours dans Madrasapp et le voir sur le site 10 minutes plus tard au plus | `API-1` à `API-3` | API en ligne | M |
| L2 | lire la page de l'institut, joindre l'institut, partir s'inscrire | `PAGE-1` `PAGE-2` `REG-1` | textes et liens | S |
| L3 | ouvrir le nouveau site par une commande, suivre une ancienne adresse, revenir à l'ancien site | `SEO-1` `MIG-1` `MIG-2` | L1, L2 | M |
| L4 | rien de visible : le dépôt et la base ne contiennent plus l'ancien site | `MIG-3` | nouveau site ouvert depuis quelques semaines | S |

Un merge sur `main` met en ligne, mais les lots L0 à L3 ne changent rien pour le public : l'ancien site reste ouvert jusqu'à la
commande de bascule (`docs/deploiement.md`, « Nouveau site »), lancée quand l'institut a fourni les éléments du § 5.

Critères :

- **L0** : à 375 px, l'accueil tient en 4 écrans et la fiche en 2, avec six cours d'exemple ; aucun défilement horizontal ; 0 fichier
  JavaScript chargé ; les tests du § 3 passent ; les contrastes atteignent 4,5:1.
- **L1** : un cours coché dans Madrasapp apparaît, décoché il disparaît ; API coupée, l'accueil répond toujours 200 avec les cours ;
  copie de plus de 24 h, `/up` le signale.
- **L2** : aucun crochet « [ » dans les pages légales ; vider un réglage retire la ligne correspondante, sans trou dans la page.
- **L3** : chaque adresse de l'ancien plan du site répond 301 puis 200 ; « Ghazali » n'apparaît plus dans aucune page servie ;
  Lighthouse mobile au moins à 95 en performance, accessibilité et référencement ; retour arrière essayé avant la bascule.

Si le délai serre, on coupe : données structurées, calligraphie, photos. On ne coupe jamais : sécurité, mentions légales, redirections.

## 7. Décisions

| # | Question | Recommandation | État |
| --- | --- | --- | --- |
| D1 | Direction visuelle | structure de la maquette, vert et or actuels, photo d'une mosquée du Maroc en ouverture | ✅ maquette validée, photo de Fès comprise (décidé le 27/12) |
| D2 | Nom de domaine | un nouveau, au nom de l'Institut Imam Malik ; l'ancien redirige | ✅ `institut-imam-malik.com`, acheté (décidé le 02/01) |
| D3 | Cours en ligne, sur place, ou les deux | aucune : c'est un fait que seul l'institut connaît | à répondre |
| D4 | Outil | garder WordPress, réduit : la mise en ligne fonctionne et les deux ou trois textes restent modifiables | appliquée sauf objection |
| D5 | Inscription | un lien Madrasapp commun à tous les cours | appliquée sauf objection |
| D6 | Trois articles du blog | passés en brouillon et redirigés vers l'accueil, donc récupérables | appliquée sauf objection |
| D7 | Noms internes du serveur, de la base et de l'image Docker | inchangés : invisibles du public, et les renommer mettrait la production en risque | appliquée sauf objection |
| D8 | Branche `feat/cours-madrasapp`, qui branche l'API dans l'ancienne extension | la fusionner après la PR n° 24 de Madrasapp : sans adresse réglée, elle ne change rien à l'affichage, et L1 reprend son client de l'API déjà testé. Ne pas relier les anciens « niveaux », que la refonte supprime | ✅ fusionnée et en ligne (27/12) |
| D9 | Ouverture du nouveau site | par une commande, et non par le merge : elle refuse de s'exécuter tant qu'un fait légal ou un réglage manque (les cours peuvent suivre, depuis le 02/01), et l'ancien site se remet de la même façon. L'ancien code reste donc jusqu'à L4 | appliquée sauf objection |

## 8. Risques

| Risque | Signe qu'il arrive | Parade |
| --- | --- | --- |
| L'API change avant sa mise en ligne | un champ du § 4 manque ou change de nom | le contrat est vérifié à la lecture ; une réponse non conforme garde l'ancienne copie |
| Les cours sont mal décrits dans Madrasapp | fiches vides, noms peu clairs | relire les cours avec l'institut avant L3 ; le site ne masque pas ce qui manque |
| Les horaires disparaissent en cours d'année | un cours affiche « Horaires bientôt annoncés » alors qu'il a lieu | Madrasapp crée 36 semaines de séances par défaut ; les prolonger à chaque rentrée |
| La bascule échoue en production | `/up` ou l'accueil ne répond plus 200 | `basculer.php retour`, essayé à chaque PR dans l'image (`tests/bascule.php`) ; sinon, la sauvegarde de la base |
| Erreur dans un texte religieux | remarque de l'institut ou d'un élève | aucun texte religieux publié sans relecture de l'institut ; ni verset, ni hadith en décor |
| La photo est retirée ou change de licence | la page d'origine ne répond plus | garder dans le dépôt une copie de la page de licence, datée ; sinon, remplacer par une photo de l'institut |
| Plus de 20 cours, l'accueil s'allonge | l'accueil dépasse 6 écrans | donner alors sa propre page à la liste ; inutile aujourd'hui |
