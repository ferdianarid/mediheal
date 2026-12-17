<?php
/** Halaman Elementor tampil penuh; halaman biasa memakai judul dan kontainer. */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) {
	the_post();
	$mh_el = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->documents->get( get_the_ID() ) && \Elementor\Plugin::$instance->documents->get( get_the_ID() )->is_built_with_elementor();
	if ( $mh_el ) {
		echo '<main id="content">';
		the_content();
		echo '</main>';
	} else {
		echo '<main id="content" class="mh-wrap mh-page"><h1 class="mh-title">' . esc_html( get_the_title() ) . '</h1><div class="mh-content">';
		the_content();
		echo '</div></main>';
	}
}
get_footer();
