<?php
/**
 * Aperçu LOCAL du nouveau site, avec des cours et des coordonnées d'exemple. C'est la vraie bascule, jouée sur le poste.
 *
 * Usage : php tools/apercu-local.php <hôte> [--ancien]
 * --ancien remet l'ancien site exactement comme avant.
 *
 * @package ImamMalik
 */

if ( 'cli' !== PHP_SAPI || ! isset( $argv[1] ) ) {
	exit( "Usage : php tools/apercu-local.php <hôte> [--ancien]\n" );
}

$_SERVER['HTTP_HOST']   = $argv[1];
$_SERVER['REQUEST_URI'] = '/';

require dirname( __DIR__ ) . '/wp-load.php';

if ( 'local' !== wp_get_environment_type() ) {
	fwrite( STDERR, "Refusé : WP_ENVIRONMENT_TYPE doit valoir « local ».\n" );
	exit( 1 );
}

require_once __DIR__ . '/Bascule.php';

if ( in_array( '--ancien', $argv, true ) ) {
	Iim_Bascule::undo();
	exit( "Ancien site remis en place : http://{$argv[1]}/\n" );
}

// Numéros réservés à la fiction par l'Arcep, et domaine réservé aux exemples. Sans identifiant, Madrasapp n'est pas appelée.
( new Iim_Bascule(
	array(
		'registration_url' => 'https://example.org/inscription',
		'email'            => 'contact@example.org',
		'phone'            => '01 99 00 12 34',
		'whatsapp'         => '06 39 98 12 34',
		'address'          => "1, rue de l’Exemple\n75000 Paris",
	),
	array_map( static fn( string $fact ): string => "Exemple ({$fact})", IIM_LEGAL_FACTS )
) )->run();

$iim_example = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/tests/exemples/cours.json' ), true );
ImamMalik\Core\Courses::store( $iim_example['data'] );

echo "Nouveau site, avec des cours d'exemple : http://{$argv[1]}/\nRevenir à l'ancien : php tools/apercu-local.php {$argv[1]} --ancien\n";
