<?php
/**
 * Halaman Pengembalian: teksnya tetap dari editor, ditambah ringkasan di atas,
 * pesanan pembeli yang bisa dilaporkan, langkah bernomor, dan kotak peringatan.
 */
defined( 'ABSPATH' ) || exit;

function mh_is_returns_page() {
	if ( ! is_page() ) {
		return false;
	}
	$id = (int) get_option( 'woocommerce_refund_returns_page_id' );
	return ( $id && get_the_ID() === $id ) || is_page( 'pengembalian' );
}

/** Alamat formulir kontak dengan topik pengembalian, dan pesanannya bila ada. */
function mh_returns_report_url( $order_id = 0 ) {
	$args = array( 'topik' => 'return' );
	if ( $order_id ) {
		$args['pesanan'] = (int) $order_id;
	}
	return add_query_arg( $args, home_url( '/kontak/' ) ) . '#kirim-pesan';
}

/** Pesanan selesai milik pembeli yang masih dalam batas waktu lapor. */
function mh_returns_orders() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	$days = absint( get_theme_mod( 'mh_report_days' ) ) ?: 30;
	$out  = array();
	foreach ( wc_get_orders( array( 'customer_id' => get_current_user_id(), 'status' => array( 'completed' ), 'limit' => 10, 'orderby' => 'date', 'order' => 'DESC' ) ) as $o ) {
		$done = $o->get_date_completed() ?: $o->get_date_modified();
		if ( $done && $done->getTimestamp() >= time() - $days * DAY_IN_SECONDS ) {
			$out[] = array( $o, $done );
		}
		if ( count( $out ) >= 3 ) {
			break;
		}
	}
	return $out;
}

/** Ringkasan di bawah paragraf pembuka. */
function mh_returns_panel() {
	$report = absint( get_theme_mod( 'mh_report_days' ) );
	$refund = absint( get_theme_mod( 'mh_refund_days' ) );
	$facts  = array(
		/* translators: %d: days */
		array( 'clock', $report ? sprintf( _n( 'Report within %d day', 'Report within %d days', $report, 'mediheal' ), $report ) : __( 'Report as soon as possible', 'mediheal' ), __( 'after the parcel arrives, with photos of the item', 'mediheal' ) ),
		array( 'truck', __( 'Free return shipping', 'mediheal' ), __( 'when the mistake is ours or the courier’s', 'mediheal' ) ),
		/* translators: %d: working days */
		array( 'card', $refund ? sprintf( _n( 'Refund within %d working day', 'Refund within %d working days', $refund, 'mediheal' ), $refund ) : __( 'Full refund or replacement', 'mediheal' ), __( 'after your report is approved', 'mediheal' ) ),
	);
	$out = '<div class="mh-ret"><ul class="mh-ret__facts">';
	foreach ( $facts as $f ) {
		$out .= '<li><span class="mh-ret__ico">' . mh_icon( $f[0] ) . '</span><div><strong>' . esc_html( $f[1] ) . '</strong><span>' . esc_html( $f[2] ) . '</span></div></li>';
	}
	$out .= '</ul>';

	$orders = mh_returns_orders();
	if ( $orders ) {
		$out .= '<div class="mh-ret__orders"><h2>' . esc_html__( 'Problem with a recent order?', 'mediheal' ) . '</h2><ul class="mh-ret__list">';
		foreach ( $orders as list( $o, $done ) ) {
			$n     = $o->get_item_count();
			$first = current( $o->get_items() );
			$name  = $first ? $first->get_name() : '';
			$out  .= '<li><div><strong>' . esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'mediheal' ), $o->get_order_number() ) ) . '</strong>'
				. '<span>' . esc_html( $name . ( $n > 1 ? ' ' . sprintf( /* translators: %d: other items */ _n( '+ %d other item', '+ %d other items', $n - 1, 'mediheal' ), $n - 1 ) : '' ) ) . '</span>'
				/* translators: %s: date */
				. '<small>' . esc_html( sprintf( __( 'Completed %s', 'mediheal' ), wc_format_datetime( $done ) ) ) . ' · ' . esc_html( wp_strip_all_tags( wc_price( $o->get_total() ) ) ) . '</small></div>'
				. '<a class="mh-btn mh-btn--sm mh-ret__pick" href="' . esc_url( mh_returns_report_url( $o->get_id() ) ) . '">' . esc_html__( 'Report', 'mediheal' ) . '</a></li>';
		}
		$out .= '</ul></div>';
	}

	$out .= '<div class="mh-ret__go"><a class="mh-btn mh-btn--green mh-btn--sm" href="' . esc_url( mh_returns_report_url() ) . '">' . mh_icon( 'return' ) . esc_html__( 'Report a problem', 'mediheal' ) . '</a>'
		. '<a class="mh-ret__how" href="#cara-melapor">' . esc_html__( 'See how it works', 'mediheal' ) . '</a></div>';
	return $out . '</div>';
}

/** Rapikan isi: ringkasan, daftar centang, langkah bernomor, dan kotak peringatan. */
function mh_returns_enhance( $html ) {
	$html = preg_replace( '#</p>#', '</p>' . mh_returns_panel(), $html, 1 );
	$html = preg_replace( '#<ul(?: class="wp-block-list")?>#', '<ul class="wp-block-list mh-ret-ok">', $html, 1 );
	$html = preg_replace( '#<ol(?: class="wp-block-list")?>#', '<ol class="wp-block-list mh-ret-steps">', $html, 1 );
	return preg_replace_callback( '#<p(?: class="wp-block-paragraph")?>(.*?)</p>#s', function ( $m ) {
		$t = wp_strip_all_tags( $m[1] );
		if ( preg_match( '/\bOTP\b|\bPIN\b/', $t ) ) {
			return '<p class="mh-ret-note mh-ret-note--safe">' . mh_icon( 'lock' ) . '<span>' . $m[1] . '</span></p>';
		}
		if ( preg_match( '/\b119\b/', $t ) ) {
			$body = false === strpos( $m[1], 'tel:119' ) ? preg_replace( '/\b119\b/', '<a href="tel:119">119</a>', $m[1], 1 ) : $m[1];
			return '<p class="mh-ret-note mh-ret-note--urgent">' . mh_icon( 'phone' ) . '<span>' . $body . '</span></p>';
		}
		if ( preg_match( '/ongkos kirim|ongkir|return shipping/i', $t ) ) {
			return '<p class="mh-ret-note">' . mh_icon( 'truck' ) . '<span>' . $m[1] . '</span></p>';
		}
		return $m[0];
	}, $html );
}
