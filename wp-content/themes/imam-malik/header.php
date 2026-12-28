<?php
/**
 * En-tête : tout est visible, il n'y a pas de menu à ouvrir.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\Settings;

defined( 'ABSPATH' ) || exit;

$imam_malik_join = imam_malik_registration_url();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0f2a2c">
<?php wp_head(); ?>
</head>
<body>
<?php wp_body_open(); ?>
<a class="skip" href="#contenu"><?php esc_html_e( 'Aller au contenu', 'imam-malik' ); ?></a>

<header class="top">
	<div class="page">
		<a class="top__name" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
		<nav aria-label="<?php esc_attr_e( 'Navigation principale', 'imam-malik' ); ?>">
			<a href="<?php echo esc_url( home_url( '/#cours' ) ); ?>"><?php esc_html_e( 'Les cours', 'imam-malik' ); ?></a>
			<?php if ( null !== imam_malik_page( 'institut' ) ) : ?>
				<a href="<?php echo esc_url( home_url( '/#institut' ) ); ?>"><?php esc_html_e( 'L’institut', 'imam-malik' ); ?></a>
			<?php endif; ?>
			<?php if ( Settings::has_contact() ) : ?>
				<a href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Contact', 'imam-malik' ); ?></a>
			<?php endif; ?>
			<?php if ( '' !== $imam_malik_join ) : ?>
				<a class="top__join" href="<?php echo esc_url( $imam_malik_join ); ?>"><?php esc_html_e( 'S’inscrire', 'imam-malik' ); ?></a>
			<?php endif; ?>
		</nav>
	</div>
</header>
