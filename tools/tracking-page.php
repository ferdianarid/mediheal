<?php
/** Membuat halaman Lacak Pesanan dan menambahkannya ke menu footer Bantuan. Aman diulang. */
require __DIR__ . '/boot.php';
$p  = get_page_by_path( 'lacak-pesanan' );
$id = $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'lacak-pesanan', 'post_title' => 'Lacak pesanan', 'post_content' => '<!-- wp:shortcode -->[woocommerce_order_tracking]<!-- /wp:shortcode -->' ) );
$menu = get_nav_menu_locations()['footer_help'] ?? 0;
$has  = array_filter( wp_get_nav_menu_items( $menu ) ?: array(), fn( $i ) => (int) $i->object_id === $id || untrailingslashit( $i->url ) === untrailingslashit( get_permalink( $id ) ) );
if ( $menu && ! $has ) {
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Lacak pesanan', 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => 1 ) );
}
echo get_permalink( $id ), "\n";
