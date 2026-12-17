<?php
/** Mengaktifkan plugin dan theme serta mengatur toko. Jalankan sebelum seed.php. */
require __DIR__ . '/boot.php';

/* ---------- Plugin, theme, pengaturan ---------- */
$r = activate_plugin( 'mediheal-core/mediheal-core.php' );
if ( is_wp_error( $r ) ) { exit( $r->get_error_message() . "\n" ); }
switch_theme( 'mediheal' );
foreach ( array(
	'blogname' => 'MediHeal', 'blogdescription' => 'Your trusted online pharmacy', 'permalink_structure' => '/%postname%/', 'timezone_string' => 'Asia/Jakarta',
	'default_comment_status' => 'closed', 'woocommerce_currency' => 'USD', 'woocommerce_currency_pos' => 'left_space', 'woocommerce_default_country' => 'BD:BD-13',
	'woocommerce_store_city' => 'Dhaka City', 'woocommerce_coming_soon' => 'no', 'woocommerce_manage_stock' => 'yes', 'woocommerce_calc_taxes' => 'no',
	'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_enable_signup_and_login_from_checkout' => 'yes', 'woocommerce_enable_myaccount_registration' => 'yes',
	'woocommerce_thumbnail_cropping' => 'uncropped', 'woocommerce_allow_tracking' => 'no', 'woocommerce_show_marketplace_suggestions' => 'no',
	'woocommerce_onboarding_profile' => array( 'skipped' => true ), 'woocommerce_task_list_hidden' => 'yes', 'woocommerce_enable_reviews' => 'yes',
	'elementor_google_font' => '0', 'elementor_disable_color_schemes' => 'yes', 'elementor_disable_typography_schemes' => 'yes', 'elementor_onboarded' => true, 'elementor_allow_tracking' => 'no',
) as $k => $v ) { update_option( $k, $v ); }
delete_transient( '_wc_activation_redirect' );
delete_transient( 'elementor_activation_redirect' );

echo "Pengaturan siap\n";
