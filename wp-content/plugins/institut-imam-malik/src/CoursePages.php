<?php
/**
 * Adresse d'un cours : /cours/<nom>-<numéro>/. Le numéro fait foi, un cours renommé redirige vers sa nouvelle adresse.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

use ImamMalik\Core\Domain\Course;

defined( 'ABSPATH' ) || exit;

final class CoursePages implements Hookable {

	private const QUERY_VAR = 'iim_course';

	public function register(): void {
		add_action( 'init', array( $this, 'add_rewrite_rule' ) );
		add_filter( 'query_vars', array( $this, 'add_query_var' ) );
		add_action( 'parse_query', array( $this, 'leave_home' ) );
		add_filter( 'posts_pre_query', array( $this, 'skip_posts' ), 10, 2 );
		add_filter( 'pre_handle_404', array( $this, 'skip_404' ) );
		// Avant redirect_canonical (10), qui ne connaît pas ces adresses.
		add_action( 'template_redirect', array( $this, 'redirect_or_404' ), 5 );
		add_filter( 'template_include', array( $this, 'template' ) );
		add_filter( 'document_title_parts', array( $this, 'title' ) );
	}

	public static function url( Course $course ): string {
		$slug = ltrim( sanitize_title( $course->name ) . '-' . $course->id, '-' );
		return home_url( user_trailingslashit( "/cours/{$slug}" ) );
	}

	/**
	 * Cours de la page demandée.
	 */
	public static function current(): ?Course {
		return self::is_course_query() ? Courses::catalogue()->find( (int) get_query_var( self::QUERY_VAR ) ) : null;
	}

	public function add_rewrite_rule(): void {
		add_rewrite_rule( '^cours/(?:[^/]*-)?(\d+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
	}

	/**
	 * @param list<string> $vars Paramètres d'adresse connus de WordPress.
	 * @return list<string>
	 */
	public function add_query_var( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Sans contenu WordPress derrière elle, la page d'un cours passerait pour l'accueil du blog.
	 */
	public function leave_home( \WP_Query $query ): void {
		if ( $query->is_main_query() && '' !== (string) $query->get( self::QUERY_VAR ) ) {
			$query->is_home = false;
		}
	}

	/**
	 * Un cours n'est pas un article : aucune requête à faire.
	 *
	 * @param array<mixed>|null $posts Articles déjà trouvés.
	 * @return array<mixed>|null
	 */
	public function skip_posts( ?array $posts, \WP_Query $query ): ?array {
		return $query->is_main_query() && '' !== (string) $query->get( self::QUERY_VAR ) ? array() : $posts;
	}

	/**
	 * Sans article, WordPress conclurait à une page introuvable : redirect_or_404() en décide.
	 */
	public function skip_404( bool $handled ): bool {
		return $handled || self::is_course_query();
	}

	public function redirect_or_404(): void {
		if ( ! self::is_course_query() ) {
			return;
		}

		$course = self::current();
		if ( null === $course ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$url = self::url( $course );
		if ( self::path( $url ) !== self::path( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) ) ) {
			wp_safe_redirect( $url, 301 );
			exit;
		}
	}

	public function template( string $template ): string {
		$course_template = null === self::current() ? '' : locate_template( 'course.php' );
		return '' === $course_template ? $template : $course_template;
	}

	/**
	 * @param array<string, string> $parts Morceaux du titre de la page.
	 * @return array<string, string>
	 */
	public function title( array $parts ): array {
		$course = self::current();
		return null === $course ? $parts : array( 'title' => $course->name ) + $parts;
	}

	public static function is_course_query(): bool {
		return '' !== (string) get_query_var( self::QUERY_VAR );
	}

	/**
	 * Décodé : un nom en arabe s'écrit « %d8 » dans WordPress et « %D8 » dans certains navigateurs.
	 */
	private static function path( string $url ): string {
		return rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}
}
