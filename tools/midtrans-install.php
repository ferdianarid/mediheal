<?php
/** Memasang plugin resmi Midtrans dari wordpress.org. */
require __DIR__ . '/boot.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
if ( ! is_dir( WP_PLUGIN_DIR . '/midtrans-woocommerce' ) ) {
	$i = plugins_api( 'plugin_information', array( 'slug' => 'midtrans-woocommerce', 'fields' => array( 'sections' => false ) ) );
	if ( is_wp_error( $i ) ) { exit( $i->get_error_message() . "\n" ); }
	$r = ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->install( $i->download_link );
	if ( true !== $r ) { exit( 'Pemasangan gagal: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'tidak diketahui' ) . "\n" ); }
}
$f = key( get_plugins( '/midtrans-woocommerce' ) );
$r = activate_plugin( 'midtrans-woocommerce/' . $f );
echo is_wp_error( $r ) ? $r->get_error_message() . "\n" : "midtrans-woocommerce/$f aktif\n";
