<?php /** Membuat pesanan uji milik akun admin untuk halaman "pesanan diterima" (thanks.mjs). Hapus dengan clean-tests.php. */
ob_start(); require __DIR__ . '/order-view-test.php'; $ids = array_map( 'intval', explode( ',', trim( ob_get_clean() ) ) );
$n = array_combine( array( 'pending', 'onhold', 'processing', 'shipped', 'cancelled', 'completed' ), $ids );
foreach ( array( 'cod' => 'processing', 'failed' => 'failed' ) as $k => $st ) {
	$o = wc_create_order( array( 'customer_id' => 1 ) ); $o->add_product( wc_get_products( array( 'limit' => 1 ) )[0], 2 ); $o->set_address( wc_get_order( $ids[0] )->get_address( 'billing' ), 'billing' ); $o->set_address( wc_get_order( $ids[0] )->get_address( 'billing' ), 'shipping' );
	$o->set_payment_method( 'cod' === $k ? 'cod' : 'mh_demo' ); $o->set_payment_method_title( 'cod' === $k ? 'Bayar di tempat (COD)' : 'Pembayaran online (demo)' ); $o->calculate_totals(); $o->save(); $o->update_status( $st ); $n[ $k ] = $o->get_id();
}
echo wp_json_encode( array_map( fn( $id ) => str_replace( home_url( '/' ), '', wc_get_order( $id )->get_checkout_order_received_url() ), $n ), JSON_UNESCAPED_SLASHES );
