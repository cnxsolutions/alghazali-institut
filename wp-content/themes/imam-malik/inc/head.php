<?php
/**
 * Ce que lisent les moteurs de recherche et les messageries : description, adresse, image de partage, données structurées.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\CoursePages;
use ImamMalik\Core\Settings;

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', 'imam_malik_head_tags', 2 );
add_filter( 'get_site_icon_url', 'imam_malik_icon' );

/**
 * Icône du site, tant que l'institut n'en a pas choisi une dans les réglages.
 */
function imam_malik_icon( string $url ): string {
	return '' === $url ? get_theme_file_uri( 'images/icone.png' ) : $url;
}

function imam_malik_head_tags(): void {
	if ( is_404() ) {
		return;
	}

	$description = imam_malik_description();
	$url         = imam_malik_canonical_url();
	if ( ! is_singular() ) {
		// Pour une page WordPress, rel_canonical() l'écrit déjà.
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	}
	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}

	$shared = array(
		'og:type'        => 'website',
		'og:locale'      => 'fr_FR',
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:title'       => wp_get_document_title(),
		'og:description' => $description,
		'og:url'         => $url,
		'og:image'       => get_theme_file_uri( 'images/partage.png' ),
	);
	foreach ( array_filter( $shared ) as $property => $content ) {
		// Le titre arrive déjà échappé par WordPress : esc_attr() ne l'échappe pas deux fois.
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}

	$data = imam_malik_structured_data( $description );
	if ( array() !== $data ) {
		wp_print_inline_script_tag( (string) wp_json_encode( array( '@context' => 'https://schema.org' ) + $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), array( 'type' => 'application/ld+json' ) );
	}
}

function imam_malik_canonical_url(): string {
	$course = CoursePages::current();
	if ( null !== $course ) {
		return CoursePages::url( $course );
	}
	return is_singular() ? (string) get_permalink() : home_url( '/' );
}

/**
 * 155 signes au plus : au-delà, Google coupe.
 */
function imam_malik_description(): string {
	$course = CoursePages::current();
	$text   = match ( true ) {
		null !== $course && '' !== $course->description => $course->description,
		null !== $course                                => implode( '. ', array_filter( array( $course->name, $course->audience_and_level() ) ) ) . '.',
		is_singular()                                   => (string) ( get_post()->post_excerpt ? get_post()->post_excerpt : get_post()->post_content ),
		default                                         => get_bloginfo( 'description', 'display' ),
	};
	$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
	return mb_strlen( $text ) > 155 ? preg_replace( '/\s+\S*$/u', '', mb_substr( $text, 0, 154 ) ) . '…' : $text;
}

/**
 * L'institut sur l'accueil, le cours sur sa fiche. Google exige une description : un cours sans texte n'en a pas.
 *
 * @return array<string, mixed>
 */
function imam_malik_structured_data( string $description ): array {
	$institute = array(
		'@type' => 'EducationalOrganization',
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	$course    = CoursePages::current();

	if ( null !== $course && '' !== $course->description ) {
		return array(
			'@type'       => 'Course',
			'name'        => $course->name,
			'description' => $description,
			'url'         => CoursePages::url( $course ),
			'provider'    => $institute,
		);
	}
	if ( is_front_page() ) {
		return $institute + array_filter(
			array(
				'logo'      => get_theme_file_uri( 'images/icone.png' ),
				'email'     => Settings::email(),
				'telephone' => Settings::phone(),
				'address'   => Settings::address(),
			)
		);
	}
	return array();
}
