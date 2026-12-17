<?php
/* Pesanan uji tanpa akun (buyer@example.test) di tiap status, plus kurir dan resi di pesanan akun uji yang dikirim.
   tools/php.sh tools/track-fixtures.php. Hapus dengan tools/clean-tests.php. */
require __DIR__ . '/boot.php';
add_filter( 'pre_wp_mail', '__return_true' );
foreach ( array( 'completed', 'processing', 'on-hold', 'cancelled' ) as $s ) {
	remove_action( "woocommerce_order_status_$s", 'wc_maybe_reduce_stock_levels' );
	remove_action( "woocommerce_order_status_$s", 'wc_update_total_sales_counts' );
}
remove_action( 'woocommerce_order_status_shipped', 'wc_maybe_reduce_stock_levels' );
$p   = wc_get_products( array( 'limit' => 2, 'orderby' => 'ID', 'order' => 'ASC' ) );
$out = array();
foreach ( array( 'pending', 'processing', 'shipped', 'completed', 'cancelled' ) as $s ) {
	$o = wc_create_order();
	foreach ( $p as $x ) {
		$o->add_product( $x, 1 );
	}
	$o->set_address( array( 'first_name' => 'Test', 'last_name' => 'Buyer', 'address_1' => 'Jl. Uji No. 1', 'city' => 'Jakarta', 'state' => 'JK', 'postcode' => '10110', 'country' => 'ID', 'phone' => '081200000000', 'email' => 'buyer@example.test' ), 'billing' );
	$o->set_payment_method( 'bacs' );
	$o->set_payment_method_title( 'Transfer bank' );
	$o->calculate_totals();
	if ( in_array( $s, array( 'shipped', 'completed' ), true ) ) {
		$o->update_meta_data( '_mh_courier', 'JNE' );
		$o->update_meta_data( '_mh_resi', 'CGK0012345678' );
	}
	$o->set_status( $s );
	$o->save();
	$out[ $s ] = $o->get_id();
}
$u = email_exists( 'buyer@example.test' );
foreach ( $u ? wc_get_orders( array( 'customer_id' => $u, 'limit' => -1 ) ) : array() as $o ) {
	$out['akun'][ $o->get_status() ] = $o->get_id();
	if ( $o->has_status( 'shipped' ) ) {
		$o->update_meta_data( '_mh_courier', 'J&T Express' );
		$o->update_meta_data( '_mh_resi', 'JP0012345678' );
		$o->update_meta_data( '_mh_shipped_at', time() - DAY_IN_SECONDS );
		$o->save();
	}
}
echo wp_json_encode( $out ), "\n";
