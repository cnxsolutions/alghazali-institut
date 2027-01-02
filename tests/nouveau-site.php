<?php
/**
 * Nouveau site (thème et extension « Institut Imam Malik »), pages servies pour de vrai par le serveur web.
 *
 * Dans l'image : wp eval-file tests/nouveau-site.php, lancé par tests/fumee.sh.
 * Sur le poste : php tests/nouveau-site.php <hôte>, après tools/apercu-local.php.
 *
 * Madrasapp n'est pas appelée : ses réponses sont simulées. Les cours et les réglages sont remis en place à la fin.
 *
 * @package ImamMalik\Tests
 */

// Sortie console en texte brut, jamais affichée dans une page : rien à échapper.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI || ! isset( $argv[1] ) ) {
		exit( "Usage : php tests/nouveau-site.php <hôte>\n" );
	}
	$_SERVER['HTTP_HOST']   = $argv[1];
	$_SERVER['REQUEST_URI'] = '/';
	require dirname( __DIR__ ) . '/wp-load.php';
	if ( 'local' !== wp_get_environment_type() ) {
		exit( "Refusé : WP_ENVIRONMENT_TYPE doit valoir « local ».\n" );
	}
}

$iim_failures = 0;
$iim_check    = static function ( string $what, bool $passed ) use ( &$iim_failures ): void {
	echo ( $passed ? '   ok  ' : 'ÉCHEC  ' ) . $what . "\n";
	$iim_failures += $passed ? 0 : 1;
};
$iim_get      = static function ( string $path ): array {
	$response = wp_remote_get(
		home_url( $path ),
		array(
			'redirection' => 0,
			'timeout'     => 20,
		)
	);
	return array(
		'code'     => (int) wp_remote_retrieve_response_code( $response ),
		'location' => (string) wp_remote_retrieve_header( $response, 'location' ),
		'body'     => str_replace( "\u{A0}", ' ', (string) wp_remote_retrieve_body( $response ) ),
	);
};
$iim_store    = static fn( array $rows, int $age = 0 ): bool => update_option(
	'iim_courses',
	array(
		'rows'    => $rows,
		'updated' => time() - $age,
	),
	false
);

$iim_previous = array(
	'iim_settings' => get_option( 'iim_settings' ),
	'iim_courses'  => get_option( 'iim_courses' ),
);
$iim_rows     = json_decode( (string) file_get_contents( __DIR__ . '/exemples/cours.json' ), true )['data']; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local.
$iim_hostile  = array(
	'id'          => 99,
	'name'        => '<script>alert(1)</script>',
	'description' => '<img src=x onerror=alert(2)>',
	'category'    => array(
		'code'  => 'x',
		'label' => '<b>Matière</b>',
	),
);

$iim_store( array( ...$iim_rows, $iim_hostile ) );
$iim_home = $iim_get( '/' );
$iim_check( 'accueil : 200', 200 === $iim_home['code'] );
$iim_check( 'accueil : un seul H1', 1 === substr_count( $iim_home['body'], '<h1' ) );
$iim_check( 'accueil : aucun fichier JavaScript', ! preg_match( '/<script[^>]+src=/', $iim_home['body'] ) );
$iim_check( 'accueil : aucune erreur PHP', ! preg_match( '#<b>(Fatal error|Warning|Notice|Deprecated)</b>#', $iim_home['body'] ) );
$iim_check( 'accueil : crédit de la photo', str_contains( $iim_home['body'], 'Max Dawncat' ) && str_contains( $iim_home['body'], 'CC BY 2.0' ) );
foreach ( $iim_rows as $iim_row ) {
	$iim_check( "accueil : « {$iim_row['name']} »", str_contains( $iim_home['body'], esc_html( $iim_row['name'] ) ) );
}
foreach ( array( 'Lundi, 19 h 30 à 21 h (Hommes)', '6 places', 'Complet', 'Horaires bientôt annoncés' ) as $iim_text ) {
	$iim_check( "accueil : « $iim_text »", str_contains( $iim_home['body'], $iim_text ) );
}

$iim_check( 'accueil : aucun cookie, comme le dit la page « Confidentialité »', array() === wp_remote_retrieve_cookies( wp_remote_get( home_url( '/' ) ) ) );

$iim_sheet = $iim_get( '/cours/lire-et-ecrire-larabe-14/' );
$iim_check( 'fiche : 200', 200 === $iim_sheet['code'] );
$iim_check( 'fiche : titre de la page', str_contains( $iim_sheet['body'], '<title>Lire et écrire l’arabe' ) );
$iim_check( 'fiche : retours à la ligne gardés', str_contains( $iim_sheet['body'], "premières phrases.<br />\nÀ la fin" ) );
$iim_check( 'fiche : prix', str_contains( $iim_sheet['body'], '25 € par séance' ) );
$iim_check( 'fiche : colonne des groupes', str_contains( $iim_sheet['body'], '<td>Femmes</td>' ) );
$iim_check( 'fiche sans groupe : pas de colonne', ! str_contains( $iim_get( '/cours/lecture-et-tajwid-13/' )['body'], 'Groupe</th>' ) );

$iim_renamed = $iim_get( '/cours/ancien-nom-14/' );
$iim_check( 'cours renommé : 301 vers sa nouvelle adresse', 301 === $iim_renamed['code'] && home_url( '/cours/lire-et-ecrire-larabe-14/' ) === $iim_renamed['location'] );
$iim_gone = $iim_get( '/cours/cours-retire-12345/' );
$iim_check( 'cours retiré : 404 qui mène aux cours', 404 === $iim_gone['code'] && str_contains( $iim_gone['body'], '/#cours' ) );

$iim_hostile_sheet = $iim_get( '/cours/99/' );
$iim_hostile_sheet = $iim_get( (string) wp_parse_url( $iim_hostile_sheet['location'], PHP_URL_PATH ) );
$iim_hostile_pages = $iim_home['body'] . $iim_hostile_sheet['body'];
$iim_check(
	'balises reçues : échappées partout',
	200 === $iim_hostile_sheet['code'] && str_contains( $iim_hostile_pages, '&lt;script&gt;alert(1)' ) && ! str_contains( $iim_hostile_pages, '<script>alert' )
		&& ! str_contains( $iim_hostile_pages, '<img src=x' ) && ! str_contains( $iim_hostile_pages, '<b>Matière' )
);

$iim_store( $iim_rows, DAY_IN_SECONDS + 60 );
$iim_old = $iim_get( '/' )['body'];
$iim_check( 'copie de plus de 24 h : les cours restent, sans les places', str_contains( $iim_old, 'Lecture et tajwid' ) && ! str_contains( $iim_old, '6 places' ) && ! str_contains( $iim_old, 'Complet' ) );

$iim_store( array() );
$iim_check( 'aucun cours : la phrase prévue', str_contains( $iim_get( '/' )['body'], 'Les inscriptions ne sont pas encore ouvertes' ) );

// Réglages : ce que l'écran accepte, et ce qu'un champ vide retire.
require_once ABSPATH . 'wp-admin/includes/template.php';
$iim_clean = static fn( array $input ): array => ( new ImamMalik\Core\SettingsPage() )->sanitize( $input );
$iim_valid = array(
	'organisation'     => 'institut-imam-malik',
	'registration_url' => 'https://example.org/inscription',
	'email'            => 'contact@example.org',
	'phone'            => '01 99 00 12 34',
	'whatsapp'         => '+33639981234',
	'address'          => "1, rue de l’Exemple\n75000 Paris",
);
$iim_check(
	'réglages : adresse Madrasapp collée en entier et WhatsApp français compris',
	$iim_valid === $iim_clean(
		array(
			'organisation' => 'https://app.madrasapp.com/api/public/v1/organisations/institut-imam-malik/courses',
			'whatsapp'     => '06 39 98 12 34',
		) + $iim_valid
	)
);
$iim_wrong = array(
	'organisation'     => 'Institut Imam Malik',
	'registration_url' => 'javascript:alert(1)',
	'email'            => 'contact@',
	'phone'            => 'bientôt',
	'whatsapp'         => '639981234',
);
update_option( 'iim_settings', array() );
$iim_check( 'réglages : cinq valeurs fausses refusées', '' === implode( '', $iim_clean( $iim_wrong ) ) );
// L'identifiant reste vide : la lecture dans Madrasapp est essayée plus bas.
update_option( 'iim_settings', array( 'organisation' => '' ) + $iim_valid );
$iim_check( 'réglages : une valeur refusée laisse l’ancienne', 'contact@example.org' === $iim_clean( array( 'email' => 'contact@' ) + $iim_valid )['email'] );
$iim_store( $iim_rows );
$iim_full = $iim_get( '/' )['body'];
$iim_check( 'contact et inscription : tout s’affiche', str_contains( $iim_full, 'tel:0199001234' ) && str_contains( $iim_full, 'https://wa.me/33639981234' ) && str_contains( $iim_full, 'rue de l’Exemple<br />' ) && 2 === substr_count( $iim_full, 'https://example.org/inscription' ) );
update_option( 'iim_settings', array( 'phone' => '01 99 00 12 34' ) );
$iim_phone_only = $iim_get( '/' )['body'];
$iim_check( 'réglages vides : leurs lignes disparaissent, le téléphone reste', str_contains( $iim_phone_only, 'tel:0199001234' ) && ! str_contains( $iim_phone_only, 'wa.me' ) && ! str_contains( $iim_phone_only, 'mailto:' ) && ! str_contains( $iim_phone_only, 'S’inscrire' ) );
update_option( 'iim_settings', array() );
$iim_check( 'aucun moyen de contact : ni section, ni lien d’en-tête', ! str_contains( $iim_get( '/' )['body'], '#contact' ) );

// Pages de texte : complètes dès que les faits légaux sont connus.
$iim_tools = is_dir( ABSPATH . 'tools' ) ? ABSPATH . 'tools' : dirname( ABSPATH ) . '/tools';
require_once $iim_tools . '/pages-institut.php';
$iim_legal = static fn( array $facts ): string => implode( '', array_column( iim_pages( $facts, 'contact@example.org', '01 99 00 12 34' ), 'content' ) );
$iim_text  = $iim_legal( IIM_LEGAL_FACTS );
$iim_check( 'pages légales : aucun crochet, chaque fait présent', ! str_contains( $iim_text, '[' ) && str_contains( $iim_text, '01 99 00 12 34' ) && array() === array_filter( IIM_LEGAL_FACTS, static fn( string $fact ): bool => ! str_contains( $iim_text, esc_html( $fact ) ) ) );
$iim_check( 'pages légales : un numéro s’affiche, son absence ne laisse pas de trou', str_contains( $iim_legal( array( 'numero' => 'RNA W000000000' ) + IIM_LEGAL_FACTS ), 'RNA W000000000.<br>Publication' ) && ! str_contains( $iim_text, '<br>.' ) );
$iim_check( 'page de texte : 200, un seul H1', 200 === $iim_get( '/mentions-legales/' )['code'] && 1 === substr_count( $iim_get( '/mentions-legales/' )['body'], '<h1' ) );

// Lecture dans Madrasapp : $iim_answers donne la réponse de chaque page.
$iim_calls   = array();
$iim_answers = array();
add_filter(
	'pre_http_request',
	static function ( mixed $response, array $options, string $url ) use ( &$iim_calls, &$iim_answers ): mixed {
		if ( ! str_starts_with( $url, 'https://app.madrasapp.com/' ) ) {
			return $response;
		}
		$iim_calls[] = $url;
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		return $iim_answers[ (int) $query['page'] ];
	},
	10,
	3
);
$iim_answer = static fn( int $code, mixed $body ): array => array(
	'headers'  => array(),
	'cookies'  => array(),
	'response' => array(
		'code'    => $code,
		'message' => '',
	),
	'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
);
$iim_page   = static fn( array $rows, int $last_page = 1 ): array => $iim_answer(
	200,
	array(
		'data' => $rows,
		'meta' => array( 'last_page' => $last_page ),
	)
);
$iim_names  = static fn(): array => array_merge( ...array_values( array_map( static fn( array $courses ): array => array_column( $courses, 'name' ), ImamMalik\Core\Courses::catalogue()->by_subject() ) ), ...array( array() ) );
$iim_read   = static fn() => ( new ImamMalik\Core\Madrasapp() )->refresh();
$iim_link   = static fn( string $organisation ): bool => update_option( 'iim_settings', array( 'organisation' => $organisation ) );

$iim_link( '' );
$iim_check( 'sans identifiant : Madrasapp n’est pas appelée, et /up le dit', array() === $iim_calls && str_contains( $iim_get( '/up' )['body'], '"cours":"non_relies"' ) );

$iim_answers = array(
	1 => $iim_page( array_slice( $iim_rows, 0, 4 ), 2 ),
	2 => $iim_page( array_slice( $iim_rows, 4 ), 2 ),
);
$iim_link( 'institut-test' );
$iim_check(
	'identifiant réglé : les deux pages sont lues tout de suite',
	array( 'https://app.madrasapp.com/api/public/v1/organisations/institut-test/courses?page=1', 'https://app.madrasapp.com/api/public/v1/organisations/institut-test/courses?page=2' ) === $iim_calls
		&& 6 === count( $iim_names() )
);
$iim_check( 'les cours lus sont sur l’accueil', str_contains( $iim_get( '/' )['body'], 'Mémorisation' ) );
$iim_check( 'la lecture est planifiée toutes les 5 minutes', 'iim_five_minutes' === wp_get_schedule( 'iim_refresh_courses' ) );
$iim_check( '/up : cours à jour', str_contains( $iim_get( '/up' )['body'], '"cours":"a_jour"' ) );

$iim_answers = array( 1 => $iim_page( array_slice( $iim_rows, 0, 1 ) ) );
$iim_read();
$iim_check( 'cours décochés dans Madrasapp : ils disparaissent', array( $iim_rows[0]['name'] ) === $iim_names() );

foreach (
	array(
		'Madrasapp injoignable'      => new WP_Error( 'http_request_failed', 'cURL error 28' ),
		'erreur 500'                 => $iim_answer( 500, 'Server Error' ),
		'maintenance en HTML'        => $iim_answer( 200, '<html>Maintenance</html>' ),
		'format changé'              => $iim_page( array( array( 'identifiant' => 1 ) ) ),
		'identifiant devenu inconnu' => $iim_answer( 404, array( 'message' => 'Not Found' ) ),
	) as $iim_case => $iim_failure
) {
	$iim_answers = array( 1 => $iim_failure );
	$iim_read();
	$iim_check( "$iim_case : les cours restent, l’erreur est notée", array( $iim_rows[0]['name'] ) === $iim_names() && '' !== ImamMalik\Core\Courses::error() );
}
$iim_answers = array(
	1 => $iim_page( $iim_rows, 2 ),
	2 => $iim_answer( 500, '' ),
);
$iim_read();
$iim_check( 'deuxième page en panne : rien n’est remplacé à moitié', array( $iim_rows[0]['name'] ) === $iim_names() );

$iim_store( $iim_rows, DAY_IN_SECONDS + 60 );
$iim_health = $iim_get( '/up' );
$iim_check( '/up : copie de plus de 24 h signalée, sans faire échouer le site', 200 === $iim_health['code'] && str_contains( $iim_health['body'], '"cours":"perimes"' ) );

$iim_answers = array( 1 => $iim_page( array() ) );
$iim_link( 'autre-institut' );
$iim_check( 'autre institut : les cours du précédent disparaissent', array() === $iim_names() );
$iim_link( '' );
$iim_check( 'identifiant retiré : plus de lecture planifiée', false === wp_next_scheduled( 'iim_refresh_courses' ) );

foreach ( $iim_previous as $iim_option => $iim_value ) {
	false === $iim_value ? delete_option( $iim_option ) : update_option( $iim_option, $iim_value );
}

if ( 0 !== $iim_failures ) {
	echo "$iim_failures vérification(s) en échec\n";
	exit( 1 );
}
echo "Nouveau site conforme\n";
