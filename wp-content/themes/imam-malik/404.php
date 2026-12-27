<?php
/**
 * Page introuvable, ou cours retiré : elle ramène aux cours.
 *
 * @package ImamMalik
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="page sheet" id="contenu">
	<h1><?php esc_html_e( 'Cette page n’existe pas', 'imam-malik' ); ?></h1>
	<div class="text"><p><?php esc_html_e( 'L’adresse a changé, ou le cours n’est plus proposé.', 'imam-malik' ); ?></p></div>
	<a class="button" href="<?php echo esc_url( home_url( '/#cours' ) ); ?>"><?php esc_html_e( 'Voir les cours', 'imam-malik' ); ?></a>
</main>
<?php
get_footer();
