<?php
/**
 * Halaman produk: harga, tombol jumlah, info kirim dan kupon, rincian, dan bilah beli untuk HP.
 * Susunan bagian bawahnya ada di tema: woocommerce/single-product/tabs/tabs.php.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	// Label hemat pindah ke samping harga; SKU dan kategori pindah ke rincian.
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	add_action( 'woocommerce_single_product_summary', 'mh_product_price', 10 );
	add_action( 'woocommerce_single_product_summary', 'mh_product_sold_out', 31 );
	add_action( 'woocommerce_single_product_summary', 'mh_product_facts', 40 );
	add_action( 'woocommerce_after_single_product', 'mh_product_bar' );
} );

function mh_product_price() {
	global $product;
	$pack = $product->get_meta( '_mh_pack' );
	echo '<div class="mh-price"><p class="' . esc_attr( apply_filters( 'woocommerce_product_price_class', 'price' ) ) . '">' . $product->get_price_html() . '</p>' . ( $pack ? '<span class="mh-price__pack">/ ' . esc_html( $pack ) . '</span>' : '' ) . mh_save_badge( $product ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/* Pembeli cukup tahu barangnya ada; angkanya baru berguna saat hampir habis. */
add_filter( 'woocommerce_get_availability', function ( $a, $product ) {
	if ( ! $product->is_in_stock() || ! $product->managing_stock() || $product->is_on_backorder( 1 ) ) {
		return $a;
	}
	$n   = (int) $product->get_stock_quantity();
	$low = $n <= max( 5, (int) wc_get_low_stock_amount( $product ) );
	/* translators: %d: stock */
	return array( 'availability' => $low ? sprintf( __( 'Only %d left', 'mediheal' ), $n ) : __( 'In stock', 'mediheal' ), 'class' => $low ? 'in-stock is-low' : 'in-stock' );
}, 10, 2 );

/* Tombol kurang dan tambah di kiri kanan kolom jumlah. Skripnya sama dengan yang di keranjang. */
function mh_product_has_step() {
	global $product;
	// Di produk grup, $product berganti menjadi anaknya; jumlahnya boleh 0, jadi tetap memakai kolom biasa.
	return is_product() && $product instanceof WC_Product && get_queried_object_id() === $product->get_id() && ! $product->is_sold_individually() && 1 !== $product->get_max_purchase_quantity();
}
add_action( 'woocommerce_before_add_to_cart_quantity', function () {
	global $product;
	if ( mh_product_has_step() ) {
		/* translators: %s: product name */
		echo '<div class="mh-step"><button type="button" data-mh-step="-1" disabled aria-label="' . esc_attr( sprintf( __( 'Reduce quantity of %s', 'mediheal' ), $product->get_name() ) ) . '">' . mh_icon( 'minus' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 99 );
add_action( 'woocommerce_after_add_to_cart_quantity', function () {
	global $product;
	if ( mh_product_has_step() ) {
		/* translators: %s: product name */
		echo '<button type="button" data-mh-step="1" aria-label="' . esc_attr( sprintf( __( 'Increase quantity of %s', 'mediheal' ), $product->get_name() ) ) . '">' . mh_icon( 'plus' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 1 );

/** Jumlah produk ini yang sudah di keranjang. data-left: sisa yang masih bisa ditambah, kosong bila tak terbatas. */
function mh_in_cart( $product ) {
	$n = 0;
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $i ) {
		$n += $i['product_id'] === $product->get_id() ? $i['quantity'] : 0;
	}
	$max  = $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity();
	$left = $max > 0 ? max( 0, $max - $n ) : '';
	/* translators: %d: number of items */
	$text = 0 === $left && ! $product->is_sold_individually() ? __( 'All available stock is already in your cart.', 'mediheal' ) : sprintf( __( 'Already in your cart: %d.', 'mediheal' ), $n );
	return '<p class="mh-incart" id="mh-incart-' . $product->get_id() . '" data-left="' . esc_attr( $left ) . '"' . ( $n ? '' : ' hidden' ) . '>' . mh_icon( 'check' ) . '<span>' . esc_html( $text ) . ' <a href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'mediheal' ) . '</a></span></p>';
}
add_action( 'woocommerce_after_add_to_cart_form', function () {
	global $product;
	if ( is_product() && $product->is_type( 'simple' ) ) {
		echo mh_in_cart( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$p = isset( $_POST['product_id'] ) ? wc_get_product( absint( $_POST['product_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( $p && $p->is_type( 'simple' ) && 'publish' === $p->get_status() ) {
		$f[ '#mh-incart-' . $p->get_id() ] = mh_in_cart( $p );
	}
	return $f;
} );

function mh_product_sold_out() {
	global $product;
	if ( $product->is_in_stock() ) {
		return;
	}
	$cat = get_the_terms( $product->get_id(), 'product_cat' );
	$url = $cat && ! is_wp_error( $cat ) ? get_term_link( $cat[0] ) : wc_get_page_permalink( 'shop' );
	echo '<div class="mh-gone"><p>' . esc_html__( 'Save it to your wishlist so it is easy to find later.', 'mediheal' ) . '</p><div><a class="mh-btn mh-btn--green" href="' . esc_url( $url ) . '">' . esc_html__( 'See similar products', 'mediheal' ) . '</a>' . mh_wish_button( $product ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Kupon publik yang berlaku untuk produk ini. Syarat belanja minimum tetap tertulis di halaman Promo. */
function mh_product_coupons( $product ) {
	$id   = $product->get_id();
	$cats = wc_get_product_cat_ids( $id );
	return array_filter( mh_promo_coupons(), fn( $c ) => ( ! $c->get_product_ids() || in_array( $id, $c->get_product_ids(), true ) )
		&& ! in_array( $id, $c->get_excluded_product_ids(), true )
		&& ( ! $c->get_product_categories() || array_intersect( $cats, $c->get_product_categories() ) )
		&& ! array_intersect( $cats, $c->get_excluded_product_categories() )
		&& ! ( $c->get_exclude_sale_items() && $product->is_on_sale() ) );
}

function mh_product_facts() {
	global $product;
	$rows = array();
	if ( $product->needs_shipping() ) {
		/* translators: %s: city */
		$rows[] = array( 'truck', sprintf( esc_html__( 'Delivered to %s', 'mediheal' ), '<span data-mh-city-name>' . esc_html( mh_current_city() ) . '</span>' ), do_shortcode( '[mh_shipping]' ) );
	}
	$codes = array_map( fn( $c ) => strtoupper( $c->get_code() ), mh_product_coupons( $product ) );
	if ( $codes ) {
		$rows[] = array( 'tag', esc_html__( 'Coupons you can use', 'mediheal' ), esc_html( implode( ', ', array_slice( $codes, 0, 3 ) ) ) . '. <a href="' . esc_url( mh_voucher_url() ) . '">' . esc_html__( 'See the terms', 'mediheal' ) . '</a>' );
	}
	$pct = function_exists( 'mh_cashback_pct' ) ? mh_cashback_pct( $product ) : 0;
	if ( $pct && '' !== $product->get_price() ) {
		/* translators: 1: percentage, 2: amount */
		$rows[] = array( 'wallet', esc_html( sprintf( __( 'Cashback %1$d%% (about %2$s)', 'mediheal' ), $pct, mh_plain_price( mh_cashback_round( wc_get_price_excluding_tax( $product ) * $pct / 100 ) ) ) ), esc_html__( 'Given as a voucher once your order is completed.', 'mediheal' ) . ' <a href="' . esc_url( mh_deals_url() . '#cashback' ) . '">' . esc_html__( 'How it works', 'mediheal' ) . '</a>' );
	}
	$rows[] = array( 'return', esc_html__( 'Wrong, damaged or missing items', 'mediheal' ), esc_html__( 'We replace them or refund you.', 'mediheal' ) . ' <a href="' . esc_url( mh_page_url( 'pengembalian' ) ) . '">' . esc_html__( 'How it works', 'mediheal' ) . '</a>' );
	echo '<ul class="mh-facts">';
	foreach ( $rows as $r ) {
		echo '<li>' . mh_icon( $r[0] ) . '<div><b>' . $r[1] . '</b><p>' . $r[2] . '</p></div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</ul>';
}

/* Keterangan dan atribut digabung jadi satu bagian. */
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	unset( $tabs['additional_information'] );
	$tabs['description'] = array( 'title' => __( 'Product information', 'mediheal' ), 'priority' => 10, 'callback' => 'mh_product_about' );
	return $tabs;
}, 98 );

function mh_product_about() {
	global $product;
	$text  = trim( $product->get_description() );
	$short = trim( $product->get_short_description() );
	// Kalimat yang sudah tampil di samping foto tidak diulang.
	if ( $short && $text !== $short && 0 === strpos( $text, $short ) ) {
		$text = trim( substr( $text, strlen( $short ) ) );
	}
	$rows = array(
		__( 'Pack size', 'mediheal' )    => esc_html( $product->get_meta( '_mh_pack' ) ),
		__( 'Category', 'mediheal' )     => array( (int) get_option( 'default_product_cat' ) ) === array_map( 'intval', $product->get_category_ids() ) ? '' : wc_get_product_category_list( $product->get_id() ),
		__( 'Product code', 'mediheal' ) => esc_html( $product->get_sku() ),
		__( 'Weight', 'mediheal' )       => $product->has_weight() ? esc_html( wc_format_weight( $product->get_weight() ) ) : '',
		__( 'Dimensions', 'mediheal' )   => $product->has_dimensions() ? esc_html( html_entity_decode( wc_format_dimensions( $product->get_dimensions( false ) ) ) ) : '',
	);
	foreach ( $product->get_attributes() as $a ) {
		if ( $a instanceof WC_Product_Attribute && $a->get_visible() ) {
			$v = $a->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $a->get_name(), array( 'fields' => 'names' ) ) : $a->get_options();
			$rows[ wc_attribute_label( $a->get_name(), $product ) ] = esc_html( implode( ', ', $v ) );
		}
	}
	echo '<div class="mh-about"><div class="mh-about__text">';
	if ( $text && $text !== $short ) {
		echo apply_filters( 'the_content', $text ); // phpcs:ignore WordPress.Security.EscapeOutput, WordPress.NamingConventions.PrefixAllGlobals
	}
	echo '<p class="mh-about__ask">' . mh_icon( 'help' ) . '<span>' . esc_html__( 'Read the label before use. Not sure if this product suits you?', 'mediheal' ) . ' <a href="' . esc_url( mh_page_url( 'kontak' ) ) . '">' . esc_html__( 'Ask us first', 'mediheal' ) . '</a></span></p></div><dl class="mh-about__list">'; // phpcs:ignore WordPress.Security.EscapeOutput
	foreach ( array_filter( $rows ) as $k => $v ) {
		echo '<div><dt>' . esc_html( $k ) . '</dt><dd>' . wp_kses_post( $v ) . '</dd></div>';
	}
	echo '</dl></div>';
}

/* Formulir ulasan dibuka bila diperlukan, supaya halaman tidak dipenuhi kolom kosong. */
add_action( 'comment_form_before', function () {
	if ( is_product() ) {
		echo '<details class="mh-write"><summary class="button">' . esc_html__( 'Write a review', 'mediheal' ) . '</summary>';
	}
} );
add_action( 'comment_form_after', function () {
	if ( is_product() ) {
		echo '</details>';
	}
} );

/*
 * Ulasan dari akun yang sudah membeli produknya (pesanan dibayar) langsung tayang.
 * Ulasan lain, atau yang berisi tautan, tetap diperiksa apoteker dulu.
 */
function mh_review_by_buyer( $user_id, $product_id ) {
	return $user_id && 'product' === get_post_type( $product_id ) && wc_customer_bought_product( '', $user_id, $product_id );
}
add_filter( 'pre_comment_approved', function ( $approved, $data ) {
	$user = (int) ( $data['user_id'] ?? 0 );
	if ( ! in_array( $approved, array( 0, 1 ), true ) || 'review' !== ( $data['comment_type'] ?? '' ) || user_can( $user, 'moderate_comments' ) ) {
		return $approved;
	}
	// Ulasan pernah disetujui tidak cukup: ulasan untuk produk yang belum dibeli tetap diperiksa.
	return (int) ( mh_review_by_buyer( $user, (int) ( $data['comment_post_ID'] ?? 0 ) ) && ! preg_match( '#https?://|www\.#i', (string) ( $data['comment_content'] ?? '' ) ) );
}, 20, 2 );
add_action( 'comment_form_top', function () {
	if ( is_product() ) {
		$buyer = mh_review_by_buyer( get_current_user_id(), get_the_ID() );
		echo '<p class="mh-write__note">' . mh_icon( $buyer ? 'verified' : 'clock' ) . '<span>' . esc_html( $buyer ? __( 'You bought this product, so your review appears right away.', 'mediheal' ) : __( 'Reviews from customers who bought this product appear right away. Other reviews appear after our pharmacist checks them.', 'mediheal' ) ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
} );
add_filter( 'gettext_woocommerce', function ( $t, $text ) {
	return 'Your review is awaiting approval' === $text ? __( 'Thank you. Only you can see this review until our pharmacist has checked it.', 'mediheal' ) : $t;
}, 10, 2 );
/* Kategori yang isinya sedikit dilengkapi produk terlaris, supaya barisnya penuh. */
add_filter( 'woocommerce_related_products', function ( $ids, $product_id ) {
	if ( count( $ids ) < 4 ) {
		foreach ( mh_query_products( 'best', 12 ) as $p ) {
			if ( count( $ids ) < 4 && $p->get_id() !== $product_id && ! in_array( $p->get_id(), array_map( 'intval', $ids ), true ) && $p->is_in_stock() ) {
				$ids[] = $p->get_id();
			}
		}
	}
	return $ids;
}, 10, 2 );
add_filter( 'woocommerce_product_related_products_heading', fn() => __( 'Other products', 'mediheal' ) );

/** Harga dan tombol beli di bawah layar HP selama tombol aslinya tidak terlihat. */
function mh_product_bar() {
	global $product;
	if ( ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	echo '<div class="mh-cart__bar mh-buybar is-off"><span>' . esc_html( $product->get_meta( '_mh_pack' ) ) . '<b>' . esc_html( mh_plain_price( wc_get_price_to_display( $product ) ) ) . '</b></span><button type="button" class="button alt" data-mh-buy>' . esc_html__( 'Add to Cart', 'mediheal' ) . '</button></div>';
}
