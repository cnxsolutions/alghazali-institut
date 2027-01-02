<?php
/**
 * Ouvre le nouveau site en production, ou revient à l'ancien. Mode d'emploi : docs/deploiement.md, « Nouveau site ».
 *
 *   wp eval-file tools/basculer.php essai    < mise-en-ligne.json   ne change rien, dit ce qui manque
 *   wp eval-file tools/basculer.php basculer < mise-en-ligne.json   ouvre le nouveau site, si rien ne manque
 *   wp eval-file tools/basculer.php retour                          remet l'ancien site
 *
 * Modèle du fichier : tools/mise-en-ligne.exemple.json. Le vrai fichier ne va pas dans le dépôt, qui est public.
 *
 * @package ImamMalik
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

require_once __DIR__ . '/Bascule.php';

$iim_action = $args[0] ?? '';

if ( 'retour' === $iim_action ) {
	if ( ! Iim_Bascule::is_done() ) {
		WP_CLI::error( 'Le nouveau site n’est pas ouvert : rien à défaire.' );
	}
	Iim_Bascule::undo();
	WP_CLI::success( 'Ancien site remis en service.' );
	return;
}

if ( ! in_array( $iim_action, array( 'essai', 'basculer' ), true ) ) {
	WP_CLI::error( 'Usage : wp eval-file tools/basculer.php essai|basculer < mise-en-ligne.json, ou « retour ».' );
}

$iim_input = json_decode( (string) stream_get_contents( STDIN ), true );
if ( ! is_array( $iim_input ) ) {
	WP_CLI::error( 'Fichier de mise en ligne absent ou illisible (JSON attendu sur l’entrée standard).' );
}

$iim_switch   = new Iim_Bascule( (array) ( $iim_input['reglages'] ?? array() ), (array) ( $iim_input['mentions'] ?? array() ) );
$iim_problems = $iim_switch->problems();
foreach ( $iim_problems as $iim_problem ) {
	WP_CLI::log( "À régler : $iim_problem" );
}
foreach ( $iim_switch->notices() as $iim_notice ) {
	WP_CLI::log( "À savoir : $iim_notice" );
}
if ( array() !== $iim_problems ) {
	WP_CLI::error( count( $iim_problems ) . ' point(s) à régler. Rien n’a été modifié.' );
}
if ( 'essai' === $iim_action ) {
	WP_CLI::success( 'Tout est prêt. Rien n’a été modifié.' );
	return;
}

$iim_switch->run();
WP_CLI::success( 'Nouveau site ouvert : ' . home_url( '/' ) );
