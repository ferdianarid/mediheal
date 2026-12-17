<?php
defined( 'ABSPATH' ) || exit;

/* Begitu gratis ongkir berlaku, tarif berbayar disembunyikan supaya pembeli tidak tetap membayar. Ambil sendiri tetap tampil. */
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$free = array_filter( $rates, fn( $r ) => 'free_shipping' === $r->get_method_id() );
	return $free ? array_filter( $rates, fn( $r ) => in_array( $r->get_method_id(), array( 'free_shipping', 'local_pickup', 'pickup_location' ), true ) ) : $rates;
}, 100 );
