<?php
defined( 'ABSPATH' ) || exit;

/* Wishlist disimpan di browser; server hanya merender kartunya. */
add_shortcode( 'mh_wishlist', function () {
	return '<div class="mh-wishlist" data-mh-wishlist aria-live="polite"><p class="mh-muted">' . esc_html__( 'Loading your wishlist…', 'mediheal' ) . '</p></div>';
} );

function mh_ajax_wishlist() {
	check_ajax_referer( 'mediheal', 'nonce' );
	$ids = array_slice( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ?? '' ) ) ) ) ), 0, 100 );
	ob_start();
	$items = $ids ? mh_query_products( 'manual', 100, $ids ) : array();
	if ( $items ) {
		echo '<div class="mh-grid mh-grid--4">';
		array_map( 'mh_product_card', $items );
		echo '</div>';
	} else {
		echo '<div class="mh-empty">' . mh_icon( 'heart' ) . '<h2>' . esc_html__( 'Your wishlist is empty', 'mediheal' ) . '</h2><p>' . esc_html__( 'Tap the heart on any product to keep it here.', 'mediheal' ) . '</p><a class="mh-btn mh-btn--green" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Browse products', 'mediheal' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	wp_send_json_success( ob_get_clean() );
}
add_action( 'wp_ajax_mh_wishlist', 'mh_ajax_wishlist' );
add_action( 'wp_ajax_nopriv_mh_wishlist', 'mh_ajax_wishlist' );
