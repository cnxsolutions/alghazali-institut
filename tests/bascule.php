<?php
/**
 * Bascule vers le nouveau site : refus tant qu'il manque un fait, anciennes adresses suivies, retour arrière à l'identique.
 *
 * Dans l'image : wp eval-file tests/bascule.php, lancé par tests/fumee.sh sur le contenu de départ de l'ancien site.
 * Sur le poste : php tests/bascule.php <hôte>, sur l'ancien site. Le nouveau site reste ouvert à la fin.
 *
 * @package ImamMalik\Tests
 */

// Sortie console en texte brut, jamais affichée dans une page : rien à échapper.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.DB.DirectDatabaseQuery

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI || ! isset( $argv[1] ) ) {
		exit( "Usage : php tests/bascule.php <hôte>\n" );
	}
	$_SERVER['HTTP_HOST']   = $argv[1];
	$_SERVER['REQUEST_URI'] = '/';
	require dirname( __DIR__ ) . '/wp-load.php';
	if ( 'local' !== wp_get_environment_type() ) {
		exit( "Refusé : WP_ENVIRONMENT_TYPE doit valoir « local ».\n" );
	}
}

global $wpdb;
require_once ( is_dir( ABSPATH . 'tools' ) ? ABSPATH . 'tools' : dirname( ABSPATH ) . '/tools' ) . '/Bascule.php';

$iim_failures = 0;
$iim_check    = static function ( string $what, bool $passed, string $detail = '' ) use ( &$iim_failures ): void {
	echo ( $passed ? '   ok  ' : 'ÉCHEC  ' ) . $what . ( $passed || '' === $detail ? '' : " : $detail" ) . "\n";
	$iim_failures += $passed ? 0 : 1;
};
$iim_get      = static function ( string $url ): array {
	$response = wp_remote_get(
		$url,
		array(
			'redirection' => 0,
			'timeout'     => 20,
		)
	);
	return array(
		'code'     => (int) wp_remote_retrieve_response_code( $response ),
		'location' => (string) wp_remote_retrieve_header( $response, 'location' ),
		'body'     => (string) wp_remote_retrieve_body( $response ),
	);
};
$iim_snapshot = static fn(): string => md5(
	wp_json_encode(
		array(
			$wpdb->get_results( "SELECT ID, post_type, post_status, post_name, post_title, post_excerpt, post_content FROM {$wpdb->posts} WHERE post_type IN ('page', 'post', 'ag_course', 'ag_teacher', 'ag_event') ORDER BY ID" ),
			$wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name IN ('template', 'stylesheet', 'active_plugins', 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy') ORDER BY option_name" ),
		)
	)
);

if ( Iim_Bascule::is_done() ) {
	Iim_Bascule::undo();
	echo "Ancien site remis en place avant de commencer.\n";
}

// L'ancien site : toutes ses adresses publiques, relevées avant la bascule.
$iim_old_ids       = get_posts(
	array(
		'post_type'   => array( 'page', 'post', 'ag_course' ),
		'post_status' => 'publish',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
$iim_old_addresses = array_map( 'get_permalink', $iim_old_ids );
foreach ( array( '/formations/', '/equipe/', '/evenements/', '/category/apprendre-arabe/' ) as $iim_path ) {
	$iim_old_addresses[] = home_url( $iim_path );
}
$iim_before = $iim_snapshot();
$iim_check( 'ancien site : ' . count( $iim_old_addresses ) . ' adresses relevées', count( $iim_old_addresses ) >= 12 );

// Rien n'est renseigné : la bascule se refuse et dit tout ce qui manque.
$iim_problems = ( new Iim_Bascule( array(), array( 'numero' => '[Numéro RNA]' ) ) )->problems();
$iim_check( 'sans les faits : 6 mentions légales, dont un numéro à compléter, et 3 réglages réclamés', 9 === count( $iim_problems ), implode( ' / ', $iim_problems ) );
$iim_check( 'essai : rien n’est modifié', $iim_snapshot() === $iim_before );

$iim_rows     = json_decode( (string) file_get_contents( __DIR__ . '/exemples/cours.json' ), true )['data']; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local.
$iim_received = array();
add_filter(
	'pre_http_request',
	static function ( mixed $response, array $options, string $url ) use ( &$iim_received ): mixed {
		if ( ! str_starts_with( $url, 'https://app.madrasapp.com/' ) ) {
			return $response;
		}
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'response' => array(
				'code'    => 200,
				'message' => '',
			),
			'body'     => wp_json_encode( array( 'data' => $iim_received ) ),
		);
	},
	10,
	3
);
$iim_settings = array(
	'organisation' => 'institut-imam-malik',
	'email'        => 'contact@example.org',
	'phone'        => '01 99 00 12 34',
);

// Ouvrir avant la rentrée : ni cours, ni lien d'inscription, ni numéro d'immatriculation.
$iim_early = new Iim_Bascule( $iim_settings, IIM_LEGAL_FACTS );
$iim_check( 'aucun cours coché, aucun numéro : prêt, et les deux sont signalés', array() === $iim_early->problems() && 2 === count( $iim_early->notices() ), implode( ' / ', $iim_early->problems() ) );
$iim_early->run();
$iim_home = $iim_get( home_url( '/' ) );
$iim_check( 'ouverture sans cours : la phrase prévue, sans bouton d’inscription', 200 === $iim_home['code'] && str_contains( $iim_home['body'], 'Les inscriptions ne sont pas encore ouvertes' ) && ! str_contains( $iim_home['body'], 'S’inscrire' ) );
$iim_maps = preg_match_all( '#<loc>([^<]+)</loc>#', $iim_get( home_url( '/wp-sitemap.xml' ) )['body'], $iim_match ) ? $iim_match[1] : array();
$iim_check( 'ouverture sans cours : le plan du site n’annonce que des adresses qui répondent', array() !== $iim_maps && array() === array_filter( $iim_maps, static fn( string $url ): bool => 200 !== $iim_get( $url )['code'] ), implode( ' ', $iim_maps ) );
Iim_Bascule::undo();
$iim_check( 'retour après une ouverture sans cours : identique', $iim_snapshot() === $iim_before );

$iim_received = $iim_rows;
$iim_check( 'des cours cochés sans lien d’inscription : refus', 1 === count( $iim_early->problems() ), implode( ' / ', $iim_early->problems() ) );
$iim_switch = new Iim_Bascule( array( 'registration_url' => 'https://example.org/inscription' ) + $iim_settings, IIM_LEGAL_FACTS );
$iim_check( 'tout est renseigné : prêt', array() === $iim_switch->problems(), implode( ' / ', $iim_switch->problems() ) );

$iim_switch->run();
$iim_home = $iim_get( home_url( '/' ) );
$iim_check( 'bascule : le nouvel accueil, avec les cours de Madrasapp', 200 === $iim_home['code'] && str_contains( $iim_home['body'], '<h1>Apprendre l’arabe' ) && str_contains( $iim_home['body'], 'Mémorisation' ) );
$iim_check( 'relancer la bascule est refusé', in_array( 'La bascule est déjà faite.', $iim_switch->problems(), true ) );

foreach ( $iim_old_addresses as $iim_address ) {
	$iim_answer = $iim_get( $iim_address );
	$iim_target = $iim_answer['location'];
	$iim_direct = 200 === $iim_answer['code'];
	$iim_check(
		wp_make_link_relative( $iim_address ) . ( $iim_direct ? '' : ' → ' . wp_make_link_relative( $iim_target ) ),
		$iim_direct || ( 301 === $iim_answer['code'] && 200 === $iim_get( strtok( $iim_target, '#' ) )['code'] ),
		"code {$iim_answer['code']}"
	);
}

$iim_check( 'liste des articles d’un auteur : 404', 404 === $iim_get( home_url( '/?author=1' ) )['code'] );
$iim_check( 'recherche : 404', 404 === $iim_get( home_url( '/?s=arabe' ) )['code'] );

// Le plan du site : l'accueil, trois pages, six cours, tous en 200 et sans l'ancien nom.
$iim_index     = $iim_get( home_url( '/wp-sitemap.xml' ) )['body'];
$iim_new       = array();
$iim_locations = static fn( string $xml ): array => preg_match_all( '#<loc>([^<]+)</loc>#', $xml, $matches ) ? $matches[1] : array();
foreach ( $iim_locations( $iim_index ) as $iim_map ) {
	array_push( $iim_new, ...$iim_locations( $iim_get( $iim_map )['body'] ) );
}
$iim_check( 'plan du site : l’accueil, trois pages et six cours', 10 === count( $iim_new ), implode( ' ', $iim_new ) );
$iim_robots = $iim_get( home_url( '/robots.txt' ) );
$iim_check( 'robots.txt : 200, annonce le plan du site', 200 === $iim_robots['code'] && str_contains( $iim_robots['body'], home_url( '/wp-sitemap.xml' ) ), "code {$iim_robots['code']}" );

$iim_old_name = '/ghaz+[aâ]l/iu';
foreach ( array_merge( $iim_new, array( home_url( '/adresse-inconnue/' ), home_url( '/robots.txt' ), home_url( '/wp-sitemap.xml' ), home_url( '/feed/' ) ) ) as $iim_address ) {
	$iim_answer = $iim_get( $iim_address );
	// Le nom de domaine, lui, ne change qu'avec le nouveau domaine (décision D2).
	$iim_body = str_replace( array( home_url(), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), '', $iim_answer['body'] );
	$iim_path = wp_make_link_relative( $iim_address );
	$iim_check( "$iim_path : sans l’ancien nom", ! preg_match( $iim_old_name, $iim_body ) );
	if ( ! in_array( $iim_address, $iim_new, true ) ) {
		continue;
	}
	$iim_check(
		"$iim_path : 200, une adresse canonique, une description, un H1",
		200 === $iim_answer['code'] && str_contains( $iim_body, '<h1' ) && 1 === substr_count( $iim_body, 'name="description"' )
			&& 1 === preg_match_all( '#<link rel="canonical" href="([^"]+)"#', $iim_answer['body'], $iim_match ) && $iim_match[1][0] === $iim_address
	);
}
$iim_check(
	'données structurées : l’institut sur l’accueil',
	1 === preg_match( '#<script type="application/ld\+json">(.*?)</script>#s', $iim_home['body'], $iim_match )
		&& 'EducationalOrganization' === ( json_decode( $iim_match[1], true )['@type'] ?? '' )
);

Iim_Bascule::undo();
$iim_check( 'retour arrière : contenus et réglages identiques à l’octet près', $iim_snapshot() === $iim_before );
$iim_broken = array_filter( $iim_old_addresses, static fn( string $address ): bool => 200 !== $iim_get( $address )['code'] );
$iim_check( 'retour arrière : chaque ancienne adresse répond 200', array() === $iim_broken, implode( ' ', $iim_broken ) );

$iim_switch->run();
$iim_check( 'deuxième bascule après un retour : le nouveau site', str_contains( $iim_get( home_url( '/' ) )['body'], '<h1>Apprendre l’arabe' ) );

if ( 0 !== $iim_failures ) {
	echo "$iim_failures vérification(s) en échec\n";
	exit( 1 );
}
echo "Bascule conforme\n";
