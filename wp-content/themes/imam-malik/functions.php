<?php
/**
 * Thème de l'Institut Imam Malik : affichage seul. Les cours et les réglages viennent de l'extension du même nom.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\Courses;
use ImamMalik\Core\Settings;

defined( 'ABSPATH' ) || exit;

if ( class_exists( Courses::class ) ) {
	require_once __DIR__ . '/inc/head.php';
} else {
	// Sans l'extension, une page de maintenance (503) vaut mieux qu'une erreur.
	add_action( 'template_redirect', 'imam_malik_maintenance' );
}

add_action( 'after_setup_theme', 'imam_malik_setup' );
add_action( 'wp_enqueue_scripts', 'imam_malik_styles', 100 );
add_action( 'wp_head', 'imam_malik_preload_font', 1 );
add_action( 'init', 'imam_malik_clean_up' );
add_filter( 'allowed_block_types_all', 'imam_malik_blocks' );

function imam_malik_maintenance(): void {
	wp_die(
		esc_html__( 'Le site est momentanément en maintenance. Merci de revenir dans quelques instants.', 'imam-malik' ),
		esc_html__( 'Maintenance', 'imam-malik' ),
		array( 'response' => 503 )
	);
}

function imam_malik_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'style', 'script' ) );
	// Le résumé de la page « L'institut » s'affiche sur l'accueil.
	add_post_type_support( 'page', 'excerpt' );
	// L'éditeur montre les pages avec les polices et les couleurs du site.
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
}

/**
 * Les pages du site sont du texte : des paragraphes, des titres et des listes suffisent.
 *
 * @return list<string>
 */
function imam_malik_blocks(): array {
	return array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item' );
}

/**
 * Une seule feuille de style. Celles de WordPress ne servent à rien ici : pas de blocs décorés, pas de palette.
 */
function imam_malik_styles(): void {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_enqueue_style( 'imam-malik', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
}

function imam_malik_preload_font(): void {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_theme_file_uri( 'fonts/alegreya-latin-wght-normal.woff2' ) )
	);
}

/**
 * Retire ce que WordPress ajoute à chaque page sans utilité pour le visiteur, et ferme les commentaires et XML-RPC.
 */
function imam_malik_clean_up(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'feed_links', 2 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

	add_filter( 'emoji_svg_url', '__return_false' );
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'comments_open', '__return_false', 20 );
	add_filter( 'pings_open', '__return_false', 20 );
}

/**
 * Lien d'inscription, ou chaîne vide tant qu'aucun cours n'est publié : il n'y aurait rien à choisir.
 */
function imam_malik_registration_url(): string {
	return Courses::catalogue()->is_empty() ? '' : Settings::registration_url();
}

/**
 * Page publiée à cette adresse, ou null.
 */
function imam_malik_page( string $slug ): ?WP_Post {
	$page = get_page_by_path( $slug );
	return $page instanceof WP_Post && 'publish' === $page->post_status ? $page : null;
}
