<?php
/**
 * Accueil : l'institut, tous les cours, l'inscription, le contact.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\Courses;
use ImamMalik\Core\Settings;

defined( 'ABSPATH' ) || exit;

$imam_malik_catalogue = Courses::catalogue();
$imam_malik_join      = imam_malik_registration_url();
$imam_malik_institute = imam_malik_page( 'institut' );

get_header();
?>
<main id="contenu">
	<section class="hero">
		<picture>
			<source media="(min-width: 52rem)" type="image/avif" srcset="<?php echo esc_url( get_theme_file_uri( 'images/fes-large.avif' ) ); ?>" width="1920" height="915">
			<source type="image/avif" srcset="<?php echo esc_url( get_theme_file_uri( 'images/fes-portrait.avif' ) ); ?>" width="900" height="919">
			<img class="hero__photo" src="<?php echo esc_url( get_theme_file_uri( 'images/fes-portrait.jpg' ) ); ?>" width="1000" height="1021" fetchpriority="high" alt="<?php esc_attr_e( 'Le minaret de la mosquée Bou Jeloud, au matin, au-dessus de la médina de Fès', 'imam-malik' ); ?>">
		</picture>
		<div class="hero__arabic" lang="ar" dir="rtl">معهد الإمام مالك</div>
		<div class="page">
			<div class="hero__text">
				<h1><?php esc_html_e( 'Apprendre l’arabe et les sciences religieuses', 'imam-malik' ); ?></h1>
				<p><?php esc_html_e( 'Des cours réguliers, avec un enseignant, pour les adultes et les enfants.', 'imam-malik' ); ?></p>
				<a class="button" href="#cours"><?php esc_html_e( 'Voir les cours', 'imam-malik' ); ?></a>
			</div>
		</div>
	</section>

	<div class="page">
		<section class="block" id="cours">
			<h2><?php esc_html_e( 'Les cours', 'imam-malik' ); ?></h2>
			<?php if ( $imam_malik_catalogue->is_empty() ) : ?>
				<p><?php esc_html_e( 'Les inscriptions ne sont pas encore ouvertes.', 'imam-malik' ); ?></p>
				<?php if ( Settings::has_contact() ) : ?>
					<p><a href="#contact"><?php esc_html_e( 'Écrivez-nous pour connaître la date de la rentrée', 'imam-malik' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
			<?php foreach ( $imam_malik_catalogue->by_subject() as $imam_malik_subject => $imam_malik_courses ) : ?>
				<div class="subject">
					<h3><?php echo esc_html( $imam_malik_subject ); ?></h3>
					<ul class="subject__list">
						<?php
						foreach ( $imam_malik_courses as $imam_malik_course ) {
							get_template_part( 'parts/course', null, array( 'course' => $imam_malik_course ) );
						}
						?>
					</ul>
				</div>
			<?php endforeach; ?>
		</section>

		<?php if ( '' !== $imam_malik_join ) : ?>
			<section class="block">
				<h2><?php esc_html_e( 'S’inscrire', 'imam-malik' ); ?></h2>
				<p><?php esc_html_e( 'L’inscription se fait en ligne, en quelques minutes. Vous choisissez votre cours dans le formulaire. Si vous hésitez sur le niveau, écrivez-nous avant.', 'imam-malik' ); ?></p>
				<a class="button" href="<?php echo esc_url( $imam_malik_join ); ?>"><?php esc_html_e( 'S’inscrire à un cours', 'imam-malik' ); ?></a>
			</section>
		<?php endif; ?>

		<div class="duo">
			<?php if ( null !== $imam_malik_institute ) : ?>
				<section class="block" id="institut">
					<h2><?php esc_html_e( 'L’institut', 'imam-malik' ); ?></h2>
					<p><?php echo wp_kses_post( $imam_malik_institute->post_excerpt ); ?></p>
					<p><a href="<?php echo esc_url( get_permalink( $imam_malik_institute ) ); ?>"><?php esc_html_e( 'Notre façon d’enseigner', 'imam-malik' ); ?></a></p>
				</section>
			<?php endif; ?>
			<?php get_template_part( 'parts/contact' ); ?>
		</div>
	</div>
</main>
<?php
get_footer();
