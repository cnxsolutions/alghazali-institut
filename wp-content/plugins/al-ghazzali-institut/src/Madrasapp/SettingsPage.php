<?php
/**
 * Réglage « Formations › Madrasapp » : l'adresse des cours de l'institut et l'état de la liaison.
 *
 * @package AlGhazzali\Core
 */

namespace AlGhazzali\Core\Madrasapp;

use AlGhazzali\Core\Content\PostTypes;
use AlGhazzali\Core\Hookable;

defined( 'ABSPATH' ) || exit;

final class SettingsPage implements Hookable {

	private const SLUG       = 'ag-madrasapp';
	private const CAPABILITY = 'manage_options';
	private const PATTERN    = '#^https?://[^/\s]+/api/public/v1/organisations/[a-z0-9-]+/courses$#';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
	}

	public function add_page(): void {
		add_submenu_page( 'edit.php?post_type=' . PostTypes::COURSE, 'Madrasapp', 'Madrasapp', self::CAPABILITY, self::SLUG, array( $this, 'render' ) );
	}

	public function register_setting(): void {
		register_setting(
			self::SLUG,
			Catalogue::URL_OPTION,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Une adresse refusée laisse la liaison en place telle qu'elle était.
	 */
	public function sanitize( mixed $value ): string {
		$url = is_scalar( $value ) ? untrailingslashit( esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) ) ) : '';
		if ( '' === $url || 1 === preg_match( self::PATTERN, $url ) ) {
			return $url;
		}
		add_settings_error( Catalogue::URL_OPTION, 'ag_madrasapp_url', __( 'Cette adresse n’est pas celle des cours d’une organisation Madrasapp. Rien n’a été modifié.', 'al-ghazzali-institut' ) );
		return (string) get_option( Catalogue::URL_OPTION, '' );
	}

	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$copy = Catalogue::copy();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p><?php esc_html_e( 'Les horaires, les places restantes et le prix des cours viennent de Madrasapp : ils ne se saisissent plus ici. Pour qu’un cours apparaisse, cochez « Afficher sur le site web » dans sa fiche Madrasapp, puis choisissez-le dans le niveau correspondant de la formation.', 'al-ghazzali-institut' ); ?></p>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( self::SLUG ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ag-madrasapp-url"><?php esc_html_e( 'Adresse des cours', 'al-ghazzali-institut' ); ?></label></th>
						<td>
							<input type="url" class="large-text code" id="ag-madrasapp-url" name="<?php echo esc_attr( Catalogue::URL_OPTION ); ?>" value="<?php echo esc_attr( (string) get_option( Catalogue::URL_OPTION, '' ) ); ?>" placeholder="https://app.madrasapp.com/api/public/v1/organisations/mon-institut/courses">
							<p class="description"><?php esc_html_e( 'Vide : le site affiche seulement ce qui est saisi dans chaque formation.', 'al-ghazzali-institut' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php if ( Catalogue::is_connected() ) : ?>
				<h2><?php esc_html_e( 'Cours reçus', 'al-ghazzali-institut' ); ?></h2>
				<?php if ( '' !== $copy['error'] ) : ?>
					<div class="notice notice-error inline"><p><?php echo esc_html( $copy['error'] ); ?></p></div>
				<?php endif; ?>
				<?php if ( $copy['updated'] > 0 ) : ?>
					<p>
						<?php
						/* translators: %s: durée, ex. « 3 minutes ». */
						echo esc_html( sprintf( __( 'Dernière mise à jour il y a %s.', 'al-ghazzali-institut' ), human_time_diff( $copy['updated'] ) ) );
						?>
					</p>
				<?php endif; ?>
				<?php if ( array() === $copy['courses'] ) : ?>
					<p><?php esc_html_e( 'Aucun cours n’est coché « Afficher sur le site web » dans Madrasapp.', 'al-ghazzali-institut' ); ?></p>
				<?php else : ?>
					<ul class="ul-disc">
						<?php foreach ( $copy['courses'] as $course ) : ?>
							<li><?php echo esc_html( implode( ' · ', array_filter( array( $course['name'], Catalogue::seats_label( $course ), Catalogue::price_label( $course ) ) ) ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
