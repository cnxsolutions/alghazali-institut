<?php
/**
 * Un cours publié dans Madrasapp, et la façon dont le site le dit.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core\Domain;

defined( 'ABSPATH' ) || exit;

final class Course {

	/**
	 * @param list<Slot> $slots Créneaux de la semaine.
	 */
	private function __construct(
		public readonly int $id,
		public readonly string $name,
		public readonly string $description,
		public readonly string $subject,
		public readonly array $slots,
		private readonly string $audience,
		private readonly string $level,
		private readonly float $price,
		private readonly string $currency,
		private readonly ?int $seats_left,
	) {}

	/**
	 * @param mixed $row              Cours reçu.
	 * @param bool  $seats_are_recent Faux quand la copie est trop vieille : les places seraient fausses.
	 * @return self|null Null si le cours n'a ni numéro ni nom.
	 */
	public static function from_row( mixed $row, bool $seats_are_recent = true ): ?self {
		$id   = is_array( $row ) ? (int) ( $row['id'] ?? 0 ) : 0;
		$name = is_array( $row ) ? Text::from( $row['name'] ?? '' ) : '';
		if ( $id <= 0 || '' === $name ) {
			return null;
		}

		$slots = is_array( $row['slots'] ?? null ) ? $row['slots'] : array();

		return new self(
			id: $id,
			name: $name,
			description: Text::from( $row['description'] ?? '' ),
			subject: self::choice( $row['category'] ?? null ),
			slots: array_values( array_filter( array_map( Slot::from_row( ... ), $slots ) ) ),
			audience: Text::from( $row['audience'] ?? '' ),
			level: self::choice( $row['level'] ?? null ),
			price: (float) ( $row['price']['amount'] ?? 0 ),
			currency: Text::from( $row['price']['currency'] ?? '' ),
			seats_left: $seats_are_recent && isset( $row['seats']['left'] ) ? max( 0, (int) $row['seats']['left'] ) : null,
		);
	}

	/**
	 * « Adultes, débutant ».
	 */
	public function audience_and_level(): string {
		$audience = match ( $this->audience ) {
			'enfant' => __( 'Enfants', 'institut-imam-malik' ),
			'adulte' => __( 'Adultes', 'institut-imam-malik' ),
			'mixte'  => __( 'Adultes et enfants', 'institut-imam-malik' ),
			default  => '',
		};

		if ( '' === $audience || '' === $this->level ) {
			return $audience . $this->level;
		}
		return "{$audience}, " . self::lower_first( $this->level );
	}

	/**
	 * « 6 places », « Complet », ou rien si le nombre de places n'est pas limité ou pas connu.
	 */
	public function seats(): string {
		return match ( $this->seats_left ) {
			null    => '',
			0       => __( 'Complet', 'institut-imam-malik' ),
			/* translators: %d: nombre de places restantes. */
			default => sprintf( _n( '%d place', '%d places', $this->seats_left, 'institut-imam-malik' ), $this->seats_left ),
		};
	}

	/**
	 * Un cours complet garde une liste d'attente : Madrasapp ne limite les places qu'aux cours qui en ont une.
	 */
	public function is_full(): bool {
		return 0 === $this->seats_left;
	}

	/**
	 * « 25 € par séance », ou rien : un prix absent ne veut pas dire que le cours est gratuit.
	 */
	public function price(): string {
		if ( $this->price <= 0 ) {
			return '';
		}
		$decimals = floor( $this->price ) === $this->price ? 0 : 2;
		$amount   = number_format( $this->price, $decimals, ',', "\u{A0}" );
		/* translators: %s: montant et devise. */
		return sprintf( __( '%s par séance', 'institut-imam-malik' ), $amount . "\u{A0}" . ( 'EUR' === $this->currency ? '€' : $this->currency ) );
	}

	public function has_groups(): bool {
		return array() !== array_filter( $this->slots, static fn( Slot $slot ): bool => '' !== $slot->group );
	}

	/**
	 * Matière ou niveau : sans code, Madrasapp envoie « Non renseigné », qu'on n'affiche pas.
	 */
	private static function choice( mixed $choice ): string {
		return is_array( $choice ) && '' !== Text::from( $choice['code'] ?? '' ) ? Text::from( $choice['label'] ?? '' ) : '';
	}

	/**
	 * « Débutant » devient « débutant », mais « A1 » reste « A1 ».
	 */
	private static function lower_first( string $label ): string {
		return 1 === preg_match( '/^\p{Lu}\p{Ll}/u', $label )
			? mb_strtolower( mb_substr( $label, 0, 1 ) ) . mb_substr( $label, 1 )
			: $label;
	}
}
