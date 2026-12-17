<?php
/** Membuat halaman Promo, tiga kupon contoh, dan tautan di footer. Aman diulang: kupon yang sudah ada tidak diubah. */
require __DIR__ . '/boot.php';
$p  = get_page_by_path( 'promo' );
$id = $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'promo', 'post_title' => 'Promo dan kupon', 'post_content' => '<!-- wp:shortcode -->[mh_promo]<!-- /wp:shortcode -->' ) );
$menu = get_nav_menu_locations()['footer_shop'] ?? 0;
if ( $menu && ! in_array( (string) $id, wp_list_pluck( wp_get_nav_menu_items( $menu ) ?: array(), 'object_id' ), true ) ) {
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Promo', 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
}
foreach ( array(
	'SEHAT10'      => array( 'discount_type' => 'percent', 'amount' => 10, 'minimum_amount' => 100000, 'usage_limit_per_user' => 1, 'date_expires' => '2027-02-01', 'description' => 'Berlaku untuk semua produk di apotek kami.' ),
	'HEMAT25'      => array( 'discount_type' => 'fixed_cart', 'amount' => 25000, 'minimum_amount' => 200000, 'description' => 'Potongan langsung untuk belanja bulanan.' ),
	'ONGKIRGRATIS' => array( 'discount_type' => 'fixed_cart', 'amount' => 0, 'free_shipping' => true, 'minimum_amount' => 100000, 'description' => 'Pesanan diantar tanpa ongkos kirim.' ),
) as $code => $d ) {
	if ( wc_get_coupon_id_by_code( $code ) ) { echo "$code sudah ada\n"; continue; }
	$c = new WC_Coupon(); $c->set_code( $code ); $c->set_props( $d + array( 'individual_use' => true ) ); $c->update_meta_data( '_mh_public', '1' ); $c->save(); echo "$code dibuat\n";
}
// Gratis ongkir berlaku bila belanja mencapai batas ATAU memakai kupon gratis ongkir.
foreach ( array_merge( array( 0 ), array_column( WC_Shipping_Zones::get_zones(), 'zone_id' ) ) as $z ) {
	foreach ( ( new WC_Shipping_Zone( $z ) )->get_shipping_methods() as $m ) {
		if ( 'free_shipping' === $m->id && 'min_amount' === ( $m->instance_settings['requires'] ?? '' ) ) { update_option( $m->get_instance_option_key(), array( 'requires' => 'either' ) + $m->instance_settings ); WC_Cache_Helper::get_transient_version( 'shipping', true ); echo "Gratis ongkir: batas belanja atau kupon\n"; }
	}
}
echo get_permalink( $id ), "\n";
