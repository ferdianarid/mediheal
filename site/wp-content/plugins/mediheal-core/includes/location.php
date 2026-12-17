<?php
defined( 'ABSPATH' ) || exit;

/** Daftar kota, diatur di Customizer: satu kota per baris, baris pertama jadi bawaan. */
function mh_cities() {
	$raw = get_theme_mod( 'mh_cities', "Jakarta\nBogor\nDepok\nTangerang\nBekasi\nBandung\nSurabaya" );
	return array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
}

function mh_current_city() {
	$all = mh_cities();
	$c   = sanitize_text_field( wp_unslash( $_COOKIE['mh_city'] ?? '' ) );
	return in_array( $c, $all, true ) ? $c : ( $all[0] ?? '' );
}

function mh_ajax_city() {
	check_ajax_referer( 'mediheal', 'nonce' );
	$c = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
	if ( ! in_array( $c, mh_cities(), true ) ) {
		wp_send_json_error( null, 400 );
	}
	// Provinsi ikut disesuaikan supaya tidak tertinggal di DKI Jakarta.
	$prov = array( 'jakarta' => 'JK', 'bogor' => 'JB', 'depok' => 'JB', 'bekasi' => 'JB', 'bandung' => 'JB', 'tangerang' => 'BT', 'tangerang selatan' => 'BT', 'surabaya' => 'JI', 'semarang' => 'JT', 'yogyakarta' => 'YO', 'denpasar' => 'BA', 'medan' => 'SU', 'makassar' => 'SN' )[ strtolower( $c ) ] ?? '';
	setcookie( 'mh_city', $c, array( 'expires' => time() + YEAR_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	// Kota terpilih langsung mengisi alamat di checkout.
	if ( WC()->customer ) {
		WC()->customer->set_billing_city( $c );
		WC()->customer->set_shipping_city( $c );
		if ( $prov ) {
			WC()->customer->set_billing_state( $prov );
			WC()->customer->set_shipping_state( $prov );
		}
		WC()->customer->save();
	}
	wp_send_json_success( array( 'city' => $c, 'state' => $prov ) );
}
add_action( 'wp_ajax_mh_city', 'mh_ajax_city' );
add_action( 'wp_ajax_nopriv_mh_city', 'mh_ajax_city' );
