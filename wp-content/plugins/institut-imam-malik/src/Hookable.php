<?php
/**
 * Module qui branche ses propres hooks.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

interface Hookable {

	public function register(): void;
}
