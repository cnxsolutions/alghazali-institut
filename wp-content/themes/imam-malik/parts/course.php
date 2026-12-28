<?php
/**
 * Ligne d'un cours : nom, public et niveau, horaires, places.
 *
 * @package ImamMalik
 */

use ImamMalik\Core\CoursePages;

defined( 'ABSPATH' ) || exit;

$imam_malik_course = $args['course'];
?>
<li class="course">
	<a class="course__name" href="<?php echo esc_url( CoursePages::url( $imam_malik_course ) ); ?>"><?php echo esc_html( $imam_malik_course->name ); ?></a>
	<div class="course__who"><?php echo esc_html( $imam_malik_course->audience_and_level() ); ?></div>
	<div class="course__when">
		<?php foreach ( $imam_malik_course->slots as $imam_malik_slot ) : ?>
			<span><?php echo esc_html( $imam_malik_slot->label() ); ?></span>
		<?php endforeach; ?>
		<?php if ( array() === $imam_malik_course->slots ) : ?>
			<span><?php esc_html_e( 'Horaires bientôt annoncés', 'imam-malik' ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( '' !== $imam_malik_course->seats() ) : ?>
		<div class="course__seats<?php echo $imam_malik_course->is_full() ? ' course__seats--full' : ''; ?>"><?php echo esc_html( $imam_malik_course->seats() ); ?></div>
	<?php endif; ?>
</li>
