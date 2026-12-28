<?php
/**
 * Créneau de la semaine : un jour, une heure, parfois un groupe.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core\Domain;

defined( 'ABSPATH' ) || exit;

final class Slot {

	private function __construct(
		public readonly string $day,
		public readonly string $hours,
		public readonly string $group,
	) {}

	/**
	 * @param mixed $row Créneau reçu : day (1 pour lundi), start et end (« 19:30 »), group.
	 * @return self|null Null si le jour ou une heure est illisible : mieux vaut un créneau absent que faux.
	 */
	public static function from_row( mixed $row ): ?self {
		if ( ! is_array( $row ) ) {
			return null;
		}

		$day   = self::day_name( (int) ( $row['day'] ?? 0 ) );
		$start = self::hour( Text::from( $row['start'] ?? '' ) );
		$end   = self::hour( Text::from( $row['end'] ?? '' ) );
		if ( '' === $day || '' === $start || '' === $end ) {
			return null;
		}

		return new self(
			$day,
			/* translators: 1: heure de début, 2: heure de fin. */
			sprintf( __( '%1$s à %2$s', 'institut-imam-malik' ), $start, $end ),
			Text::from( $row['group'] ?? '' ),
		);
	}

	/**
	 * « Lundi, 19 h 30 à 21 h (Hommes) » : le nom du groupe reste écrit comme dans Madrasapp.
	 */
	public function label(): string {
		return "{$this->day}, {$this->hours}" . ( '' === $this->group ? '' : " ({$this->group})" );
	}

	private static function day_name( int $day ): string {
		return match ( $day ) {
			1       => __( 'Lundi', 'institut-imam-malik' ),
			2       => __( 'Mardi', 'institut-imam-malik' ),
			3       => __( 'Mercredi', 'institut-imam-malik' ),
			4       => __( 'Jeudi', 'institut-imam-malik' ),
			5       => __( 'Vendredi', 'institut-imam-malik' ),
			6       => __( 'Samedi', 'institut-imam-malik' ),
			7       => __( 'Dimanche', 'institut-imam-malik' ),
			default => '',
		};
	}

	/**
	 * « 19:30 » devient « 19 h 30 », « 21:00 » devient « 21 h », avec des espaces insécables.
	 */
	private static function hour( string $time ): string {
		if ( 1 !== preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)/', $time, $parts ) ) {
			return '';
		}
		return (int) $parts[1] . "\u{A0}h" . ( '00' === $parts[2] ? '' : "\u{A0}{$parts[2]}" );
	}
}
