<?php
/**
 * Liste des cours : rangement par matière et âge de la copie.
 *
 * @package ImamMalik\Tests
 */

namespace ImamMalik\Tests;

use ImamMalik\Core\Domain\Catalogue;
use ImamMalik\Core\Domain\Course;
use PHPUnit\Framework\TestCase;

final class CatalogueTest extends TestCase {

	private const NOW = 1_800_000_000;

	public function test_the_example_courses_are_sorted_by_subject(): void {
		$names = array_map(
			static fn( array $courses ): array => array_map( static fn( Course $course ): int => $course->id, $courses ),
			self::examples()->by_subject()
		);
		self::assertSame(
			array(
				'Coran'                => array( 13, 15 ),
				'Langue arabe'         => array( 12, 14 ),
				'Sciences religieuses' => array( 11, 16 ),
			),
			$names
		);
	}

	public function test_an_unknown_subject_appears_alone_with_its_name(): void {
		$catalogue = self::catalogue( self::row( 1, 'Zoologie' ), self::row( 2, 'Éloquence' ), self::row( 3, '' ), self::row( 4, 'Fiqh' ) );
		self::assertSame( array( 'Éloquence', 'Fiqh', 'Zoologie', 'Autres cours' ), array_keys( $catalogue->by_subject() ) );
	}

	public function test_other_courses_of_the_same_subject(): void {
		$catalogue = self::examples();
		$others    = $catalogue->others_in_subject( $catalogue->find( 14 ) );
		self::assertSame( array( 12 ), array_map( static fn( Course $course ): int => $course->id, $others ) );
	}

	public function test_without_any_course(): void {
		self::assertTrue( self::catalogue()->is_empty() );
		self::assertSame( array(), self::catalogue()->by_subject() );
		self::assertNull( self::examples()->find( 999 ) );
	}

	public function test_seats_disappear_when_the_copy_is_older_than_a_day(): void {
		self::assertSame( '6 places', self::examples( 86400 )->find( 14 )->seats() );
		self::assertSame( '', self::examples( 86401 )->find( 14 )->seats() );
	}

	private static function examples( int $age = 0 ): Catalogue {
		$json = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/exemples/cours.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local.
		return Catalogue::from_rows( $json['data'], self::NOW - $age, self::NOW );
	}

	private static function catalogue( mixed ...$rows ): Catalogue {
		return Catalogue::from_rows( $rows, self::NOW, self::NOW );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function row( int $id, string $subject ): array {
		return array(
			'id'       => $id,
			'name'     => "Cours {$id}",
			'category' => array(
				'code'  => $subject,
				'label' => $subject,
			),
		);
	}
}
