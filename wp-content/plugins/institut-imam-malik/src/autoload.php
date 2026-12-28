<?php
/**
 * Autoloader PSR-4 minimal : ImamMalik\Core\Domain\Course => src/Domain/Course.php.
 *
 * @package ImamMalik\Core
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'ImamMalik\\Core\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
