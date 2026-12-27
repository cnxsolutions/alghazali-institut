<?php
/**
 * Cours publiés dans Madrasapp : copie locale, rafraîchie par la tâche planifiée.
 *
 * Aucune page n'interroge Madrasapp : un visiteur n'attend jamais une autre application, et la
 * dernière copie reçue reste affichée si elle ne répond plus.
 *
 * @package AlGhazzali\Core
 */

namespace AlGhazzali\Core\Madrasapp;

use AlGhazzali\Core\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Un cours : array{name: string, price: float, currency: string, seats: int|null, slots: list<array{day: int, start: string, end: string, group: string}>}
 */
final class Catalogue implements Hookable {

	public const URL_OPTION = 'ag_madrasapp_url';

	private const COPY_OPTION = 'ag_madrasapp_courses';
	private const HOOK        = 'ag_madrasapp_refresh';
	private const SCHEDULE    = 'ag_five_minutes';

	// Plafond de sécurité : 50 cours par page côté Madrasapp.
	private const MAX_PAGES = 4;

	public function register(): void {
		add_filter( 'cron_schedules', array( $this, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- une requête légère, pour des places restantes à jour.
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( self::HOOK, array( $this, 'refresh' ) );
		add_action( 'add_option_' . self::URL_OPTION, array( $this, 'restart' ) );
		add_action( 'update_option_' . self::URL_OPTION, array( $this, 'restart' ) );
	}

	/**
	 * @param array<string, array{interval: int, display: string}> $schedules Fréquences connues de WordPress.
	 * @return array<string, array{interval: int, display: string}>
	 */
	public function add_schedule( array $schedules ): array {
		$schedules[ self::SCHEDULE ] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => 'Madrasapp : toutes les 5 minutes',
		);
		return $schedules;
	}

	public function schedule(): void {
		if ( self::is_connected() && false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), self::SCHEDULE, self::HOOK );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Nouvelle adresse : les cours de l'ancienne ne valent plus rien.
	 */
	public function restart(): void {
		delete_option( self::COPY_OPTION );
		if ( self::is_connected() ) {
			$this->refresh();
			return;
		}
		self::unschedule();
	}

	/**
	 * Remplace la copie seulement si toutes les pages ont été lues ; sinon, garde l'ancienne et note l'erreur.
	 */
	public function refresh(): void {
		if ( ! self::is_connected() ) {
			return;
		}

		$courses = array();
		$page    = 1;
		do {
			$body = self::read( $page );
			if ( is_wp_error( $body ) ) {
				update_option( self::COPY_OPTION, array( 'error' => $body->get_error_message() ) + self::copy() );
				return;
			}
			foreach ( $body['data'] as $row ) {
				if ( is_array( $row ) && (int) ( $row['id'] ?? 0 ) > 0 ) {
					$courses[ (int) $row['id'] ] = self::clean( $row );
				}
			}
		} while ( $page++ < min( self::MAX_PAGES, (int) ( $body['meta']['last_page'] ?? 1 ) ) );

		update_option(
			self::COPY_OPTION,
			array(
				'courses' => $courses,
				'updated' => time(),
				'error'   => '',
			)
		);
	}

	public static function is_connected(): bool {
		return '' !== (string) get_option( self::URL_OPTION, '' );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function find( int $course_id ): ?array {
		return self::copy()['courses'][ $course_id ] ?? null;
	}

	/**
	 * Cours proposés dans la saisie des niveaux.
	 *
	 * @return array<int, string>
	 */
	public static function choices(): array {
		return array_map( static fn( array $course ): string => $course['name'], self::copy()['courses'] );
	}

	/**
	 * @return array{courses: array<int, array<string, mixed>>, updated: int, error: string}
	 */
	public static function copy(): array {
		$copy = get_option( self::COPY_OPTION, array() );
		return ( is_array( $copy ) ? $copy : array() ) + array(
			'courses' => array(),
			'updated' => 0,
			'error'   => '',
		);
	}

	/**
	 * « 25 € / séance », ou chaîne vide si le cours ne porte pas de prix.
	 *
	 * @param array<string, mixed> $course Cours.
	 */
	public static function price_label( array $course ): string {
		if ( $course['price'] <= 0 ) {
			return '';
		}
		$decimals = floor( $course['price'] ) === $course['price'] ? 0 : 2;
		/* translators: 1: montant, 2: devise. */
		return sprintf( __( '%1$s %2$s / séance', 'al-ghazzali-institut' ), number_format_i18n( $course['price'], $decimals ), 'EUR' === $course['currency'] ? '€' : $course['currency'] );
	}

	/**
	 * « 4 places restantes », « Complet : liste d'attente », ou chaîne vide si le nombre de places n'est pas limité.
	 *
	 * @param array<string, mixed> $course Cours.
	 */
	public static function seats_label( array $course ): string {
		if ( null === $course['seats'] ) {
			return '';
		}
		if ( 0 === $course['seats'] ) {
			return __( 'Complet : liste d’attente', 'al-ghazzali-institut' );
		}
		/* translators: %d: nombre de places. */
		return sprintf( _n( '%d place restante', '%d places restantes', $course['seats'], 'al-ghazzali-institut' ), $course['seats'] );
	}

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function read( int $page ): array|\WP_Error {
		$response = wp_safe_remote_get(
			add_query_arg( 'page', $page, (string) get_option( self::URL_OPTION ) ),
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) || ! is_array( $body['data'] ?? null ) ) {
			/* translators: %d: code de réponse HTTP. */
			return new \WP_Error( 'ag_madrasapp', sprintf( __( 'Réponse inattendue de Madrasapp (code %d).', 'al-ghazzali-institut' ), $code ) );
		}
		return $body;
	}

	/**
	 * Ne garde que ce que le site affiche, au type attendu.
	 *
	 * @param array<string, mixed> $row Cours reçu.
	 * @return array<string, mixed>
	 */
	private static function clean( array $row ): array {
		$slots = array();
		foreach ( is_array( $row['slots'] ?? null ) ? $row['slots'] : array() as $slot ) {
			$slots[] = array(
				'day'   => (int) ( $slot['day'] ?? 0 ),
				'start' => self::text( $slot['start'] ?? '' ),
				'end'   => self::text( $slot['end'] ?? '' ),
				'group' => self::text( $slot['group'] ?? '' ),
			);
		}
		return array(
			'name'     => self::text( $row['name'] ?? '' ),
			'price'    => (float) ( $row['price']['amount'] ?? 0 ),
			'currency' => self::text( $row['price']['currency'] ?? '' ),
			'seats'    => isset( $row['seats']['left'] ) ? max( 0, (int) $row['seats']['left'] ) : null,
			'slots'    => $slots,
		);
	}

	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}
}
