<?php
/**
 * Adresses des cours, pour le plan du site de WordPress.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

use ImamMalik\Core\Domain\Course;

defined( 'ABSPATH' ) || exit;

final class CourseSitemap extends \WP_Sitemaps_Provider {

	public const NAME = 'cours';

	public function __construct() {
		$this->name        = self::NAME;
		$this->object_type = self::NAME;
	}

	/**
	 * Une seule page : Madrasapp::MAX_PAGES limite la copie à 500 cours, WordPress en accepte 2000 par page.
	 *
	 * @param int    $page_num       Numéro de page.
	 * @param string $object_subtype Inutilisé.
	 * @return list<array{loc: string}>
	 */
	public function get_url_list( $page_num, $object_subtype = '' ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- signature de WordPress.
		return array_map( static fn( Course $course ): array => array( 'loc' => CoursePages::url( $course ) ), Courses::catalogue()->all() );
	}

	/**
	 * @param string $object_subtype Inutilisé.
	 */
	public function get_max_num_pages( $object_subtype = '' ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- signature de WordPress.
		return Courses::catalogue()->is_empty() ? 0 : 1;
	}
}
