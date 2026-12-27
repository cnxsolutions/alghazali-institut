<?php
/**
 * Règles d'affichage testées sans WordPress : seules ses deux fonctions de traduction sont remplacées.
 *
 * @package ImamMalik\Tests
 */

define( 'ABSPATH', __DIR__ );

function __( string $text ): string { // phpcs:ignore
	return $text;
}

function _n( string $single, string $plural, int $number ): string { // phpcs:ignore
	return $number > 1 ? $plural : $single;
}

require dirname( __DIR__, 2 ) . '/wp-content/plugins/institut-imam-malik/src/autoload.php';
