<?php
/**
 * Plugin Name:       Institut Imam Malik
 * Description:       Les cours de l'institut, lus dans Madrasapp, et ses coordonnées. Rien n'est saisi deux fois.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            CNX Solutions
 * Author URI:        https://cnx-solutions.fr
 * Text Domain:       institut-imam-malik
 *
 * @package ImamMalik\Core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/autoload.php';

( new ImamMalik\Core\Plugin() )->boot();

register_activation_hook( __FILE__, array( ImamMalik\Core\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( ImamMalik\Core\Plugin::class, 'deactivate' ) );
