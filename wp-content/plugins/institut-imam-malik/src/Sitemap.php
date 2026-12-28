<?php
/**
 * Plan du site : l'accueil, les pages de texte et les cours, rien d'autre.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

final class Sitemap implements Hookable {

	public function register(): void {
		add_action( 'init', array( $this, 'add_courses' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'keep_pages_only' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'keep_page_type_only' ) );
	}

	public function add_courses(): void {
		wp_register_sitemap_provider( CourseSitemap::NAME, new CourseSitemap() );
	}

	/**
	 * Sans ce filtre, WordPress publierait aussi la liste des comptes et des catégories.
	 */
	public function keep_pages_only( mixed $provider, string $name ): mixed {
		return in_array( $name, array( 'posts', CourseSitemap::NAME ), true ) ? $provider : false;
	}

	/**
	 * @param array<string, \WP_Post_Type> $types Types de contenu publics.
	 * @return array<string, \WP_Post_Type>
	 */
	public function keep_page_type_only( array $types ): array {
		return array_intersect_key( $types, array( 'page' => true ) );
	}
}
