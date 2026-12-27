<?php
/**
 * Créneaux : jour, heure, groupe.
 *
 * @package ImamMalik\Tests
 */

namespace ImamMalik\Tests;

use ImamMalik\Core\Domain\Slot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SlotTest extends TestCase {

	/**
	 * @return array<string, array{array<string, mixed>, string}>
	 */
	public static function readable_slots(): array {
		return array(
			'minutes rondes'    => array( self::row( 7, '10:00', '12:00' ), 'Dimanche, 10 h à 12 h' ),
			'minutes affichées' => array( self::row( 1, '19:30', '21:05' ), 'Lundi, 19 h 30 à 21 h 05' ),
			'zéro de tête'      => array( self::row( 6, '09:00', '09:45' ), 'Samedi, 9 h à 9 h 45' ),
			'secondes'          => array( self::row( 6, '09:00:00', '10:00:00' ), 'Samedi, 9 h à 10 h' ),
			'groupe tel quel'   => array( self::row( 2, '19:00', '20:30', 'Groupe Sœurs' ), 'Mardi, 19 h à 20 h 30 (Groupe Sœurs)' ),
		);
	}

	#[DataProvider( 'readable_slots' )]
	public function test_a_slot_is_written_in_plain_french( array $row, string $expected ): void {
		self::assertSame( $expected, str_replace( "\u{A0}", ' ', Slot::from_row( $row )->label() ) );
	}

	public function test_an_hour_is_never_cut_at_the_end_of_a_line(): void {
		self::assertSame( "19\u{A0}h\u{A0}30 à 21\u{A0}h", Slot::from_row( self::row( 1, '19:30', '21:00' ) )->hours );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function unreadable_slots(): array {
		return array(
			'jour inconnu'   => array( self::row( 8, '10:00', '12:00' ) ),
			'heure absente'  => array( self::row( 1, '', '12:00' ) ),
			'heure fausse'   => array( self::row( 1, '25:00', '26:00' ) ),
			'pas un tableau' => array( 'lundi' ),
		);
	}

	#[DataProvider( 'unreadable_slots' )]
	public function test_an_unreadable_slot_is_dropped( mixed $row ): void {
		self::assertNull( Slot::from_row( $row ) );
	}

	/**
	 * @return array{day: int, start: string, end: string, group: ?string}
	 */
	private static function row( int $day, string $start, string $end, ?string $group = null ): array {
		return compact( 'day', 'start', 'end', 'group' );
	}
}
