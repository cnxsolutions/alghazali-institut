<?php
/**
 * Texte reçu de Madrasapp, ramené à une chaîne.
 *
 * Il est gardé tel quel, balises comprises : c'est l'affichage qui l'échappe, toujours.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core\Domain;

defined( 'ABSPATH' ) || exit;

final class Text {

	public static function from( mixed $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
