<?php
/**
 * Pied de page. La ligne de la photo est obligatoire : sa licence demande de citer l'auteur et le recadrage.
 *
 * @package ImamMalik
 */

defined( 'ABSPATH' ) || exit;

$imam_malik_legal = imam_malik_page( 'mentions-legales' );
?>
<footer class="foot">
	<div class="page">
		<p>
			<?php bloginfo( 'name' ); ?>
			<?php if ( null !== $imam_malik_legal ) : ?>
				<a href="<?php echo esc_url( get_permalink( $imam_malik_legal ) ); ?>"><?php esc_html_e( 'Mentions légales', 'imam-malik' ); ?></a>
			<?php endif; ?>
			<?php if ( '' !== get_privacy_policy_url() ) : ?>
				<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Confidentialité', 'imam-malik' ); ?></a>
			<?php endif; ?>
		</p>
		<?php if ( is_front_page() ) : ?>
			<p>
				<?php esc_html_e( 'Photo :', 'imam-malik' ); ?>
				<a href="https://commons.wikimedia.org/wiki/File:2018-12-27_12-28-20_IMG_7912_(32038369697).jpg"><?php esc_html_e( 'mosquée Bou Jeloud, Fès', 'imam-malik' ); ?></a>, Max Dawncat,
				<a href="https://creativecommons.org/licenses/by/2.0/deed.fr">CC BY 2.0</a>, <?php esc_html_e( 'recadrée.', 'imam-malik' ); ?>
			</p>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
