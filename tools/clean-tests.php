<?php
/** Menghapus pesanan dan resep buatan skrip uji (buyer@example.test, "Pasien Uji") dan mengembalikan stok yang dipakainya. Pesanan lain tidak disentuh. */
require __DIR__ . '/boot.php';
$n = 0;
foreach ( wc_get_orders( array( 'billing_email' => 'buyer@example.test', 'limit' => -1, 'status' => array_merge( array_keys( wc_get_order_statuses() ), array( 'checkout-draft' ) ) ) ) as $o ) {
	if ( 'buyer@example.test' !== $o->get_billing_email() ) { continue; }
	if ( $o->get_data_store()->get_recorded_coupon_usage_counts( $o ) ) {
		foreach ( $o->get_coupon_codes() as $code ) { ( new WC_Coupon( $code ) )->decrease_usage_count( $o->get_user_id() ?: 'buyer@example.test' ); }
	}
	if ( $o->get_meta( '_mh_cashback_coupon' ) ) { wp_delete_post( (int) $o->get_meta( '_mh_cashback_coupon' ), true ); } // Voucher cashback dari pesanan uji.
	wc_maybe_increase_stock_levels( $o->get_id() );
	$o->delete( true ); $n++;
}
foreach ( get_posts( array( 'post_type' => 'mh_prescription', 'numberposts' => -1, 'post_status' => 'any' ) ) as $p ) {
	if ( 'Pasien Uji' === $p->post_title ) { wp_delete_post( $p->ID, true ); }
}
// Catatan pemakaian kupon oleh akun yang sudah tidak ada.
foreach ( get_posts( array( 'post_type' => 'shop_coupon', 'numberposts' => -1, 'post_status' => 'any' ) ) as $c ) {
	foreach ( get_post_meta( $c->ID, '_used_by' ) as $by ) { if ( ctype_digit( (string) $by ) && ! get_userdata( (int) $by ) ) { delete_post_meta( $c->ID, '_used_by', $by ); } }
}
// Akun pembeli uji.
$u = get_user_by( 'email', 'buyer@example.test' );
if ( $u && array( 'customer' ) === $u->roles ) {
	foreach ( get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_mh_cashback_user', 'meta_value' => $u->ID ) ) as $cid ) { wp_delete_post( $cid, true ); } // phpcs:ignore WordPress.DB.SlowDBQuery
	wp_delete_user( $u->ID );
	echo "akun uji dihapus; ";
}
// Angka terjual dihitung ulang dari pesanan yang tersisa.
$sold = array();
foreach ( wc_get_orders( array( 'limit' => -1, 'status' => array( 'processing', 'shipped', 'completed', 'on-hold' ) ) ) as $o ) {
	foreach ( $o->get_items() as $i ) { $sold[ $i->get_product_id() ] = ( $sold[ $i->get_product_id() ] ?? 0 ) + $i->get_quantity(); }
}
foreach ( wc_get_products( array( 'limit' => -1 ) ) as $p ) {
	if ( $p->get_total_sales() !== ( $sold[ $p->get_id() ] ?? 0 ) ) { $p->set_total_sales( $sold[ $p->get_id() ] ?? 0 ); $p->save(); }
}
// Hapus hitungan batas percobaan halaman Lacak Pesanan.
foreach ( $GLOBALS['wpdb']->get_col( "SELECT option_name FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '\\_transient\\_mh\\_track\\_%' OR option_name LIKE '\\_transient\\_mh\\_rx\\_%'" ) as $k ) { delete_transient( substr( $k, 11 ) ); }
echo "$n pesanan uji dihapus; ", count( wc_get_orders( array( 'limit' => -1 ) ) ), " pesanan lain dibiarkan\n";
