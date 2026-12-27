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
		self::save( $rows, time(), '' );
	}

	/**
	 * Madrasapp n'a pas répondu : les cours restent, avec leur date.
	 */
	public static function keep_with_error( string $error ): void {
		$copy = self::copy();
		self::save( $copy['rows'], $copy['updated'], $error );
	}

	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Date de la dernière copie réussie, ou 0.
	 */
	public static function updated(): int {
		return self::copy()['updated'];
	}

	/**
	 * Raison de l'échec de la dernière lecture, ou chaîne vide.
	 */
	public static function error(): string {
		return self::copy()['error'];
	}

	public static function is_stale(): bool {
		return time() - self::updated() > Catalogue::SEATS_LIFETIME;
	}

	/**
	 * @param array<mixed> $rows Cours, au format de l'API de Madrasapp.
	 */
	private static function save( array $rows, int $updated, string $error ): void {
		update_option(
			self::OPTION,
			array(
				'rows'    => $rows,
				'updated' => $updated,
				'error'   => $error,
			),
			false
		);
	}

	/**
	 * @return array{rows: array<mixed>, updated: int, error: string}
	 */
	private static function copy(): array {
		$copy = get_option( self::OPTION );
		return array(
			'rows'    => is_array( $copy['rows'] ?? null ) ? $copy['rows'] : array(),
			'updated' => (int) ( $copy['updated'] ?? 0 ),
			'error'   => (string) ( $copy['error'] ?? '' ),
		);
	}
}
