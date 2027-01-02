<?php
/**
 * Passage de l'ancien site « Al Ghazali » au nouveau, et retour.
 *
 * Rien n'est supprimé : les anciens contenus passent en brouillon, et l'état d'avant est gardé dans une option,
 * qui permet de tout remettre. Lancée par tools/basculer.php (production) et tools/apercu-local.php (poste).
 *
 * @package ImamMalik
 */

use ImamMalik\Core\Domain\Catalogue;
use ImamMalik\Core\Madrasapp;
use ImamMalik\Core\Settings;
use ImamMalik\Core\SettingsPage;

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once WP_PLUGIN_DIR . '/institut-imam-malik/src/autoload.php';
require_once __DIR__ . '/pages-institut.php';

final class Iim_Bascule {

	private const BEFORE     = 'iim_avant_bascule';
	private const OLD_PLUGIN = 'al-ghazzali-institut/al-ghazzali-institut.php';
	private const NEW_PLUGIN = 'institut-imam-malik/institut-imam-malik.php';
	private const NEW_THEME  = 'imam-malik';
	private const OLD_TYPES  = array( 'page', 'post', 'ag_course', 'ag_teacher', 'ag_event' );
	private const NAME       = 'Institut Imam Malik';
	private const TAGLINE    = 'Cours d’arabe, de Coran et de sciences religieuses, pour les adultes et les enfants';
	private const REQUIRED   = array(
		'organisation' => 'identifiant de l’institut dans Madrasapp',
		'email'        => 'e-mail de contact',
		'phone'        => 'téléphone, obligatoire dans les mentions légales',
	);

	/**
	 * Options remplacées par la bascule, remises telles quelles au retour.
	 */
	private const OPTIONS = array( 'template', 'stylesheet', 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy' );

	/**
	 * @param array<string, string> $settings Les six réglages de l'écran « Institut ».
	 * @param array<string, string> $legal    Les faits de IIM_LEGAL_FACTS, et « numero » s'il existe.
	 */
	public function __construct( private readonly array $settings, private readonly array $legal ) {}

	/**
	 * Ce qui n'empêche pas d'ouvrir, mais doit être voulu. Rempli par problems(), qui interroge Madrasapp.
	 *
	 * @var list<string>
	 */
	private array $notices = array();

	/**
	 * @return list<string>
	 */
	public function notices(): array {
		return $this->notices;
	}

	public static function is_done(): bool {
		return false !== get_option( self::BEFORE );
	}

	/**
	 * Ce qui empêche d'ouvrir le nouveau site, en clair. Vide : tout est prêt. Ne modifie rien.
	 *
	 * @return list<string>
	 */
	public function problems(): array {
		$problems      = array();
		$this->notices = array();
		foreach ( IIM_LEGAL_FACTS as $key => $label ) {
			$value = trim( (string) ( $this->legal[ $key ] ?? '' ) );
			if ( '' === $value || str_contains( $value, '[' ) ) {
				$problems[] = "Mentions légales : il manque « $key » ($label).";
			}
		}
		$number = trim( (string) ( $this->legal['numero'] ?? '' ) );
		if ( str_contains( $number, '[' ) ) {
			$problems[] = 'Mentions légales : « numero » est encore à compléter, ou à laisser vide.';
		} elseif ( '' === $number ) {
			$this->notices[] = 'Mentions légales sans numéro : permis seulement si l’éditeur n’est inscrit à aucun registre (RNA, SIREN).';
		}

		$settings = $this->clean_settings();
		foreach ( get_settings_errors( Settings::OPTION ) as $error ) {
			$problems[] = $error['message'];
		}
		foreach ( self::REQUIRED as $key => $label ) {
			if ( '' === $settings[ $key ] ) {
				$problems[] = "Réglages : il manque « $key » ($label).";
			}
		}

		if ( '' !== $settings['organisation'] ) {
			$rows = Madrasapp::fetch( $settings['organisation'] );
			if ( is_wp_error( $rows ) ) {
				$problems[] = 'Madrasapp : ' . $rows->get_error_message();
			} elseif ( Catalogue::from_rows( $rows, time(), time() )->is_empty() ) {
				$this->notices[] = 'Aucun cours n’est coché « Afficher sur le site web » dans Madrasapp : l’accueil dira « Les inscriptions ne sont pas encore ouvertes ».';
			} elseif ( '' === $settings['registration_url'] ) {
				$problems[] = 'Réglages : il manque « registration_url » (lien d’inscription), des cours sont affichés.';
			}
		}
		if ( self::is_done() ) {
			$problems[] = 'La bascule est déjà faite.';
		}
		return $problems;
	}

	public function run(): void {
		if ( self::is_done() ) {
			return;
		}
		$settings = $this->clean_settings();
		$pages    = iim_pages( $this->legal, $settings['email'], $settings['phone'] );

		// Sans utilisateur connecté, WordPress retirerait des balises des contenus enregistrés.
		kses_remove_filters();

		$before = array(
			'options'       => array_combine( self::OPTIONS, array_map( 'get_option', self::OPTIONS ) ),
			'plugin_active' => is_plugin_active( self::OLD_PLUGIN ),
			'pages'         => array(),
			'created'       => array(),
			'published'     => array(),
		);
		foreach ( array_keys( $pages ) as $slug ) {
			$page = get_page_by_path( $slug );
			if ( null !== $page ) {
				$before['pages'][ $page->ID ] = array(
					'post_title'   => $page->post_title,
					'post_excerpt' => $page->post_excerpt,
					'post_content' => $page->post_content,
					'post_status'  => $page->post_status,
				);
			}
		}
		$before['published'] = array_values(
			array_diff(
				get_posts(
					array(
						'post_type'   => self::OLD_TYPES,
						'post_status' => 'publish',
						'numberposts' => -1,
						'fields'      => 'ids',
					)
				),
				array_keys( $before['pages'] )
			)
		);
		// Écrit avant le premier changement : une bascule interrompue peut toujours revenir en arrière.
		add_option( self::BEFORE, $before, '', false );

		foreach ( $pages as $slug => $page ) {
			$existing = get_page_by_path( $slug );
			$fields   = array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $page['title'],
				'post_excerpt' => $page['excerpt'],
				'post_content' => $page['content'],
			);
			if ( null === $existing ) {
				$before['created'][] = wp_insert_post( wp_slash( $fields ) );
				update_option( self::BEFORE, $before, false );
			} else {
				wp_update_post( wp_slash( array( 'ID' => $existing->ID ) + $fields ) );
			}
		}
		foreach ( $before['published'] as $id ) {
			self::set_status( $id, 'draft' );
		}

		deactivate_plugins( self::OLD_PLUGIN );
		activate_plugin( self::NEW_PLUGIN );
		switch_theme( self::NEW_THEME );
		update_option( 'blogname', self::NAME );
		update_option( 'blogdescription', self::TAGLINE );
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
		update_option( 'page_for_posts', 0 );
		update_option( 'wp_page_for_privacy_policy', get_page_by_path( 'politique-de-confidentialite' )->ID );
		// Lit aussitôt les cours : l'extension suit ce réglage. Effacé d'abord, sinon une deuxième ouverture, avec le même
		// institut, garderait les cours de la première.
		delete_option( Settings::OPTION );
		update_option( Settings::OPTION, $settings );
		self::forget_addresses();
	}

	/**
	 * Remet l'ancien site exactement comme avant la bascule.
	 */
	public static function undo(): void {
		$before = get_option( self::BEFORE );
		if ( ! is_array( $before ) ) {
			return;
		}
		kses_remove_filters();

		deactivate_plugins( self::NEW_PLUGIN );
		if ( $before['plugin_active'] ) {
			activate_plugin( self::OLD_PLUGIN );
		}
		switch_theme( $before['options']['stylesheet'] );
		foreach ( $before['options'] as $option => $value ) {
			update_option( $option, $value );
		}
		foreach ( $before['pages'] as $id => $fields ) {
			wp_update_post( wp_slash( array( 'ID' => $id ) + $fields ) );
		}
		foreach ( $before['created'] as $id ) {
			wp_trash_post( $id );
		}
		foreach ( $before['published'] as $id ) {
			self::set_status( $id, 'publish' );
		}
		delete_option( self::BEFORE );
		self::forget_addresses();
	}

	/**
	 * @return array<string, string>
	 */
	private function clean_settings(): array {
		return ( new SettingsPage() )->sanitize( $this->settings );
	}

	/**
	 * Directement en base : au retour, les types de contenu de l'ancienne extension ne sont pas encore déclarés,
	 * et la date de modification des contenus ne doit pas bouger.
	 */
	private static function set_status( int $id, string $status ): void {
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'post_status' => $status ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- voir ci-dessus.
		clean_post_cache( $id );
	}

	/**
	 * Les règles d'adresses se reconstruisent à la prochaine page, une fois les bonnes extensions chargées.
	 */
	private static function forget_addresses(): void {
		delete_option( 'rewrite_rules' );
	}
}
