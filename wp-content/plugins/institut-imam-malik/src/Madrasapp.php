<?php
/**
 * Lecture des cours dans Madrasapp, toutes les 5 minutes, par la tâche planifiée du serveur.
 *
 * La copie locale n'est remplacée que par une réponse complète et lisible : en cas de panne, le site garde la dernière.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

use ImamMalik\Core\Domain\Catalogue;

defined( 'ABSPATH' ) || exit;

final class Madrasapp implements Hookable {

	private const HOOK     = 'iim_refresh_courses';
	private const SCHEDULE = 'iim_five_minutes';
	private const API      = 'https://app.madrasapp.com/api/public/v1/organisations/%s/courses';

	/**
	 * Plafond de sécurité : Madrasapp envoie 50 cours par page.
	 */
	private const MAX_PAGES = 10;

	public function register(): void {
		add_filter( 'cron_schedules', array( $this, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- une requête légère, pour des places à jour.
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( self::HOOK, array( $this, 'refresh' ) );
		add_action( 'add_option_' . Settings::OPTION, array( $this, 'on_first_settings' ), 10, 2 );
		add_action( 'update_option_' . Settings::OPTION, array( $this, 'on_settings_change' ), 10, 2 );
		add_filter( 'alghazali_sante', array( $this, 'report_health' ) );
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
		if ( '' !== Settings::organisation() && false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), self::SCHEDULE, self::HOOK );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public function on_first_settings( string $option, mixed $settings ): void {
		$this->on_settings_change( array(), $settings );
	}

	/**
	 * Un autre institut : les cours du précédent ne valent plus rien.
	 */
	public function on_settings_change( mixed $before, mixed $after ): void {
		if ( ( $before['organisation'] ?? '' ) === ( $after['organisation'] ?? '' ) ) {
			return;
		}
		Courses::forget();
		self::unschedule();
		$this->schedule();
		$this->refresh();
	}

	public function refresh(): void {
		if ( '' === Settings::organisation() ) {
			return;
		}

		$rows = self::fetch( Settings::organisation() );
		if ( is_wp_error( $rows ) ) {
			Courses::keep_with_error( $rows->get_error_message() );
			return;
		}
		Courses::store( $rows );
	}

	/**
	 * Une copie trop vieille se voit dans /up, sans le faire échouer : le site, lui, fonctionne.
	 *
	 * @param array<string, mixed> $details Informations déjà données par /up.
	 * @return array<string, mixed>
	 */
	public function report_health( array $details ): array {
		$details['cours'] = match ( true ) {
			'' === Settings::organisation() => 'non_relies',
			Courses::is_stale()             => 'perimes',
			default                         => 'a_jour',
		};
		return $details;
	}

	/**
	 * Tous les cours publiés d'un institut, lus maintenant.
	 *
	 * @return array<mixed>|\WP_Error
	 */
	public static function fetch( string $organisation ): array|\WP_Error {
		$rows = array();
		$page = 1;
		do {
			$body = self::read( $organisation, $page );
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			array_push( $rows, ...array_values( $body['data'] ) );
		} while ( $page++ < min( self::MAX_PAGES, (int) ( $body['meta']['last_page'] ?? 1 ) ) );

		// Des cours reçus, mais aucun lisible : le format a changé.
		if ( array() !== $rows && Catalogue::from_rows( $rows, time(), time() )->is_empty() ) {
			return new \WP_Error( 'iim_madrasapp', __( 'Madrasapp a répondu dans un format inconnu.', 'institut-imam-malik' ) );
		}
		return $rows;
	}

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function read( string $organisation, int $page ): array|\WP_Error {
		$response = wp_safe_remote_get(
			add_query_arg( 'page', $page, sprintf( self::API, rawurlencode( $organisation ) ) ),
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return new \WP_Error( 'iim_madrasapp', __( 'Madrasapp ne connaît pas cet identifiant.', 'institut-imam-malik' ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body['data'] ?? null ) ) {
			/* translators: %d: code de réponse HTTP. */
			return new \WP_Error( 'iim_madrasapp', sprintf( __( 'Madrasapp n’a pas répondu correctement (code %d).', 'institut-imam-malik' ), $code ) );
		}
		return $body;
	}
}
