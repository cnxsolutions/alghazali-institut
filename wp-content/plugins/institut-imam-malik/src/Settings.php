<?php
/**
 * Ce que l'institut règle lui-même : son identifiant dans Madrasapp, le lien d'inscription et ses coordonnées.
 *
 * Un réglage vide retire la ligne correspondante du site.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'iim_settings';

	/**
	 * Identifiant de l'institut dans Madrasapp, celui de son adresse publique.
	 */
	public static function organisation(): string {
		return self::get( 'organisation' );
	}

	public static function registration_url(): string {
		return self::get( 'registration_url' );
	}

	public static function address(): string {
		return self::get( 'address' );
	}

	public static function email(): string {
		return self::get( 'email' );
	}

	public static function phone(): string {
		return self::get( 'phone' );
	}

	/**
	 * Adresse de conversation, ou chaîne vide. Le numéro se règle au format international : +33 6 39 98 00 00.
	 */
	public static function whatsapp_url(): string {
		$digits = preg_replace( '/\D/', '', self::get( 'whatsapp' ) );
		return '' === $digits ? '' : "https://wa.me/{$digits}";
	}

	public static function has_contact(): bool {
		return '' !== self::address() . self::email() . self::phone() . self::whatsapp_url();
	}

	private static function get( string $key ): string {
		$settings = get_option( self::OPTION );
		return is_array( $settings ) && is_string( $settings[ $key ] ?? null ) ? $settings[ $key ] : '';
	}
}
