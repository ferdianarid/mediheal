<?php
/**
 * Plugin Name: MediHeal Core
 * Description: Widget Elementor, kartu produk, wishlist, pilihan lokasi, dan unggah resep untuk toko MediHeal.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce, elementor
 * Text Domain: mediheal
 */
defined( 'ABSPATH' ) || exit;

define( 'MH_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'MH_CORE_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
	}
} );

require MH_CORE_DIR . 'includes/icons.php';
require MH_CORE_DIR . 'includes/prescription.php';

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	require MH_CORE_DIR . 'includes/products.php';
	require MH_CORE_DIR . 'includes/wishlist.php';
	require MH_CORE_DIR . 'includes/location.php';
	require MH_CORE_DIR . 'includes/shipping.php';
	require MH_CORE_DIR . 'includes/midtrans.php';
	require MH_CORE_DIR . 'includes/demo-payment.php';
	require MH_CORE_DIR . 'includes/tracking.php';
	require MH_CORE_DIR . 'includes/promo.php';
	require MH_CORE_DIR . 'includes/deals.php';
	require MH_CORE_DIR . 'includes/account.php';
	require MH_CORE_DIR . 'includes/account-pages.php';
	require MH_CORE_DIR . 'includes/checkout.php';
	require MH_CORE_DIR . 'includes/cart.php';
	require MH_CORE_DIR . 'includes/product-page.php';
	require MH_CORE_DIR . 'includes/shop.php';
	require MH_CORE_DIR . 'includes/info.php';
	require MH_CORE_DIR . 'includes/contact.php';
	require MH_CORE_DIR . 'includes/chat.php';
	require MH_CORE_DIR . 'includes/blog.php';
	require MH_CORE_DIR . 'includes/receipt.php';
	require MH_CORE_DIR . 'includes/not-found.php';
	require MH_CORE_DIR . 'includes/faq.php';
	require MH_CORE_DIR . 'includes/policy.php';
	require MH_CORE_DIR . 'includes/returns.php';
} );

// Theme dan plugin memakai satu berkas bahasa, di folder languages plugin ini.
add_action( 'after_setup_theme', function () {
	load_plugin_textdomain( 'mediheal', false, 'mediheal-core/languages' );
}, 0 );

function mh_asset_ver( $rel ) {
	return (string) filemtime( MH_CORE_DIR . $rel );
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'mediheal-core', MH_CORE_URL . 'assets/core.css', array(), mh_asset_ver( 'assets/core.css' ) );
	wp_enqueue_script( 'mediheal-core', MH_CORE_URL . 'assets/core.js', array( 'jquery' ), mh_asset_ver( 'assets/core.js' ), array( 'in_footer' => true ) );
	wp_localize_script( 'mediheal-core', 'mediheal', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'mediheal' ),
		'user'  => get_current_user_id(),
		'wish'  => mh_wish_get(),
		'i18n'  => array(
			'faq'      => array(
				'one'  => __( '1 answer found', 'mediheal' ),
				/* translators: %d: number of answers */
				'many' => __( '%d answers found', 'mediheal' ),
			),
			'saved'    => __( 'Saved to wishlist', 'mediheal' ),
			'removed'  => __( 'Removed from wishlist', 'mediheal' ),
			'cleared'  => __( 'Wishlist cleared', 'mediheal' ),
			'undo'     => __( 'Undo', 'mediheal' ),
			'adding'   => __( 'Adding…', 'mediheal' ),
			'added'    => __( 'Added to cart', 'mediheal' ),
			'failed'   => __( 'Something went wrong. Please try again.', 'mediheal' ),
			'viewCart' => __( 'View cart', 'mediheal' ),
			/* translators: %d: number of fields */
			'fix'      => __( 'Please check the fields marked in red: %d.', 'mediheal' ),
			/* translators: %d: stock */
			'stock'    => __( 'Only %d left', 'mediheal' ),
			'total'    => __( 'Total', 'mediheal' ),
			'copied'   => __( 'Copied', 'mediheal' ),
			'cancel'   => __( 'Cancel this order? This cannot be undone.', 'mediheal' ),
		),
		'cart'  => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
	) );
}, 5 );

add_action( 'elementor/elements/categories_registered', function ( $m ) {
	$m->add_category( 'mediheal', array( 'title' => 'MediHeal', 'icon' => 'eicon-cart' ) );
} );

add_action( 'elementor/widgets/register', function ( $m ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	require_once MH_CORE_DIR . 'widgets/base.php';
	foreach ( array( 'Hero', 'Categories', 'Products', 'Deals', 'Promos', 'Testimonials' ) as $w ) {
		require_once MH_CORE_DIR . 'widgets/' . strtolower( $w ) . '.php';
		$c = "MediHeal\\Widgets\\$w";
		$m->register( new $c() );
	}
} );

register_activation_hook( __FILE__, function () {
	mh_rx_register();
	flush_rewrite_rules();
} );
