<?php
defined( 'ABSPATH' ) || exit;
get_header();
echo '<main id="content" class="mh-wrap mh-page">';
if ( is_404() || ! have_posts() ) {
	echo '<div class="mh-empty"><h1 class="mh-title">' . esc_html__( 'Page not found', 'mediheal' ) . '</h1><p>' . esc_html__( 'This page has moved or no longer exists.', 'mediheal' ) . '</p><a class="mh-btn mh-btn--green" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Back to home', 'mediheal' ) . '</a></div>';
} else {
	while ( have_posts() ) {
		the_post();
		if ( is_singular() ) {
			echo '<h1 class="mh-title">' . esc_html( get_the_title() ) . '</h1><div class="mh-content mh-prose">';
			the_content();
			echo '</div>';
		} else {
			echo '<article class="mh-post"><h2><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h2>';
			the_excerpt();
			echo '</article>';
		}
	}
	the_posts_pagination();
}
echo '</main>';
get_footer();
