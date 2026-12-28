<?php
/**
 * Écran « Institut » : les six réglages du site, et l'état des cours lus dans Madrasapp.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

final class SettingsPage implements Hookable {

	private const SLUG       = 'institut-imam-malik';
	private const CAPABILITY = 'manage_options';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
	}

	public function add_page(): void {
		add_menu_page( __( 'Réglages du site', 'institut-imam-malik' ), __( 'Institut', 'institut-imam-malik' ), self::CAPABILITY, self::SLUG, array( $this, 'render' ), 'dashicons-book', 3 );

		// Le site n'a ni blog ni commentaires : ces écrans ne mèneraient à rien.
		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit-comments.php' );
	}

	public function register_setting(): void {
		register_setting(
			self::SLUG,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Une valeur refusée est signalée et l'ancienne reste : le site ne perd pas un lien pour une faute de frappe.
	 *
	 * @param mixed $input Champs envoyés.
	 * @return array<string, string>
	 */
	public function sanitize( mixed $input ): array {
		$before = get_option( Settings::OPTION );
		$before = is_array( $before ) ? $before : array();
		$clean  = array();
		foreach ( $this->fields() as $key => $field ) {
			$value = is_array( $input ) && is_string( $input[ $key ] ?? null ) ? trim( $input[ $key ] ) : '';
			$valid = '' === $value ? '' : $field['clean']( $value );
			if ( null === $valid ) {
				add_settings_error( Settings::OPTION, "iim_{$key}", $field['error'] );
				$valid = (string) ( $before[ $key ] ?? '' );
			}
			$clean[ $key ] = $valid;
		}
		return $clean;
	}

	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$settings = get_option( Settings::OPTION );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p><?php esc_html_e( 'Les cours, leurs horaires et leurs places viennent de Madrasapp : ils ne se saisissent pas ici. Un champ vide retire la ligne correspondante du site.', 'institut-imam-malik' ); ?></p>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( self::SLUG ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $this->fields() as $key => $field ) : ?>
						<?php
						$name  = Settings::OPTION . "[{$key}]";
						$value = (string) ( $settings[ $key ] ?? '' );
						?>
						<tr>
							<th scope="row"><label for="iim-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
							<td>
								<?php if ( 'textarea' === $field['type'] ) : ?>
									<textarea class="large-text" rows="3" id="iim-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
								<?php else : ?>
									<input type="<?php echo esc_attr( $field['type'] ); ?>" class="regular-text" id="iim-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
								<?php endif; ?>
								<?php if ( '' !== $field['help'] ) : ?>
									<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php $this->render_courses(); ?>
		</div>
		<?php
	}

	private function render_courses(): void {
		if ( '' === Settings::organisation() ) {
			return;
		}
		$subjects = Courses::catalogue()->by_subject();
		?>
		<h2><?php esc_html_e( 'Cours affichés sur le site', 'institut-imam-malik' ); ?></h2>
		<?php if ( '' !== Courses::error() ) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html( Courses::error() ); ?></p></div>
		<?php endif; ?>
		<?php if ( Courses::updated() > 0 ) : ?>
			<p>
				<?php
				/* translators: %s: durée, ex. « 3 minutes ». */
				echo esc_html( sprintf( __( 'Dernière lecture réussie il y a %s.', 'institut-imam-malik' ), human_time_diff( Courses::updated() ) ) );
				?>
			</p>
		<?php endif; ?>
		<?php if ( array() === $subjects && '' === Courses::error() ) : ?>
			<p><?php esc_html_e( 'Aucun cours. Dans Madrasapp, cochez « Afficher sur le site web » dans la fiche d’un cours.', 'institut-imam-malik' ); ?></p>
		<?php endif; ?>
		<?php foreach ( $subjects as $subject => $courses ) : ?>
			<h3><?php echo esc_html( $subject ); ?></h3>
			<ul class="ul-disc">
				<?php foreach ( $courses as $course ) : ?>
					<li><a href="<?php echo esc_url( CoursePages::url( $course ) ); ?>"><?php echo esc_html( $course->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Champs de l'écran. « clean » rend la valeur à garder, ou null si elle est refusée.
	 *
	 * @return array<string, array{label: string, type: string, help: string, error: string, clean: callable(string): ?string}>
	 */
	private function fields(): array {
		return array(
			'organisation'     => array(
				'label' => __( 'Identifiant dans Madrasapp', 'institut-imam-malik' ),
				'type'  => 'text',
				'help'  => __( 'Dans Madrasapp, ouvrez « Afficher vos cours sur votre site web », copiez votre adresse et collez-la ici : l’identifiant en est tiré.', 'institut-imam-malik' ),
				'error' => __( 'Identifiant Madrasapp refusé : il ne contient que des lettres sans accent, des chiffres et des tirets.', 'institut-imam-malik' ),
				'clean' => self::organisation( ... ),
			),
			'registration_url' => array(
				'label' => __( 'Lien d’inscription', 'institut-imam-malik' ),
				'type'  => 'url',
				'help'  => __( 'Le lien d’inscription créé dans Madrasapp. Il doit proposer tous les cours affichés.', 'institut-imam-malik' ),
				'error' => __( 'Lien d’inscription refusé : il doit commencer par https://.', 'institut-imam-malik' ),
				'clean' => static fn( string $value ): ?string => str_starts_with( $value, 'https://' ) && wp_http_validate_url( $value ) ? esc_url_raw( $value ) : null,
			),
			'email'            => array(
				'label' => __( 'E-mail', 'institut-imam-malik' ),
				'type'  => 'email',
				'help'  => '',
				'error' => __( 'E-mail refusé : vérifiez l’adresse.', 'institut-imam-malik' ),
				'clean' => static fn( string $value ): ?string => is_email( $value ) ? $value : null,
			),
			'phone'            => array(
				'label' => __( 'Téléphone', 'institut-imam-malik' ),
				'type'  => 'tel',
				'help'  => '',
				'error' => __( 'Téléphone refusé : au moins huit chiffres.', 'institut-imam-malik' ),
				'clean' => static fn( string $value ): ?string => strlen( self::digits( $value ) ) >= 8 ? sanitize_text_field( $value ) : null,
			),
			'whatsapp'         => array(
				'label' => __( 'WhatsApp', 'institut-imam-malik' ),
				'type'  => 'tel',
				'help'  => __( 'Le numéro, par exemple 06 12 34 56 78, ou +212 6… hors de France.', 'institut-imam-malik' ),
				'error' => __( 'Numéro WhatsApp refusé : dix chiffres commençant par 0, ou un numéro commençant par +.', 'institut-imam-malik' ),
				'clean' => self::whatsapp( ... ),
			),
			'address'          => array(
				'label' => __( 'Adresse', 'institut-imam-malik' ),
				'type'  => 'textarea',
				'help'  => '',
				'error' => '',
				'clean' => sanitize_textarea_field( ... ),
			),
		);
	}

	/**
	 * Accepte l'identifiant seul ou l'adresse complète donnée par Madrasapp.
	 */
	private static function organisation( string $value ): ?string {
		if ( 1 === preg_match( '#/organisations/([a-z0-9-]+)#', $value, $parts ) ) {
			return $parts[1];
		}
		return 1 === preg_match( '/^[a-z0-9-]+$/', $value ) ? $value : null;
	}

	/**
	 * WhatsApp ne connaît que le format international : un numéro français est converti.
	 */
	private static function whatsapp( string $value ): ?string {
		$digits = self::digits( $value );
		if ( 1 === preg_match( '/^0[1-9]\d{8}$/', $digits ) ) {
			return '+33' . substr( $digits, 1 );
		}
		return str_starts_with( $value, '+' ) && strlen( $digits ) >= 8 ? "+{$digits}" : null;
	}

	private static function digits( string $value ): string {
		return (string) preg_replace( '/\D/', '', $value );
	}
}
