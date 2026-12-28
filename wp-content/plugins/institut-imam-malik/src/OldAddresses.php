<?php
/**
 * Adresses de l'ancien site « Al Ghazali », redirigées vers leur équivalent.
 *
 * Seulement quand la page n'existe plus : si l'institut recrée une page à l'une de ces adresses, elle s'affiche.
 * Les listes que WordPress fabrique (catégorie, auteur, date, recherche) n'existent pas sur ce site : 404.
 *
 * @package ImamMalik\Core
 */

namespace ImamMalik\Core;

defined( 'ABSPATH' ) || exit;

final class OldAddresses implements Hookable {

	/**
	 * Premier morceau de l'ancienne adresse => nouvelle adresse.
	 */
	private const TARGETS = array(
		'formations'                   => '/#cours',
		'cours'                        => '/#cours',
		'cours-arabe-en-ligne'         => '/#cours',
		'emploi-du-temps'              => '/#cours',
		'contact'                      => '/#contact',
		'equipe'                       => '/institut/',
		'apprendre-arabe-facilement'   => '/institut/',
		'accueil'                      => '/',
		'blog'                         => '/',
		'category'                     => '/',
		'evenements'                   => '/',
		'apprendre-alphabet-arabe'     => '/',
		'choisir-cours-arabe-en-ligne' => '/',
		'quel-niveau-arabe'            => '/',
	);

	public function register(): void {
		// Avant redirect_canonical (10), qui chercherait une page au nom ressemblant.
		add_action( 'template_redirect', array( $this, 'redirect' ), 6 );
	}

	public function redirect(): void {
		// Un cours retiré n'est pas une ancienne adresse : il garde sa page 404.
		if ( CoursePages::is_course_query() || ! ( is_404() || is_archive() || is_search() ) ) {
			return;
		}

		global $wp, $wp_query;
		$target = self::TARGETS[ strtok( $wp->request, '/' ) ] ?? null;
		if ( null !== $target ) {
			wp_safe_redirect( home_url( $target ), 301 );
			exit;
		}
		$wp_query->set_404();
		status_header( 404 );
	}
}
