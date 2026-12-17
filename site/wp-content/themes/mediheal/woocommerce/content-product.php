<?php
/**
 * Kartu produk di daftar toko, sama dengan kartu di homepage.
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;
global $product;
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
mh_product_card( $product, 'li' );
