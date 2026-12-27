<?php
/**
 * Liaison avec Madrasapp : horaires, places et prix des niveaux reliés, et panne.
 *
 * Usage : wp eval-file tests/madrasapp.php
 *
 * Lancé par tests/fumee.sh, comme tests/fumee-pages.php. Madrasapp n'est pas appelée :
 * sa réponse est simulée. Aucun contenu n'est modifié, et la liaison est retirée à la fin.
 *
 * @package AlGhazzali
 */

use AlGhazzali\Core\Content\Course;
use AlGhazzali\Core\Content\Fields;
use AlGhazzali\Core\Madrasapp\Catalogue;

defined( 'ABSPATH' ) || exit;

$ag_verifier = static function ( string $quoi, mixed $attendu, mixed $obtenu ): void {
	if ( $attendu !== $obtenu ) {
		update_option( Catalogue::URL_OPTION, '' );
		WP_CLI::error( "$quoi : attendu " . wp_json_encode( $attendu ) . ', obtenu ' . wp_json_encode( $obtenu ) );
	}
	WP_CLI::log( "   ok  $quoi" );
};

$ag_creneau = static fn( int $jour, ?string $groupe ): array => array(
	'day'   => $jour,
	'start' => '19:00',
	'end'   => '20:30',
	'group' => $groupe,
);
$ag_code    = 200;
$ag_pages   = array(
	1 => array(
		array(
			'id'    => 7,
			'name'  => 'Arabe 1',
			'price' => null,
			'seats' => array( 'left' => 4 ),
			'slots' => array( $ag_creneau( 2, 'Groupe Sœurs' ), $ag_creneau( 4, 'Débutants' ) ),
		),
	),
	2 => array(
		array(
			'id'    => 9,
			'name'  => 'Arabe 2',
			'price' => array(
				'amount'   => 25.5,
				'currency' => 'EUR',
			),
			'seats' => array( 'left' => 0 ),
			'slots' => array(),
		),
	),
);

add_filter(
	'pre_http_request',
	static function ( mixed $reponse, array $options, string $url ) use ( &$ag_code, $ag_pages ): array {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $parametres );
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'response' => array(
				'code'    => $ag_code,
				'message' => '',
			),
			'body'     => wp_json_encode(
				array(
					'data' => $ag_pages[ (int) $parametres['page'] ],
					'meta' => array( 'last_page' => count( $ag_pages ) ),
				)
			),
		);
	},
	10,
	3
);

// Une formation fictive : deux niveaux reliés, un troisième saisi à la main.
$ag_metas = array(
	Fields::LEVELS => array(
		array(
			'name'   => 'Niveau 1',
			'course' => '7',
		),
		array(
			'name'   => 'Niveau 2',
			'course' => '9',
		),
		array( 'name' => 'Niveau 3' ),
	),
	Fields::SLOTS  => array(
		array(
			'day'   => '1',
			'level' => 'Niveau 1',
		),
		array(
			'day'   => '6',
			'level' => 'Niveau 3',
		),
	),
);
add_filter(
	'get_post_metadata',
	static fn( mixed $valeur, int $id, string $cle ): mixed => PHP_INT_MAX === $id && isset( $ag_metas[ $cle ] ) ? array( $ag_metas[ $cle ] ) : $valeur,
	10,
	3
);
$ag_jours = static fn(): array => array_column( Course::slots( PHP_INT_MAX ), 'day' );

update_option( Catalogue::URL_OPTION, '' );
$ag_verifier( 'sans liaison, les créneaux saisis à la main', array( '1', '6' ), $ag_jours() );

update_option( Catalogue::URL_OPTION, 'https://app.example.org/api/public/v1/organisations/institut/courses' );
$ag_verifier( 'toutes les pages sont lues', array( 'Arabe 1', 'Arabe 2' ), array_values( Catalogue::choices() ) );
$ag_verifier( 'un niveau relié prend ses horaires dans Madrasapp', array( '2', '4', '6' ), $ag_jours() );
$ag_verifier( 'le nom du groupe donne la classe', array( 'femmes', '', '' ), array_column( Course::slots( PHP_INT_MAX ), 'public' ) );
$ag_verifier( 'les places restantes', array( '4 places restantes', 'Complet : liste d’attente', '' ), array_column( Course::levels( PHP_INT_MAX ), 'note' ) );
$ag_verifier( 'le prix, seulement s’il est connu', array( '', '25,50 € / séance', '' ), array_column( Course::levels( PHP_INT_MAX ), 'price' ) );

$ag_code = 500;
( new Catalogue() )->refresh();
$ag_verifier( 'en panne, la dernière copie reste affichée', array( '2', '4', '6' ), $ag_jours() );
$ag_verifier( 'et la panne est signalée', 'Réponse inattendue de Madrasapp (code 500).', Catalogue::copy()['error'] );

update_option( Catalogue::URL_OPTION, '' );
$ag_verifier( 'liaison retirée : plus de copie ni de tâche planifiée', array( array(), false ), array( Catalogue::copy()['courses'], wp_next_scheduled( 'ag_madrasapp_refresh' ) ) );

WP_CLI::success( 'liaison Madrasapp conforme' );
