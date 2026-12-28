<?php
/**
 * Fiche d'un cours : pour qui, quoi, quand, et le bouton pour s'inscrire.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\CoursePages;
use ImamMalik\Core\Courses;

defined( 'ABSPATH' ) || exit;

$imam_malik_course = CoursePages::current();
$imam_malik_join   = imam_malik_registration_url();
$imam_malik_others = Courses::catalogue()->others_in_subject( $imam_malik_course );
$imam_malik_facts  = array_filter( array( $imam_malik_course->audience_and_level(), $imam_malik_course->seats(), $imam_malik_course->price() ) );

get_header();
?>
<main class="page sheet" id="contenu">
	<?php if ( '' !== $imam_malik_course->subject ) : ?>
		<p class="sheet__subject"><?php echo esc_html( $imam_malik_course->subject ); ?></p>
	<?php endif; ?>
	<h1><?php echo esc_html( $imam_malik_course->name ); ?></h1>
	<?php if ( array() !== $imam_malik_facts ) : ?>
		<p class="sheet__facts"><?php echo esc_html( implode( '. ', $imam_malik_facts ) . '.' ); ?></p>
	<?php endif; ?>

	<?php if ( '' !== $imam_malik_course->description ) : ?>
		<div class="text"><?php echo wpautop( esc_html( $imam_malik_course->description ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- le texte est échappé, wpautop n'ajoute que des paragraphes. ?></div>
	<?php endif; ?>

	<section class="block">
		<h2><?php esc_html_e( 'Horaires', 'imam-malik' ); ?></h2>
		<?php if ( array() === $imam_malik_course->slots ) : ?>
			<p><?php esc_html_e( 'Horaires bientôt annoncés.', 'imam-malik' ); ?></p>
		<?php else : ?>
			<table class="times">
				<thead>
					<tr>
						<?php if ( $imam_malik_course->has_groups() ) : ?>
							<th scope="col"><?php esc_html_e( 'Groupe', 'imam-malik' ); ?></th>
						<?php endif; ?>
						<th scope="col"><?php esc_html_e( 'Jour', 'imam-malik' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Heure', 'imam-malik' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $imam_malik_course->slots as $imam_malik_slot ) : ?>
						<tr>
							<?php if ( $imam_malik_course->has_groups() ) : ?>
								<td><?php echo esc_html( $imam_malik_slot->group ); ?></td>
							<?php endif; ?>
							<td><?php echo esc_html( $imam_malik_slot->day ); ?></td>
							<td><?php echo esc_html( $imam_malik_slot->hours ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php if ( '' !== $imam_malik_join ) : ?>
			<a class="button" href="<?php echo esc_url( $imam_malik_join ); ?>">
				<?php $imam_malik_course->is_full() ? esc_html_e( 'S’inscrire sur la liste d’attente', 'imam-malik' ) : esc_html_e( 'S’inscrire à ce cours', 'imam-malik' ); ?>
			</a>
		<?php endif; ?>
	</section>

	<?php if ( array() !== $imam_malik_others ) : ?>
		<section class="block">
			<h2><?php esc_html_e( 'Dans la même matière', 'imam-malik' ); ?></h2>
			<ul class="others">
				<?php foreach ( $imam_malik_others as $imam_malik_other ) : ?>
					<li>
						<a class="course__name" href="<?php echo esc_url( CoursePages::url( $imam_malik_other ) ); ?>"><?php echo esc_html( $imam_malik_other->name ); ?></a>
						<div class="course__who"><?php echo esc_html( $imam_malik_other->audience_and_level() ); ?></div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
