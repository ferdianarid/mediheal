<?php
/* Akun uji buyer@example.test untuk melihat halaman akun.
   tools/php.sh tools/account-fixtures.php <jumlah pesanan> [tanpa-alamat]
   Kuki masuknya ditulis ke .local/uji-kuki.json. Hapus semuanya dengan tools/clean-tests.php. */
require __DIR__ . '/boot.php';
$mail = 'buyer@example.test';
$n    = (int) ( $argv[1] ?? 4 );
if ( ! email_exists( $mail ) ) {
	$id = wc_create_new_customer( $mail, 'buyer-uji', wp_generate_password( 24 ), array( 'first_name' => 'Budi', 'last_name' => 'Santoso', 'display_name' => 'Budi Santoso' ) );
} else {
	$id = email_exists( $mail );
}
$addr = array( 'first_name' => 'Budi', 'last_name' => 'Santoso', 'address_1' => 'Jl. Melati No. 12, RT 03/RW 05', 'address_2' => 'Pagar hijau, sebelah minimarket', 'city' => 'Jakarta Selatan', 'state' => 'JK', 'postcode' => '12130', 'country' => 'ID', 'phone' => '081200000000' );
if ( 'tanpa-alamat' !== ( $argv[2] ?? '' ) ) {
	$c = new WC_Customer( $id );
	foreach ( $addr as $k => $v ) {
		$c->{"set_billing_$k"}( $v );
	}
	$c->set_billing_email( $mail );
	$c->save();
}
$pr = wc_get_products( array( 'limit' => 20, 'orderby' => 'ID', 'order' => 'ASC' ) );
$st = array( 'pending', 'shipped', 'processing', 'completed', 'cancelled', 'completed', 'refunded', 'on-hold' );
add_filter( 'pre_wp_mail', '__return_true' );
for ( $i = $n - 1; $i >= 0; $i-- ) {
	$o = wc_create_order( array( 'customer_id' => $id ) );
	for ( $j = 0; $j <= ( $i * 2 ) % 5; $j++ ) {
		$o->add_product( $pr[ ( $i * 3 + $j ) % count( $pr ) ], 1 + $j % 2 );
	}
	$o->set_address( $addr + array( 'email' => $mail ), 'billing' );
	$o->set_address( $addr, 'shipping' );
	$o->set_payment_method( 0 === $i ? 'mh_demo' : 'cod' );
	$o->set_date_created( time() - $i * 3 * DAY_IN_SECONDS - 600 );
	$o->calculate_totals();
	$o->save();
	// Status disimpan langsung supaya stok dan angka terjual tidak ikut berubah.
	$o->get_data_store()->set_stock_reduced( $o->get_id(), false );
	foreach ( array( 'wc_maybe_reduce_stock_levels', 'wc_update_total_sales_counts' ) as $f ) {
		foreach ( array( 'completed', 'processing', 'on-hold', 'cancelled' ) as $s ) {
			remove_action( "woocommerce_order_status_$s", $f );
		}
	}
	$s = $st[ $i % 8 ];
	$o->set_status( isset( wc_get_order_statuses()[ "wc-$s" ] ) ? $s : 'processing' );
	$o->save();
}
$exp = time() + DAY_IN_SECONDS;
$tok = WP_Session_Tokens::get_instance( $id )->create( $exp );
file_put_contents( dirname( __DIR__ ) . '/.local/uji-kuki.json', wp_json_encode( array( 'name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie( $id, $exp, 'logged_in', $tok ) ) ) );
echo "akun #$id, pesanan ", count( wc_get_orders( array( 'customer_id' => $id, 'limit' => -1, 'return' => 'ids' ) ) ), "\n";
