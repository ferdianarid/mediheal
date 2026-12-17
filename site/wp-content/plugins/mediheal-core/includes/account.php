<?php
defined( 'ABSPATH' ) || exit;

/* Daftar, masuk, dan menu akun pembeli. */

function mh_is_register() {
	return isset( $_POST['register'] ) || 'daftar' === ( $_GET['aksi'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
}
function mh_login_url() {
	return wc_get_page_permalink( 'myaccount' );
}
function mh_register_url() {
	return add_query_arg( 'aksi', 'daftar', mh_login_url() );
}
/** Nama panggilan untuk sapaan. */
function mh_user_name( $u = null ) {
	$u = $u ?: wp_get_current_user();
	return $u->first_name ?: $u->display_name;
}

add_filter( 'the_title', function ( $t, $id = 0 ) {
	if ( is_admin() || is_user_logged_in() || ! did_action( 'wp' ) || (int) $id !== wc_get_page_id( 'myaccount' ) || ! is_account_page() || is_wc_endpoint_url( 'lost-password' ) || ! in_the_loop() ) {
		return $t;
	}
	return mh_is_register() ? __( 'Create an account', 'mediheal' ) : __( 'Log in to your account', 'mediheal' );
}, 20, 2 );

/* ---------- Pendaftaran: nama, nomor HP, dan kata sandi pilihan sendiri ---------- */
add_filter( 'woocommerce_process_registration_errors', function ( $e, $user, $pass ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- sudah diperiksa WooCommerce.
	if ( '' === trim( sanitize_text_field( wp_unslash( $_POST['mh_name'] ?? '' ) ) ) ) {
		$e->add( 'mh_name', __( 'Please enter your full name.', 'mediheal' ) );
	}
	$tel = preg_replace( '/[\s().-]/', '', sanitize_text_field( wp_unslash( $_POST['mh_tel'] ?? '' ) ) );
	if ( '' !== $tel && ! preg_match( '/^\+?\d{8,15}$/', $tel ) ) {
		$e->add( 'mh_tel', __( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ) );
	}
	if ( isset( $_POST['password'] ) && strlen( (string) wp_unslash( $_POST['password'] ) ) < 8 ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$e->add( 'mh_pass', __( 'The password must have at least 8 characters.', 'mediheal' ) );
	}
	// phpcs:enable
	return $e;
}, 10, 3 );

add_action( 'woocommerce_created_customer', function ( $id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( ! isset( $_POST['register'], $_POST['mh_name'] ) ) {
		return; // Akun yang dibuat saat checkout sudah membawa nama dan alamatnya sendiri.
	}
	$name  = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( wp_unslash( $_POST['mh_name'] ) ) ) );
	$parts = explode( ' ', $name, 2 );
	$c     = new WC_Customer( $id );
	$c->set_first_name( $parts[0] );
	$c->set_last_name( $parts[1] ?? '' );
	$c->set_display_name( $name );
	$c->set_billing_first_name( $parts[0] );
	$c->set_billing_last_name( $parts[1] ?? '' );
	$c->set_billing_email( $c->get_email() );
	$c->set_billing_phone( preg_replace( '/[\s().-]/', '', sanitize_text_field( wp_unslash( $_POST['mh_tel'] ?? '' ) ) ) );
	$c->save();
	// phpcs:enable
} );
add_filter( 'woocommerce_min_password_strength', fn() => 2 );

/* Banyak orang Indonesia hanya punya satu nama, jadi nama belakang tidak wajib. */
add_filter( 'woocommerce_default_address_fields', function ( $f ) {
	$f['last_name']['required'] = false;
	return $f;
} );
add_filter( 'woocommerce_save_account_details_required_fields', function ( $f ) {
	unset( $f['account_last_name'] );
	return $f;
} );

/* ---------- Menu akun ---------- */
add_filter( 'woocommerce_account_menu_items', function ( $m ) {
	unset( $m['downloads'] ); // Toko ini tidak menjual berkas unduhan.
	$n = array(
		'dashboard'       => __( 'Overview', 'mediheal' ),
		'orders'          => __( 'My orders', 'mediheal' ),
		'edit-address'    => __( 'Address', 'mediheal' ),
		'edit-account'    => __( 'Profile and password', 'mediheal' ),
		'customer-logout' => __( 'Log out', 'mediheal' ),
	);
	foreach ( $m as $k => $v ) {
		$m[ $k ] = $n[ $k ] ?? $v;
	}
	return $m;
}, 20 );

/** Tautan akun untuk header. */
function mh_account_links() {
	if ( ! is_user_logged_in() ) {
		return array( array( mh_login_url(), __( 'Log in', 'mediheal' ) ), array( mh_register_url(), __( 'Sign up', 'mediheal' ) ), array( mh_track_url(), __( 'Track order', 'mediheal' ) ) );
	}
	return array(
		array( mh_login_url(), __( 'My account', 'mediheal' ) ),
		array( wc_get_account_endpoint_url( 'orders' ), __( 'My orders', 'mediheal' ) ),
		array( mh_track_url(), __( 'Track order', 'mediheal' ) ),
		array( wc_logout_url(), __( 'Log out', 'mediheal' ) ),
	);
}

/* Setelah mendaftar, langsung ke ringkasan akun (atau ke halaman asal bila bukan halaman daftar). */
add_filter( 'woocommerce_registration_redirect', fn( $u ) => false !== strpos( (string) $u, 'aksi=daftar' ) ? mh_login_url() : $u );

/* ---------- Akun di checkout ---------- */
add_filter( 'woocommerce_checkout_fields', function ( $f ) {
	if ( isset( $f['account']['account_password'] ) ) {
		$f['account']['account_password']['label']       = __( 'Password', 'mediheal' );
		$f['account']['account_password']['placeholder'] = __( 'At least 8 characters', 'mediheal' );
	}
	return $f;
} );
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	$new = ! is_user_logged_in() && ( WC()->checkout()->is_registration_required() || ! empty( $data['createaccount'] ) );
	if ( $new && ! empty( $data['account_password'] ) && strlen( $data['account_password'] ) < 8 ) {
		$errors->add( 'account_password_validation', __( 'The password must have at least 8 characters.', 'mediheal' ), array( 'id' => 'account_password' ) );
	}
}, 10, 2 );
