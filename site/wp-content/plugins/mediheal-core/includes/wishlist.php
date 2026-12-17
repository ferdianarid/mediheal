<?php
defined( 'ABSPATH' ) || exit;

/*
 * Wishlist. Tamu menyimpannya di browser. Pembeli yang masuk juga menyimpannya di akun
 * (meta _mh_wishlist), jadi ikut terbawa ke perangkat lain. Server hanya merender isinya.
 */
const MH_WISH_MAX = 100;

function mh_wish_ids( $raw ) {
	$ids = array_map( 'absint', is_array( $raw ) ? $raw : explode( ',', (string) $raw ) );
	return array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, MH_WISH_MAX );
}

function mh_wish_get() {
	return is_user_logged_in() ? mh_wish_ids( get_user_meta( get_current_user_id(), '_mh_wishlist', true ) ) : array();
}

add_shortcode( 'mh_wishlist', function () {
	$ghost = str_repeat( '<div class="mh-wl__ghost"><i></i><b></b><b></b><b></b></div>', 4 );
	return '<div class="mh-wl"><p class="mh-wl__intro">' . esc_html__( 'Products you saved to buy later. Add them to your cart whenever you are ready.', 'mediheal' ) . '</p>'
		. '<div data-mh-wishlist aria-live="polite" aria-busy="true"><p class="screen-reader-text">' . esc_html__( 'Loading your wishlist…', 'mediheal' ) . '</p><div class="mh-grid mh-grid--4" aria-hidden="true">' . $ghost . '</div></div></div>';
} );

/** Ringkasan di atas daftar: jumlah, total yang tersedia, dan tombol untuk semuanya. */
function mh_wish_bar( $items ) {
	$in    = mh_cart_items();
	$total = 0;
	$gone  = 0;
	$add   = array();
	foreach ( $items as $p ) {
		if ( ! $p->is_in_stock() ) {
			++$gone;
			continue;
		}
		$total += (float) wc_get_price_to_display( $p );
		if ( $p->is_type( 'simple' ) && $p->is_purchasable() && empty( $in[ $p->get_id() ] ) ) {
			$add[] = $p->get_id();
		}
	}
	$n    = count( $items );
	$info = array();
	if ( $n > $gone ) {
		/* translators: %s: price */
		$info[] = sprintf( __( 'Total %s', 'mediheal' ), wp_strip_all_tags( wc_price( $total ) ) );
	}
	if ( $gone ) {
		/* translators: %d: number of products */
		$info[] = $gone === $n ? __( 'All out of stock for now', 'mediheal' ) : sprintf( _n( '%d out of stock', '%d out of stock', $gone, 'mediheal' ), $gone );
	}
	echo '<div class="mh-wl__bar"><p class="mh-wl__sum"><strong>';
	/* translators: %d: number of products */
	echo esc_html( sprintf( _n( '%d product saved', '%d products saved', $n, 'mediheal' ), $n ) ) . '</strong><span>' . esc_html( implode( ' · ', $info ) ) . '</span></p><div class="mh-wl__act">';
	if ( $add ) {
		/* translators: %d: number of products */
		echo '<button type="button" class="mh-btn mh-btn--green" data-mh-wish-all="' . esc_attr( implode( ',', $add ) ) . '">' . mh_icon( 'basket' ) . esc_html( 1 === count( $add ) ? __( 'Add to cart', 'mediheal' ) : sprintf( __( 'Add all to cart (%d)', 'mediheal' ), count( $add ) ) ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( $n > $gone ) {
		echo '<a class="mh-btn mh-btn--line" href="' . esc_url( wc_get_cart_url() ) . '">' . mh_icon( 'check' ) . esc_html__( 'Already in your cart', 'mediheal' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<button type="button" class="mh-wl__clear" data-mh-wish-clear>' . esc_html__( 'Clear wishlist', 'mediheal' ) . '</button></div></div>';
}

function mh_ajax_wishlist() {
	check_ajax_referer( 'mediheal', 'nonce' );
	$ids   = mh_wish_ids( wp_unslash( $_POST['ids'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$items = $ids ? mh_query_products( 'manual', MH_WISH_MAX, $ids ) : array();
	// Yang masih bisa dibeli di depan, yang stoknya habis di belakang.
	usort( $items, fn( $a, $b ) => (int) ! $a->is_in_stock() - (int) ! $b->is_in_stock() );
	$login = is_user_logged_in() ? '' : '<p class="mh-wl__note">' . mh_icon( 'user' ) . '<span>%s <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in or sign up', 'mediheal' ) . '</a></span></p>';
	ob_start();
	if ( $items ) {
		mh_wish_bar( $items );
		echo '<div class="mh-grid mh-grid--4">';
		array_map( 'mh_product_card', $items );
		echo '</div>';
		if ( $login ) {
			printf( $login, esc_html__( 'This wishlist is only saved in this browser. Log in so it is kept in your account and you can open it on other devices.', 'mediheal' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	} else {
		echo '<div class="mh-empty">' . mh_icon( 'heart' ) . '<h2>' . esc_html__( 'Your wishlist is empty', 'mediheal' ) . '</h2><p>' . esc_html__( 'Tap the heart on any product to keep it here.', 'mediheal' ) . '</p><a class="mh-btn mh-btn--green" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Browse products', 'mediheal' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $login ) {
			printf( $login, esc_html__( 'Saved products on another device?', 'mediheal' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		$best = array_slice( array_filter( mh_query_products( 'best', 8 ), fn( $p ) => $p->is_in_stock() ), 0, 4 );
		if ( $best ) {
			echo '<section class="mh-wl__more"><div class="mh-dash__top"><h2>' . esc_html__( 'Customers often buy', 'mediheal' ) . '</h2><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'View all', 'mediheal' ) . '</a></div><div class="mh-grid mh-grid--4">';
			array_map( 'mh_product_card', $best );
			echo '</div></section>';
		}
	}
	wp_send_json_success( array( 'html' => ob_get_clean(), 'ids' => array_map( fn( $p ) => $p->get_id(), $items ) ) );
}
add_action( 'wp_ajax_mh_wishlist', 'mh_ajax_wishlist' );
add_action( 'wp_ajax_nopriv_mh_wishlist', 'mh_ajax_wishlist' );

/* Pembeli yang masuk: wishlist disimpan juga di akun. */
add_action( 'wp_ajax_mh_wish_save', function () {
	check_ajax_referer( 'mediheal', 'nonce' );
	update_user_meta( get_current_user_id(), '_mh_wishlist', implode( ',', mh_wish_ids( wp_unslash( $_POST['ids'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	wp_send_json_success();
} );

/* Masukkan semua produk wishlist yang tersedia ke keranjang. Yang sudah ada di keranjang tidak ditambah lagi. */
function mh_ajax_wish_cart() {
	check_ajax_referer( 'mediheal', 'nonce' );
	$in    = mh_cart_items();
	$added = 0;
	foreach ( mh_wish_ids( wp_unslash( $_POST['ids'] ?? '' ) ) as $id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$p = wc_get_product( $id );
		if ( $p && 'publish' === $p->get_status() && $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock() && empty( $in[ $id ] ) && WC()->cart->add_to_cart( $id, 1 ) ) {
			++$added;
		}
	}
	wc_clear_notices();
	ob_start();
	woocommerce_mini_cart();
	$mini = '<div class="widget_shopping_cart_content">' . ob_get_clean() . '</div>';
	wp_send_json_success( array( 'added' => $added, 'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => $mini ) ), 'cart_hash' => WC()->cart->get_cart_hash() ) );
}
add_action( 'wp_ajax_mh_wish_cart', 'mh_ajax_wish_cart' );
add_action( 'wp_ajax_nopriv_mh_wish_cart', 'mh_ajax_wish_cart' );
