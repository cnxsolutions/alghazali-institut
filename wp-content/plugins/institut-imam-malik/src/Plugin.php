<?php
/**
 * Composition de l'extension : chaque module branche ses propres hooks.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public function boot(): void {
		foreach ( array( new CoursePages(), new Madrasapp(), new SettingsPage(), new Sitemap(), new OldAddresses() ) as $module ) {
			$module->register();
		}
	}

	/**
	 * L'adresse des cours doit exister dès l'activation.
	 */
	public static function activate(): void {
		( new CoursePages() )->add_rewrite_rule();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		Madrasapp::unschedule();
		flush_rewrite_rules();
	}
}
