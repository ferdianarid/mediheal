<?php /** Membuat pesanan uji milik akun admin untuk semua status, dipakai vo.mjs. Hapus dengan clean-tests.php. */
require __DIR__ . '/boot.php'; $ids = array(); $ps = wc_get_products( array( 'limit' => 4, 'stock_status' => 'instock' ) );
foreach ( array( 'pending', 'on-hold', 'processing', 'shipped', 'cancelled', 'completed' ) as $n => $st ) {
	$o = wc_create_order( array( 'customer_id' => 1 ) );
	foreach ( array_slice( $ps, 0, 'shipped' === $st ? 4 : 1 ) as $k => $p ) { $o->add_product( $p, $k + 1 ); }
	$ad = array( 'first_name' => 'Pembeli', 'last_name' => 'Uji', 'address_1' => 'Jl. Contoh Panjang Sekali No. 123, RT 04 RW 07', 'city' => 'Jakarta', 'state' => 'JK', 'postcode' => '10110', 'country' => 'ID' );
	$o->set_address( $ad + array( 'phone' => '081200000000', 'email' => 'buyer@example.test' ), 'billing' );
	$o->set_address( 'shipped' === $st ? array( 'first_name' => 'Penerima', 'address_1' => 'Jl. Lain No. 9', 'phone' => '081300000000' ) + $ad : $ad, 'shipping' );
	$s = new WC_Order_Item_Shipping(); $s->set_method_title( 'Pengiriman standar' ); $s->set_total( 15000 ); $o->add_item( $s );
	$o->set_payment_method( $n < 3 ? 'mh_demo' : 'cod' ); $o->set_payment_method_title( $n < 3 ? 'Pembayaran online (demo)' : 'Bayar di tempat (COD)' ); $o->calculate_totals();
	if ( 'shipped' === $st ) { $o->set_customer_note( "Tolong titip di satpam.\nTerima kasih." ); $o->update_meta_data( '_mh_courier', 'J&T Express' ); $o->update_meta_data( '_mh_resi', 'JP0012345678901' ); }
	$o->save(); $o->update_status( $st );
	if ( 'shipped' === $st ) { $o->add_order_note( 'Sirup kami bungkus terpisah. Simpan di tempat sejuk.', 1 ); }
	$ids[] = $o->get_id();
}
echo implode( ',', $ids );
