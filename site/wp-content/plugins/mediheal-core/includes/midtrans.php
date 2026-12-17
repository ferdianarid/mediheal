<?php
defined( 'ABSPATH' ) || exit;

/** Kunci Midtrans untuk lingkungan yang sedang dipilih (Sandbox atau Production) sudah lengkap? */
function mh_midtrans_ready() {
	$s = (array) get_option( 'woocommerce_midtrans_settings', array() );
	$e = 'production' === ( $s['select_midtrans_environment'] ?? 'sandbox' ) ? 'production' : 'sandbox';
	return class_exists( 'WC_Gateway_Midtrans' ) && ! empty( $s[ "server_key_v2_$e" ] ) && ! empty( $s[ "client_key_v2_$e" ] );
}

/* Tanpa kunci, Midtrans mengosongkan keranjang lalu gagal. Jadi sembunyikan dulu dari checkout. */
add_filter( 'woocommerce_available_payment_gateways', function ( $list ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $list;
	}
	return mh_midtrans_ready() ? $list : array_filter( $list, fn( $id ) => 0 !== strpos( $id, 'midtrans' ), ARRAY_FILTER_USE_KEY );
} );

add_filter( 'woocommerce_gateway_description', function ( $text, $id ) {
	$s = (array) get_option( 'woocommerce_midtrans_settings', array() );
	return 'midtrans' === $id && 'production' !== ( $s['select_midtrans_environment'] ?? 'sandbox' ) ? $text . ' <strong>' . esc_html__( 'Test mode: no real money is charged.', 'mediheal' ) . '</strong>' : $text;
}, 10, 2 );

/* Midtrans membatasi nama barang 50 karakter. */
add_filter( 'midtrans_snap_params_main_before_charge', function ( $p ) {
	foreach ( $p['item_details'] ?? array() as $i => $item ) {
		$p['item_details'][ $i ]['name'] = mb_substr( $item['name'], 0, 50 );
	}
	return $p;
} );

/**
 * Menanyakan status pembayaran langsung ke Midtrans.
 * Dipakai karena pemberitahuan Midtrans tidak bisa masuk ke localhost, dan sebagai cadangan bila pemberitahuan terlambat.
 *
 * @return string Status dari Midtrans, atau kosong bila belum ada transaksi.
 */
function mh_midtrans_sync( $order ) {
	if ( ! $order || 0 !== strpos( $order->get_payment_method(), 'midtrans' ) || $order->is_paid() || ! $order->has_status( array( 'pending', 'on-hold', 'failed' ) ) || ! mh_midtrans_ready() ) {
		return '';
	}
	try {
		$r = WC_Midtrans_API::getMidtransStatus( $order->get_meta( '_mt_suffixed_midtrans_order_id' ) ?: $order->get_id(), $order->get_payment_method(), '' );
	} catch ( Exception $e ) {
		return ''; // 404: pembeli belum memilih cara bayar.
	}
	$st = $r->transaction_status ?? '';
	if ( 'settlement' === $st || ( 'capture' === $st && 'accept' === ( $r->fraud_status ?? '' ) ) ) {
		// Plugin Midtrans membulatkan tiap harga ke atas, jadi yang ditolak hanya jumlah yang kurang.
		if ( 'IDR' !== ( $r->currency ?? 'IDR' ) || (float) ( $r->gross_amount ?? 0 ) < (float) $order->get_total() ) {
			$order->update_status( 'on-hold', __( 'Midtrans amount does not match the order total. Please check manually.', 'mediheal' ) );
			return $st;
		}
		$order->update_meta_data( '_mt_payment_type', $r->payment_type ?? '' );
		$order->payment_complete( $r->transaction_id ?? '' );
		$order->add_order_note( __( 'Payment confirmed by checking the status at Midtrans.', 'mediheal' ) );
	} elseif ( in_array( $st, array( 'pending', 'capture' ), true ) && ! $order->has_status( 'on-hold' ) ) {
		$order->update_status( 'on-hold', __( 'Waiting for payment at Midtrans.', 'mediheal' ) );
	} elseif ( 'cancel' === $st || ( 'expire' === $st && 'credit_card' !== ( $r->payment_type ?? '' ) ) ) {
		$order->update_status( 'cancelled', __( 'Payment cancelled or expired at Midtrans.', 'mediheal' ) );
	}
	return $st;
}

/* Cek saat pembeli kembali ke halaman pesanannya. */
add_action( 'template_redirect', function () {
	if ( is_wc_endpoint_url( 'order-received' ) ) {
		$o = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		if ( $o && hash_equals( $o->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			mh_midtrans_sync( $o );
		}
	} elseif ( is_wc_endpoint_url( 'view-order' ) ) {
		$o = wc_get_order( absint( get_query_var( 'view-order' ) ) );
		if ( $o && get_current_user_id() && $o->get_customer_id() === get_current_user_id() ) {
			mh_midtrans_sync( $o );
		}
	}
} );

/* Tombol cek manual di halaman pesanan admin. */
add_filter( 'woocommerce_order_actions', function ( $a, $order = null ) {
	if ( $order && 0 === strpos( $order->get_payment_method(), 'midtrans' ) ) {
		$a['mh_midtrans_sync'] = __( 'Check payment status at Midtrans', 'mediheal' );
	}
	return $a;
}, 10, 2 );
add_action( 'woocommerce_order_action_mh_midtrans_sync', function ( $order ) {
	if ( ! mh_midtrans_sync( $order ) ) {
		$order->add_order_note( __( 'No new payment information at Midtrans.', 'mediheal' ) );
	}
} );

/* Halaman bayar plugin Midtrans memakai teks Inggris tetap; ganti saat ditampilkan. */
function mh_midtrans_texts() {
	return array(
		'Loading Payment...'  => __( 'Loading payment…', 'mediheal' ),
		'Proceed To Payment!' => __( 'Proceed to payment', 'mediheal' ),
		'Proceed To Payment'  => __( 'Proceed to payment', 'mediheal' ),
		'Loading...'          => __( 'Loading…', 'mediheal' ),
		'Please complete your payment as instructed. If you have already completed your payment, please check your email or "My Order" menu to get update of your order status.' => __( 'Please complete your payment as instructed. Your order status updates after the payment is received.', 'mediheal' ),
		'Payment Instructions' => __( 'Payment instructions', 'mediheal' ),
		'Payment Instruction' => __( 'Payment instructions', 'mediheal' ),
		'Payment Info'        => __( 'Payment information', 'mediheal' ),
		'Payment Status'      => __( 'Payment status', 'mediheal' ),
		'Payment Completed'   => __( 'Paid', 'mediheal' ),
		'Payment Page'        => __( 'Payment page', 'mediheal' ),
	);
}
foreach ( array( 'woocommerce_receipt_midtrans', 'woocommerce_thankyou', 'woocommerce_view_order' ) as $mh_hook ) {
	add_action( $mh_hook, function () {
		ob_start();
	}, 0 );
	add_action( $mh_hook, function () {
		$t = mh_midtrans_texts();
		echo strtr( ob_get_clean(), array_map( 'esc_html', $t ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( doing_action( 'woocommerce_receipt_midtrans' ) ) {
			wp_print_inline_script_tag( '(b=>{const t=' . wp_json_encode( $t ) . ',f=()=>{const n=t[b.textContent.trim()];if(n&&n!==b.textContent)b.textContent=n;};if(b){f();new MutationObserver(f).observe(b,{childList:true});}})(document.getElementById("pay-button"));' );
		}
	}, 999 );
}

add_filter( 'woocommerce_endpoint_order-pay_title', fn() => __( 'Complete your payment', 'mediheal' ) );

/* Batas bayar di Midtrans disamakan dengan batas tahan stok toko, kecuali sudah diisi sendiri di pengaturannya. */
add_filter( 'option_woocommerce_midtrans_settings', function ( $s ) {
	$m = absint( get_option( 'woocommerce_hold_stock_minutes' ) );
	if ( is_array( $s ) && in_array( $s['custom_expiry'] ?? '', array( '', 'disabled' ), true ) && $m ) {
		$s['custom_expiry'] = "$m minutes";
	}
	return $s;
} );
