<?php
/**
 * Page de texte : l'institut, les mentions légales, la confidentialité.
 *
 * @package ImamMalik
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="page sheet" id="contenu">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<h1><?php the_title(); ?></h1>
		<div class="text"><?php the_content(); ?></div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
