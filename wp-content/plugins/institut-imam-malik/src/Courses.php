<?php
/**
 * Copie locale des cours de Madrasapp. Les pages ne lisent qu'elle : un visiteur n'attend jamais une autre application.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

use ImamMalik\Core\Domain\Catalogue;

defined( 'ABSPATH' ) || exit;

final class Courses {

	private const OPTION = 'iim_courses';

	public static function catalogue(): Catalogue {
		$copy = self::copy();
		return Catalogue::from_rows( $copy['rows'], $copy['updated'], time() );
	}

	/**
	 * @param array<mixed> $rows Cours, au format de l'API de Madrasapp.
	 */
	public static function store( array $rows ): void {
		update_option(
			self::OPTION,
			array(
				'rows'    => $rows,
				'updated' => time(),
			),
			false
		);
	}

	/**
	 * @return array{rows: array<mixed>, updated: int}
	 */
	private static function copy(): array {
		$copy = get_option( self::OPTION );
		return array(
			'rows'    => is_array( $copy['rows'] ?? null ) ? $copy['rows'] : array(),
			'updated' => (int) ( $copy['updated'] ?? 0 ),
		);
	}
}
