<?php
/**
 * Un cours, tel que le site le dit : règles du § 3 de docs/cadrage.md.
 *
 * @package ImamMalik\Tests
 */

namespace ImamMalik\Tests;

use ImamMalik\Core\Domain\Course;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CourseTest extends TestCase {

	private const ROW = array(
		'id'    => 7,
		'name'  => 'Lire l’arabe',
		'price' => null,
		'seats' => null,
	);

	/**
	 * @return array<string, array{mixed, mixed, string}>
	 */
	public static function audiences(): array {
		$beginner = array(
			'code'  => 'debutant',
			'label' => 'Débutant',
		);
		return array(
			'enfants'              => array( 'enfant', $beginner, 'Enfants, débutant' ),
			'adultes'              => array( 'adulte', $beginner, 'Adultes, débutant' ),
			'tous'                 => array( 'mixte', $beginner, 'Adultes et enfants, débutant' ),
			'public inconnu'       => array( 'senior', $beginner, 'Débutant' ),
			'niveau en sigle'     => array( 'adulte', array( 'code' => 'a1', 'label' => 'A1' ), 'Adultes, A1' ), // phpcs:ignore
			'niveau accentué'     => array( 'adulte', array( 'code' => 'e', 'label' => 'Élémentaire' ), 'Adultes, élémentaire' ), // phpcs:ignore
			'niveau non renseigné' => array( 'adulte', array( 'code' => null, 'label' => 'Non renseigné' ), 'Adultes' ), // phpcs:ignore
			'rien'                 => array( null, null, '' ),
		);
	}

	#[DataProvider( 'audiences' )]
	public function test_audience_and_level( mixed $audience, mixed $level, string $expected ): void {
		self::assertSame( $expected, self::course( compact( 'audience', 'level' ) )->audience_and_level() );
	}

	/**
	 * @return array<string, array{mixed, string, bool}>
	 */
	public static function seats(): array {
		return array(
			'non limitées' => array( null, '', false ),
			'aucune'       => array( array( 'left' => 0 ), 'Complet', true ),
			'une'          => array( array( 'left' => 1 ), '1 place', false ),
			'plusieurs'    => array( array( 'left' => 6 ), '6 places', false ),
		);
	}

	#[DataProvider( 'seats' )]
	public function test_seats( mixed $seats, string $label, bool $is_full ): void {
		$course = self::course( compact( 'seats' ) );
		self::assertSame( $label, $course->seats() );
		self::assertSame( $is_full, $course->is_full() );
	}

	public function test_old_seats_are_not_shown(): void {
		$course = Course::from_row( array( 'seats' => array( 'left' => 0 ) ) + self::ROW, false );
		self::assertSame( '', $course->seats() );
		self::assertFalse( $course->is_full() );
	}

	/**
	 * @return array<string, array{mixed, string}>
	 */
	public static function prices(): array {
		$price = static fn( float $amount, string $currency = 'EUR' ): array => compact( 'amount', 'currency' ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- lus par compact().
		return array(
			'absent : surtout pas « gratuit »' => array( null, '' ),
			'nul'                              => array( $price( 0 ), '' ),
			'rond'                             => array( $price( 25 ), '25 € par séance' ),
			'centimes'                         => array( $price( 25.5 ), '25,50 € par séance' ),
			'autre monnaie'                    => array( $price( 1200, 'MAD' ), '1 200 MAD par séance' ),
		);
	}

	#[DataProvider( 'prices' )]
	public function test_price( mixed $price, string $expected ): void {
		self::assertSame( $expected, str_replace( "\u{A0}", ' ', self::course( compact( 'price' ) )->price() ) );
	}

	public function test_the_description_keeps_its_line_breaks(): void {
		self::assertSame( "Un.\n\nDeux.", self::course( array( 'description' => "Un.\n\nDeux.\n" ) )->description );
	}

	public function test_received_text_is_kept_as_is_for_the_page_to_escape(): void {
		self::assertSame( '<script>alert(1)</script>', self::course( array( 'name' => '<script>alert(1)</script>' ) )->name );
	}

	public function test_groups_are_shown_only_when_there_are_some(): void {
		$slot = static fn( ?string $group ): array => array(
			'day'   => 1,
			'start' => '10:00',
			'end'   => '11:00',
			'group' => $group,
		);
		self::assertFalse( self::course( array( 'slots' => array( $slot( null ) ) ) )->has_groups() );
		self::assertTrue( self::course( array( 'slots' => array( $slot( null ), $slot( 'Femmes' ) ) ) )->has_groups() );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function unusable_rows(): array {
		return array(
			'sans numéro'    => array( array( 'name' => 'Arabe' ) ),
			'sans nom'       => array( array( 'id' => 3, 'name' => ' ' ) ), // phpcs:ignore
			'pas un tableau' => array( 'Arabe' ),
		);
	}

	#[DataProvider( 'unusable_rows' )]
	public function test_an_unusable_course_is_dropped( mixed $row ): void {
		self::assertNull( Course::from_row( $row ) );
	}

	public function test_malformed_fields_do_not_break_the_page(): void {
		$course = self::course(
			array(
				'description' => array( 'x' ),
				'category'    => 'arabe',
				'level'       => 3,
				'price'       => 'cher',
				'seats'       => 'beaucoup',
				'slots'       => 'lundi',
			)
		);
		self::assertSame( array( '', '', '', '', array() ), array( $course->description, $course->subject, $course->price(), $course->seats(), $course->slots ) );
	}

	/**
	 * @param array<string, mixed> $row Champs à changer.
	 */
	private static function course( array $row ): Course {
		return Course::from_row( $row + self::ROW );
	}
}
