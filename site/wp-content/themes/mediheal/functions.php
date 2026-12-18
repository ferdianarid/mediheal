<?php
defined( 'ABSPATH' ) || exit;

/* CSS bawaan Hello tidak dipakai; semua gaya ada di assets/theme.css. */
add_filter( 'hello_elementor_enqueue_style', '__return_false' );
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );
add_filter( 'hello_elementor_page_title', '__return_false' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 640, 'single_image_width' => 900, 'product_grid' => array( 'default_columns' => 4, 'default_rows' => 4 ) ) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus( array( 'footer_shop' => __( 'Footer: Shop', 'mediheal' ), 'footer_help' => __( 'Footer: Help', 'mediheal' ), 'footer_info' => __( 'Footer: Information', 'mediheal' ) ) );
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	$u = get_stylesheet_directory_uri();
	$d = get_stylesheet_directory();
	wp_dequeue_style( 'hello-elementor-header-footer' );
	wp_enqueue_style( 'mediheal', "$u/assets/theme.css", array(), filemtime( "$d/assets/theme.css" ) );
	if ( class_exists( 'WooCommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_page( array( 'lacak-pesanan', 'promo', 'voucher', 'kontak', 'wishlist' ) ) ) ) {
		wp_enqueue_style( 'mediheal-shop', "$u/assets/shop.css", array( 'mediheal' ), filemtime( "$d/assets/shop.css" ) );
	}
	wp_enqueue_script( 'mediheal', "$u/assets/theme.js", array(), filemtime( "$d/assets/theme.js" ), array( 'in_footer' => true ) );
}, 30 );
add_filter( 'woocommerce_enqueue_styles', function ( $s ) {
	unset( $s['woocommerce-smallscreen'], $s['woocommerce-layout'], $s['woocommerce-general'] );
	return $s;
} );
add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( get_stylesheet_directory_uri() . '/assets/fonts/inter-latin-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1 );

/* ---------- WooCommerce ---------- */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action( 'woocommerce_before_main_content', function () {
	echo '<main id="content" class="mh-wrap mh-page">';
}, 10 );
add_action( 'woocommerce_after_main_content', function () {
	echo '</main>';
}, 10 );
add_filter( 'woocommerce_breadcrumb_defaults', fn( $d ) => array( 'delimiter' => '<span aria-hidden="true">/</span>' ) + $d );
add_filter( 'woocommerce_output_related_products_args', fn( $a ) => array( 'posts_per_page' => 4, 'columns' => 4 ) + $a );
add_filter( 'woocommerce_upsell_display_args', fn( $a ) => array( 'posts_per_page' => 4, 'columns' => 4 ) + $a );
add_filter( 'woocommerce_cross_sells_columns', fn() => 4 );
add_filter( 'woocommerce_product_loop_start', fn() => '<ul class="products mh-grid mh-grid--4">' );

/* Wishlist dan label hemat di halaman produk. */
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;
	if ( function_exists( 'mh_wish_button' ) ) {
		echo mh_wish_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
add_filter( 'woocommerce_sale_flash', function ( $h, $post, $product ) {
	return function_exists( 'mh_save_badge' ) ? mh_save_badge( $product ) : $h;
}, 10, 3 );

function mh_header_categories() {
	$t = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'menu_order', 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	return is_wp_error( $t ) ? array() : $t;
}
function mh_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' );
}

/* ---------- Customizer: data toko ---------- */
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'mh_store', array( 'title' => __( 'Pharmacy details', 'mediheal' ), 'priority' => 30 ) );
	$f = array(
		'mh_about'   => array( __( 'Short description', 'mediheal' ), 'textarea', __( 'Medicines, health products and advice from licensed pharmacists, delivered to your door.', 'mediheal' ) ),
		'mh_legal'   => array( __( 'Registered business name', 'mediheal' ), 'text', '' ),
		'mh_email'   => array( __( 'Email', 'mediheal' ), 'text', '' ),
		'mh_phone'   => array( __( 'Phone or WhatsApp', 'mediheal' ), 'text', '' ),
		'mh_address' => array( __( 'Address', 'mediheal' ), 'textarea', '' ),
		'mh_license' => array( __( 'Pharmacy licence number', 'mediheal' ), 'text', '' ),
		'mh_hours'   => array( __( 'Opening hours', 'mediheal' ), 'textarea', '' ),
		'mh_report_days' => array( __( 'Days to report a problem after delivery', 'mediheal' ), 'number', '' ),
		'mh_refund_days' => array( __( 'Working days to send a refund', 'mediheal' ), 'number', '' ),
		'mh_cities'  => array( __( 'Delivery cities, one per line', 'mediheal' ), 'textarea', "Jakarta\nBogor\nDepok\nTangerang\nBekasi\nBandung\nSurabaya" ),
	);
	foreach ( $f as $id => $a ) {
		$c->add_setting( $id, array( 'default' => $a[2], 'sanitize_callback' => 'sanitize_textarea_field' ) );
		$c->add_control( $id, array( 'label' => $a[0], 'type' => $a[1], 'section' => 'mh_store' ) );
	}
} );

/* Pencarian tanpa kata kunci (misalnya dari tautan lama) dibawa ke daftar semua produk. */
add_action( 'template_redirect', function () {
	if ( is_search() && '' === trim( get_search_query( false ) ) && function_exists( 'wc_get_page_permalink' ) ) {
		wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
		exit;
	}
} );
