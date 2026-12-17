<?php /** Membuat pesanan uji untuk track.mjs: satu milik akun, satu dibatalkan. */
require __DIR__ . '/boot.php'; $out = array(); $p = wc_get_products( array( 'limit' => 1 ) )[0];
foreach ( array( 'akun' => array( 1, 'processing' ), 'batal' => array( 0, 'cancelled' ) ) as $k => $v ) {
	$o = wc_create_order( array( 'customer_id' => $v[0] ) ); $o->add_product( $p, 1 ); $o->set_billing_email( 'buyer@example.test' ); $o->set_payment_method( 'cod' ); $o->calculate_totals(); $o->set_status( $v[1] ); $o->save(); $out[ $k ] = $o->get_id();
}
echo json_encode( $out );
