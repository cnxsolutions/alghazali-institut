<?php
/**
 * Textes de départ des trois pages du nouveau site. Ensuite, l'institut les modifie dans l'éditeur.
 *
 * « L'institut » est à relire par l'institut avant la mise en ligne (docs/cadrage.md, § 5).
 *
 * @package ImamMalik
 */

defined( 'ABSPATH' ) || exit;

/**
 * Faits légaux attendus par iim_pages(). Aucun n'est inventé : ils viennent de l'institut et de l'hébergeur.
 *
 * S'y ajoutent le téléphone et l'e-mail, pris dans les réglages, et « numero » (RNA, SIREN), facultatif : il n'existe
 * que si l'éditeur est inscrit à un registre. Source : loi n° 2004-575 du 21 juin 2004, article 1-1.
 */
const IIM_LEGAL_FACTS = array(
	'raison_sociale' => 'éditeur du site : raison sociale, ou nom et prénom pour une personne seule',
	'forme'          => 'forme juridique, par exemple « association loi 1901 » ou « entrepreneur individuel »',
	'siege'          => 'adresse de l’éditeur',
	'publication'    => 'nom du directeur ou de la directrice de la publication',
	'hebergeur'      => 'hébergeur : nom, adresse, téléphone',
);

/**
 * @param array<string, string> $legal   Faits légaux, une valeur par clé de IIM_LEGAL_FACTS, et « numero » s'il existe.
 * @param string                $contact E-mail de l'institut.
 * @param string                $phone   Téléphone de l'institut.
 * @return array<string, array{title: string, excerpt: string, content: string}> Pages, par adresse.
 */
function iim_pages( array $legal, string $contact, string $phone ): array {
	$legal   = array_map( 'esc_html', $legal );
	$contact = esc_html( $contact );
	$phone   = esc_html( $phone );
	$number  = '' === trim( $legal['numero'] ?? '' ) ? '' : "{$legal['numero']}.<br>";
	$title   = static fn( string $text ): string => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
	$text    = static fn( string $html ): string => "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
	$name    = 'L’institut porte le nom de Mâlik ibn Anas, qui a enseigné à Médine au huitième siècle. Son livre, al-Muwatta’, est l’un des plus anciens recueils de hadiths et de droit qui nous soient parvenus.';

	return array(
		'institut'                     => array(
			'title'   => 'L’institut',
			'excerpt' => $name,
			'content' => $text( $name )
				. $title( 'Ce que nous enseignons' )
				. $text( 'La langue arabe, le Coran et les sciences religieuses, pour les adultes et pour les enfants. <a href="/#cours">La liste des cours</a> dit à qui chacun s’adresse et quand il a lieu.' )
				. $title( 'Notre façon d’enseigner' )
				. $text( 'On avance par niveaux, avec un enseignant et un horaire fixe. Les explications sont en français. Pendant la séance, on lit, on répète et on pose ses questions.' )
				. $title( 'Avant de vous inscrire' )
				. $text( 'Vous hésitez entre deux niveaux ? <a href="/#contact">Écrivez-nous</a> ce que vous savez déjà lire ou réciter, nous vous dirons quel cours choisir.' ),
		),
		'mentions-legales'             => array(
			'title'   => 'Mentions légales',
			'excerpt' => '',
			'content' => $title( 'Éditeur du site' )
				. $text( "{$legal['raison_sociale']}, {$legal['forme']}.<br>Adresse : {$legal['siege']}.<br>{$number}Publication : {$legal['publication']}.<br>Téléphone : {$phone}.<br>E-mail : {$contact}." )
				. $title( 'Hébergement' )
				. $text( "{$legal['hebergeur']}." )
				. $title( 'Conception' )
				. $text( '<a href="https://cnx-solutions.fr">CNX Solutions</a>.' )
				. $title( 'Textes et photo' )
				. $text( 'Les textes de ce site ne peuvent pas être repris sans l’accord de l’institut. La photo de l’accueil est de Max Dawncat, sous licence <a href="https://creativecommons.org/licenses/by/2.0/deed.fr">CC BY 2.0</a>.' ),
		),
		'politique-de-confidentialite' => array(
			'title'   => 'Confidentialité',
			'excerpt' => '',
			'content' => $title( 'Sur ce site' )
				. $text( 'Ce site n’a ni formulaire, ni compte, ni publicité, ni mesure d’audience, et il ne dépose aucun cookie. Comme tout site, son serveur note l’adresse IP, la date et la page de chaque visite. Ce journal sert à la sécurité, puis il est effacé.' )
				. $title( 'Quand vous nous écrivez' )
				. $text( 'Vos messages servent seulement à vous répondre. Nous les gardons le temps de traiter votre demande. WhatsApp applique aussi ses propres règles.' )
				. $title( 'Quand vous vous inscrivez' )
				. $text( 'L’inscription se fait dans Madrasapp, l’application qui gère les cours de l’institut. Ce que vous y écrivez n’est pas enregistré sur ce site.' )
				. $title( 'Vos droits' )
				. $text( "Le responsable de vos données est {$legal['raison_sociale']}, {$legal['siege']}. Vous pouvez demander à les voir, à les corriger ou à les effacer, et vous opposer à leur usage, en écrivant à {$contact}. Vous pouvez aussi vous adresser à la <a href=\"https://www.cnil.fr/fr/plaintes\">CNIL</a>." ),
		),
	);
}
