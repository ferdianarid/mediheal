<?php
/**
 * Keranjang: sisa belanja untuk gratis ongkir, kupon di ringkasan, dan pembaruan tanpa tombol.
 * Susunannya ada di tema: woocommerce/cart/.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Sisa belanja sampai gratis ongkir. 0 = sudah gratis, null = toko tidak punya gratis ongkir berdasarkan jumlah belanja.
 * Hitungannya sama dengan WC_Shipping_Free_Shipping::is_available().
 */
function mh_free_shipping() {
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		return null;
	}
	$package = current( WC()->cart->get_shipping_packages() );
	foreach ( $package ? wc_get_shipping_zone( $package )->get_shipping_methods( true ) : array() as $m ) {
		if ( 'free_shipping' !== $m->id || ! in_array( $m->requires, array( 'min_amount', 'either' ), true ) || $m->min_amount <= 0 ) {
			continue;
		}
		$total = WC()->cart->get_displayed_subtotal();
		if ( 'no' === $m->ignore_discounts ) {
			$total -= WC()->cart->get_discount_total() + ( WC()->cart->display_prices_including_tax() ? WC()->cart->get_discount_tax() : 0 );
		}
		return array( 'left' => $m->is_available( $package ) ? 0 : max( 0, $m->min_amount - $total ), 'min' => (float) $m->min_amount );
	}
	return null;
}

add_action( 'init', function () {
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
	// Produk pelengkap (bila diisi) tampil di bawah, bukan di dalam kartu ringkasan.
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
	add_action( 'woocommerce_after_cart', 'woocommerce_cross_sell_display' );
} );

/* Kupon: formulir sendiri di luar .cart_totals, supaya pesannya tidak hilang saat total diperbarui. */
add_action( 'woocommerce_cart_collaterals', function () {
	if ( ! wc_coupons_enabled() ) {
		return;
	}
	?>
	<form class="mh-co__coupon" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
		<label for="mh_coupon"><?php esc_html_e( 'Coupon code', 'mediheal' ); ?></label>
		<div><input type="text" class="input-text" id="mh_coupon" name="coupon_code" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="mh-coupon-msg"><button type="submit" class="button" name="apply_coupon" value="1" data-mh-coupon><?php esc_html_e( 'Apply', 'mediheal' ); ?></button></div>
		<p id="mh-coupon-msg" role="status" hidden></p>
		<a href="<?php echo esc_url( mh_voucher_url() ); ?>"><?php esc_html_e( 'See available coupons', 'mediheal' ); ?></a>
		<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce', false ); ?>
	</form>
	<p class="screen-reader-text" id="mh-cart-live" role="status"></p>
	<?php
}, 20 );

/* Produk terlaris di bawah daftar barang. Saat barangnya sedikit tampil dua baris, supaya ringkasan di samping punya ruang untuk menempel. */
add_action( 'woocommerce_after_cart', function () {
	$in   = array_column( WC()->cart->get_cart(), 'product_id' );
	$best = array_filter( mh_query_products( 'best', 6 + count( $in ) ), fn( $p ) => ! in_array( $p->get_id(), $in, true ) && $p->is_purchasable() && $p->is_in_stock() );
	$best = array_slice( $best, 0, count( $in ) <= 3 ? 6 : 3 );
	if ( $best ) {
		echo '<section class="mh-cart-best"><h2>' . esc_html__( 'Often bought', 'mediheal' ) . '</h2><div class="mh-grid mh-grid--3">';
		array_map( 'mh_product_card', $best );
		echo '</div></section>';
	}
}, 5 );

/* Jumlah tersimpan otomatis, jadi pemberitahuan "Keranjang diperbarui" di setiap klik hanya mengganggu. */
add_filter( 'woocommerce_add_success', fn( $m ) => __( 'Cart updated.', 'woocommerce' ) === $m ? '' : $m ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch

// Tanpa JavaScript tombolnya tetap ada. Ditaruh di head, bukan di templat, karena templat dimuat ulang lewat AJAX.
add_action( 'wp_head', function () {
	if ( is_cart() ) {
		echo '<noscript><style>.woocommerce-cart .mh-cart__update{display:inline-flex!important}.mh-step button{display:none}</style></noscript>';
	}
} );

/* Penghitung ongkir hanya berguna bila tarifnya berbeda per daerah. */
add_filter( 'woocommerce_shipping_show_shipping_calculator', fn( $s ) => $s && count( WC_Shipping_Zones::get_zones() ) > 1 );
