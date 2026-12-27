<?php
/**
 * Aperçu LOCAL du nouveau site : thème et extension « Institut Imam Malik », avec des cours d'exemple.
 *
 * Usage : php tools/apercu-local.php <hôte> [--ancien]
 * --ancien remet le thème et l'extension « Al Ghazali ». Aucune page existante n'est modifiée ni supprimée.
 *
 * @package ImamMalik
 */

if ( 'cli' !== PHP_SAPI || ! isset( $argv[1] ) ) {
	exit( "Usage : php tools/apercu-local.php <hôte> [--ancien]\n" );
}

$_SERVER['HTTP_HOST']   = $argv[1];
$_SERVER['REQUEST_URI'] = '/';

require dirname( __DIR__ ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

if ( 'local' !== wp_get_environment_type() ) {
	fwrite( STDERR, "Refusé : WP_ENVIRONMENT_TYPE doit valoir « local ».\n" );
	exit( 1 );
}

$iim_old_plugin = 'al-ghazzali-institut/al-ghazzali-institut.php';
$iim_new_plugin = 'institut-imam-malik/institut-imam-malik.php';

if ( in_array( '--ancien', $argv, true ) ) {
	deactivate_plugins( $iim_new_plugin );
	activate_plugin( $iim_old_plugin );
	switch_theme( 'al-ghazzali' );
	update_option( 'blogname', 'Al Ghazali Institut' );
	delete_option( 'rewrite_rules' );
	exit( "Ancien site remis en place sur http://{$argv[1]}/\n" );
}

deactivate_plugins( $iim_old_plugin );
$iim_activated = activate_plugin( $iim_new_plugin );
if ( is_wp_error( $iim_activated ) ) {
	fwrite( STDERR, $iim_activated->get_error_message() . "\n" );
	exit( 1 );
}
switch_theme( 'imam-malik' );
update_option( 'blogname', 'Institut Imam Malik' );
update_option( 'permalink_structure', '/%postname%/' );

// Numéros réservés à la fiction par l'Arcep, et domaine réservé aux exemples.
update_option(
	ImamMalik\Core\Settings::OPTION,
	array(
		'registration_url' => 'https://example.org/inscription',
		'address'          => "1, rue de l’Exemple\n75000 Paris",
		'phone'            => '01 99 00 12 34',
		'whatsapp'         => '+33 6 39 98 12 34',
		'email'            => 'contact@example.org',
	)
);

// Après les réglages : changer d'institut efface les cours du précédent.
$iim_example = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/tests/exemples/cours.json' ), true );
ImamMalik\Core\Courses::store( $iim_example['data'] );

// Textes de départ, avec des mentions légales d'exemple. Une page déjà présente n'est pas touchée.
require __DIR__ . '/pages-institut.php';
$iim_legal = array_map( static fn( string $fact ): string => "Exemple ({$fact})", IIM_LEGAL_FACTS );
foreach ( iim_pages( $iim_legal, 'contact@example.org' ) as $iim_slug => $iim_page ) {
	if ( null === get_page_by_path( $iim_slug ) ) {
		$iim_page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $iim_slug,
				'post_title'   => $iim_page['title'],
				'post_excerpt' => $iim_page['excerpt'],
				'post_content' => $iim_page['content'],
			)
		);
		if ( 'politique-de-confidentialite' === $iim_slug ) {
			update_option( 'wp_page_for_privacy_policy', $iim_page_id );
		}
	}
}

// Reconstruites au prochain affichage, une fois la nouvelle extension chargée.
delete_option( 'rewrite_rules' );

echo "Nouveau site, avec des cours d'exemple : http://{$argv[1]}/\nRevenir à l'ancien : php tools/apercu-local.php {$argv[1]} --ancien\n";
