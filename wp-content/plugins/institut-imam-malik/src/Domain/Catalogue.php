<?php
/**
 * Les cours publiés, tels que la dernière copie de Madrasapp les donne.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core\Domain;

defined( 'ABSPATH' ) || exit;

final class Catalogue {

	/**
	 * Au-delà, les places restantes ne sont plus affichées : elles seraient fausses.
	 */
	public const SEATS_LIFETIME = 86400;

	/**
	 * @param array<int, Course> $courses Cours, par numéro.
	 */
	private function __construct( private readonly array $courses ) {}

	/**
	 * @param array<mixed> $rows    Cours reçus de Madrasapp.
	 * @param int          $updated Date de la copie.
	 * @param int          $now     Date du jour.
	 */
	public static function from_rows( array $rows, int $updated, int $now ): self {
		$courses = array();
		foreach ( $rows as $row ) {
			$course = Course::from_row( $row, $now - $updated <= self::SEATS_LIFETIME );
			if ( null !== $course ) {
				$courses[ $course->id ] = $course;
			}
		}
		return new self( $courses );
	}

	public function is_empty(): bool {
		return array() === $this->courses;
	}

	/**
	 * @return list<Course>
	 */
	public function all(): array {
		return array_values( $this->courses );
	}

	public function find( int $id ): ?Course {
		return $this->courses[ $id ] ?? null;
	}

	/**
	 * Aucune liste de matières ici : une matière ajoutée dans Madrasapp apparaît seule, avec son nom.
	 *
	 * @return array<string, list<Course>> Cours par matière, matières dans l'ordre alphabétique, cours sans matière à la fin.
	 */
	public function by_subject(): array {
		$subjects = array();
		foreach ( $this->courses as $course ) {
			$subjects[ $course->subject ][] = $course;
		}
		uksort( $subjects, array( new \Collator( 'fr_FR' ), 'compare' ) );

		if ( isset( $subjects[''] ) ) {
			$others = $subjects[''];
			unset( $subjects[''] );
			$subjects[ __( 'Autres cours', 'institut-imam-malik' ) ] = $others;
		}
		return $subjects;
	}

	/**
	 * @return list<Course>
	 */
	public function others_in_subject( Course $course ): array {
		return array_values(
			array_filter(
				$this->courses,
				static fn( Course $other ): bool => $other->id !== $course->id && $other->subject === $course->subject
			)
		);
	}
}
