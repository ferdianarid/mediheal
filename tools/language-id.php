<?php
/** Memasang paket bahasa Indonesia resmi dari wordpress.org untuk WordPress, WooCommerce, Elementor, dan Hello. */
require __DIR__ . '/boot.php';
require_once ABSPATH . 'wp-admin/includes/translation-install.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
if ( 'id_ID' !== wp_download_language_pack( 'id_ID' ) ) { exit( "Paket inti gagal diunduh\n" ); }
update_option( 'WPLANG', 'id_ID' );
delete_site_transient( 'update_plugins' ); delete_site_transient( 'update_themes' );
wp_clean_update_cache(); wp_update_plugins(); wp_update_themes();
$list = wp_get_translation_updates();
if ( $list ) { ( new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() ) )->bulk_upgrade( $list, array( 'clear_update_cache' => false ) ); }
foreach ( array( '', 'plugins/', 'themes/' ) as $d ) { foreach ( glob( WP_LANG_DIR . "/$d*id_ID.mo" ) as $f ) { echo $d, basename( $f ), ' ', filesize( $f ), "\n"; } }
