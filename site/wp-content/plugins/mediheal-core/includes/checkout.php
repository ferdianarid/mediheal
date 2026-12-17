<?php
/**
 * Checkout: isian secukupnya (satu kolom nama, tanpa perusahaan dan negara), pemeriksaan yang jelas,
 * kupon di ringkasan, dan tombol yang memuat total. Susunannya ada di tema: woocommerce/checkout/.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Isian ---------- */
// Label alamat diatur di sini, bukan di isian checkout, karena skrip WooCommerce menulis ulang label dari data ini.
add_filter( 'woocommerce_default_address_fields', function ( $f ) {
	$set = array(
		'first_name' => array( 'label' => __( 'Full name', 'mediheal' ) ),
		'address_1' => array( 'label' => __( 'Full address', 'mediheal' ), 'placeholder' => __( 'Street, house number, RT/RW, village', 'mediheal' ) ),
		'address_2' => array( 'label' => __( 'Landmark', 'mediheal' ), 'label_class' => array(), 'placeholder' => __( 'For example: next to the mosque, green fence', 'mediheal' ), 'required' => false ),
		'state'     => array( 'priority' => 65 ),
		'city'      => array( 'label' => __( 'City or regency', 'mediheal' ), 'class' => array( 'form-row-first', 'address-field' ) ),
		'postcode'  => array( 'class' => array( 'form-row-last', 'address-field' ) ),
		'phone'     => array( 'label' => __( 'Phone or WhatsApp', 'mediheal' ), 'priority' => 25 ),
	);
	foreach ( $set as $k => $v ) {
		if ( isset( $f[ $k ] ) ) {
			$f[ $k ] = array_merge( $f[ $k ], $v );
		}
	}
	return $f;
}, 20 );

/** Isian alamat secukupnya; dipakai checkout dan halaman akun. */
function mh_shape_address( $f, $t ) {
	unset( $f[ "{$t}_company" ], $f[ "{$t}_last_name" ] );
	if ( isset( $f[ "{$t}_first_name" ] ) ) {
		$f[ "{$t}_first_name" ] = array_merge( $f[ "{$t}_first_name" ], array(
			'label'        => __( 'Full name', 'mediheal' ),
			'class'        => array( 'form-row-wide' ),
			'autocomplete' => 'name',
			'priority'     => 10,
		) );
	}
	// Toko hanya mengirim ke satu negara, jadi kolomnya tetap terkirim tetapi tidak perlu dilihat.
	$countries = 'shipping' === $t ? WC()->countries->get_shipping_countries() : WC()->countries->get_allowed_countries();
	if ( isset( $f[ "{$t}_country" ] ) && 1 === count( $countries ) ) {
		$f[ "{$t}_country" ]['class'][] = 'mh-hide';
	}
	if ( isset( $f[ "{$t}_postcode" ] ) ) {
		$f[ "{$t}_postcode" ]['custom_attributes'] = array( 'inputmode' => 'numeric', 'maxlength' => 5 );
	}
	return $f;
}

add_filter( 'woocommerce_checkout_fields', function ( $f ) {
	foreach ( array( 'billing', 'shipping' ) as $t ) {
		if ( empty( $f[ $t ] ) ) {
			continue;
		}
		$f[ $t ] = mh_shape_address( $f[ $t ], $t );
	}
	$f['billing']['billing_email'] = array_merge( $f['billing']['billing_email'] ?? array(), array( 'label' => __( 'Email', 'mediheal' ), 'class' => array( 'form-row-first' ), 'priority' => 1 ) );
	$f['billing']['billing_phone'] = array_merge( $f['billing']['billing_phone'] ?? array(), array( 'label' => __( 'Phone or WhatsApp', 'mediheal' ), 'class' => array( 'form-row-last' ), 'priority' => 2 ) );
	if ( ! empty( $f['shipping'] ) ) {
		$f['shipping']['shipping_phone'] = array( 'label' => __( 'Phone or WhatsApp', 'mediheal' ), 'type' => 'tel', 'required' => true, 'class' => array( 'form-row-wide' ), 'autocomplete' => 'tel', 'priority' => 20 );
	}
	if ( isset( $f['order']['order_comments'] ) ) {
		$f['order']['order_comments'] = array_merge( $f['order']['order_comments'], array(
			'label'             => __( 'Note for the pharmacy or courier', 'mediheal' ),
			'placeholder'       => __( 'For example: leave it with the security guard', 'mediheal' ),
			'custom_attributes' => array( 'rows' => 2 ),
		) );
	}
	return $f;
}, 100 );

/* Satu kolom nama di layar, tetapi tetap disimpan sebagai nama depan dan belakang seperti saat mendaftar. */
foreach ( array( 'billing', 'shipping' ) as $mh_t ) {
	add_filter( 'default_checkout_' . $mh_t . '_first_name', function ( $v ) use ( $mh_t ) {
		$last = WC()->customer ? trim( (string) WC()->customer->{"get_{$mh_t}_last_name"}() ) : '';
		return trim( $v . ' ' . $last );
	} );
}
add_filter( 'woocommerce_checkout_posted_data', function ( $d ) {
	foreach ( array( 'billing', 'shipping' ) as $t ) {
		if ( isset( $d[ "{$t}_first_name" ] ) && empty( $d[ "{$t}_last_name" ] ) ) {
			$p = explode( ' ', trim( preg_replace( '/\s+/', ' ', $d[ "{$t}_first_name" ] ) ), 2 );
			$d[ "{$t}_first_name" ] = $p[0];
			$d[ "{$t}_last_name" ]  = $p[1] ?? '';
		}
	}
	return $d;
} );

// "Penagihan Email harus diisi" jadi "Email harus diisi"; untuk penerima lain: "Alamat lengkap penerima harus diisi".
add_filter( 'gettext_with_context_woocommerce', function ( $t, $text, $ctx ) {
	if ( 'checkout-validation' === $ctx && 'Billing %s' === $text ) {
		return '%s';
	}
	/* translators: %s: field name */
	return 'checkout-validation' === $ctx && 'Shipping %s' === $text ? __( '%s of the recipient', 'mediheal' ) : $t;
}, 10, 3 );

add_action( 'woocommerce_after_checkout_validation', function ( $d, $errors ) {
	$ship = ! empty( $d['ship_to_different_address'] ) && WC()->cart->needs_shipping_address();
	foreach ( $ship ? array( 'billing', 'shipping' ) : array( 'billing' ) as $t ) {
		$tel = preg_replace( '/[\s().-]/', '', $d[ "{$t}_phone" ] ?? '' );
		if ( '' !== $tel && ! preg_match( '/^\+?\d{8,15}$/', $tel ) && ! $errors->get_error_messages( "{$t}_phone_validation" ) ) {
			$errors->add( "{$t}_phone_validation", __( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ), array( 'id' => "{$t}_phone" ) );
		}
		$zip = trim( $d[ "{$t}_postcode" ] ?? '' );
		if ( '' !== $zip && 'ID' === ( $d[ "{$t}_country" ] ?? '' ) && ! preg_match( '/^\d{5}$/', $zip ) && ! $errors->get_error_messages( "{$t}_postcode_validation" ) ) {
			$errors->add( "{$t}_postcode_validation", __( 'The postal code must have 5 digits.', 'mediheal' ), array( 'id' => "{$t}_postcode" ) );
		}
	}
}, 10, 2 );

/* ---------- Susunan ---------- */
add_action( 'init', function () {
	remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
} );

function mh_checkout_total() {
	return html_entity_decode( wp_strip_all_tags( wc_price( WC()->cart->get_total( 'edit' ) ) ), ENT_QUOTES, 'UTF-8' );
}
// Total di judul ringkasan (terlihat di HP) ikut berubah saat kupon atau alamat berubah.
add_filter( 'woocommerce_update_order_review_fragments', function ( $f ) {
	$f['.mh-co__total'] = '<b class="mh-co__total">' . esc_html( mh_checkout_total() ) . '</b>';
	return $f;
} );

/* Tombol menyebut apa yang terjadi berikutnya dan jumlahnya. */
add_filter( 'woocommerce_available_payment_gateways', function ( $g ) {
	if ( is_admin() && ! wp_doing_ajax() || ! WC()->cart || ! is_checkout() || is_wc_endpoint_url() ) {
		return $g;
	}
	foreach ( $g as $id => $x ) {
		if ( 'cod' !== $id ) {
			/* translators: %s: amount */
			$x->order_button_text = sprintf( __( 'Continue to pay %s', 'mediheal' ), mh_checkout_total() );
		}
	}
	return $g;
}, 50 );
add_filter( 'woocommerce_order_button_text', function ( $t ) {
	/* translators: %s: amount */
	return WC()->cart && ! WC()->cart->is_empty() ? sprintf( __( 'Place order, %s', 'mediheal' ), mh_checkout_total() ) : $t;
} );
