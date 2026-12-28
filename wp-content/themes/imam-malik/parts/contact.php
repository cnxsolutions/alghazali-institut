<?php
/**
 * Contact : une ligne par moyen de joindre l'institut, aucune pour un réglage vide.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\Settings;

defined( 'ABSPATH' ) || exit;

if ( ! Settings::has_contact() ) {
	return;
}
?>
<section class="block" id="contact">
	<h2><?php esc_html_e( 'Contact', 'imam-malik' ); ?></h2>
	<ul class="contact">
		<?php if ( '' !== Settings::address() ) : ?>
			<li><?php echo nl2br( esc_html( Settings::address() ) ); ?></li>
		<?php endif; ?>
		<?php if ( '' !== Settings::phone() ) : ?>
			<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', Settings::phone() ) ); ?>"><?php echo esc_html( Settings::phone() ); ?></a></li>
		<?php endif; ?>
		<?php if ( '' !== Settings::whatsapp_url() ) : ?>
			<li><a href="<?php echo esc_url( Settings::whatsapp_url() ); ?>"><?php esc_html_e( 'Écrire sur WhatsApp', 'imam-malik' ); ?></a></li>
		<?php endif; ?>
		<?php if ( '' !== Settings::email() ) : ?>
			<li><a href="<?php echo esc_url( 'mailto:' . antispambot( Settings::email() ) ); ?>"><?php echo esc_html( antispambot( Settings::email() ) ); ?></a></li>
		<?php endif; ?>
	</ul>
</section>
