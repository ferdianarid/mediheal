<?php
defined( 'ABSPATH' ) || exit;

/* ---------- Status "Dikirim" ---------- */
add_filter( 'woocommerce_register_shop_order_post_statuses', function ( $s ) {
	$s['wc-shipped'] = array(
		'label'                     => __( 'Shipped', 'mediheal' ),
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: number of orders */
		'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>', 'mediheal' ),
	);
	return $s;
} );
add_filter( 'wc_order_statuses', function ( $s ) {
	$out = array();
	foreach ( $s as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'wc-processing' === $k ) {
			$out['wc-shipped'] = __( 'Shipped', 'mediheal' );
		}
	}
	return $out;
} );
add_filter( 'woocommerce_order_is_paid_statuses', fn( $s ) => array_merge( $s, array( 'shipped' ) ) );
add_action( 'woocommerce_order_status_shipped', 'wc_maybe_reduce_stock_levels' );

add_action( 'woocommerce_order_status_shipped', function ( $id, $order = null ) {
	$order = $order ?: wc_get_order( $id );
	$order->update_meta_data( '_mh_shipped_at', time() );
	$order->save_meta_data();
	$c = $order->get_meta( '_mh_courier' );
	$r = $order->get_meta( '_mh_resi' );
	/* translators: 1: courier, 2: tracking number */
	$note = $order->add_order_note( $r ? sprintf( __( 'Your order has been shipped with %1$s. Tracking number: %2$s.', 'mediheal' ), $c ?: __( 'our courier', 'mediheal' ), $r ) : __( 'Your order is on its way.', 'mediheal' ), 1 );
	add_comment_meta( $note, '_mh_auto', 1 ); // Isinya sudah tampil di garis waktu, jadi tidak diulang di halaman detail pesanan.
}, 20, 2 );

/* Aksi massal dan tombol cepat di daftar pesanan. */
foreach ( array( 'bulk_actions-woocommerce_page_wc-orders', 'bulk_actions-edit-shop_order' ) as $mh_hook ) {
	add_filter( $mh_hook, function ( $a ) {
		$a['mark_shipped'] = __( 'Change status to shipped', 'mediheal' );
		return $a;
	}, 20 );
}
add_filter( 'woocommerce_admin_order_actions', function ( $a, $order ) {
	$url = fn( $s ) => wp_nonce_url( admin_url( 'admin-ajax.php?action=woocommerce_mark_order_status&status=' . $s . '&order_id=' . $order->get_id() ), 'woocommerce-mark-order-status' );
	if ( $order->has_status( 'shipped' ) ) {
		$a['complete'] = array( 'url' => $url( 'completed' ), 'name' => __( 'Completed', 'mediheal' ), 'action' => 'complete' );
	}
	return $a;
}, 10, 2 );

/* ---------- Kurir dan nomor resi di halaman pesanan admin ---------- */
function mh_couriers() {
	return apply_filters( 'mh_couriers', array( 'JNE', 'J&T Express', 'SiCepat', 'AnterAja', 'Ninja Xpress', 'ID Express', 'Pos Indonesia', 'TIKI', 'GoSend', 'GrabExpress', __( 'Pharmacy courier', 'mediheal' ) ) );
}
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$cur = $order->get_meta( '_mh_courier' );
	$all = mh_couriers();
	if ( $cur && ! in_array( $cur, $all, true ) ) {
		$all[] = $cur;
	}
	echo '<div style="clear:both;padding-top:12px"><h3>' . esc_html__( 'Shipment', 'mediheal' ) . '</h3><p class="form-field form-field-wide"><label for="mh_courier">' . esc_html__( 'Courier', 'mediheal' ) . '</label><select id="mh_courier" name="mh_courier" style="width:100%"><option value="">' . esc_html__( 'Choose a courier', 'mediheal' ) . '</option>';
	foreach ( $all as $c ) {
		echo '<option' . selected( $cur, $c, false ) . ' value="' . esc_attr( $c ) . '">' . esc_html( $c ) . '</option>';
	}
	echo '</select></p><p class="form-field form-field-wide"><label for="mh_resi">' . esc_html__( 'Tracking number', 'mediheal' ) . '</label><input type="text" id="mh_resi" name="mh_resi" value="' . esc_attr( $order->get_meta( '_mh_resi' ) ) . '"></p><p class="description">' . esc_html__( 'Fill these in, change the status to Shipped, then save. The customer sees them on the tracking page.', 'mediheal' ) . '</p></div>';
} );
// Prioritas 30: tersimpan sebelum WooCommerce mengubah status (40), supaya catatan ke pembeli memuat resinya. Nonce sudah diperiksa WooCommerce.
add_action( 'woocommerce_process_shop_order_meta', function ( $id ) {
	$order = wc_get_order( $id );
	if ( ! $order || ! isset( $_POST['mh_resi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$order->update_meta_data( '_mh_courier', sanitize_text_field( wp_unslash( $_POST['mh_courier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$order->update_meta_data( '_mh_resi', sanitize_text_field( wp_unslash( $_POST['mh_resi'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$order->save_meta_data();
}, 30 );

/** Halaman lacak milik kurir. Nomor resi ditempel sendiri oleh pembeli, jadi tidak ikut terkirim lewat tautan. */
function mh_courier_url( $courier ) {
	return apply_filters( 'mh_courier_urls', array(
		'JNE'           => 'https://jne.co.id/tracking-package',
		'J&T Express'   => 'https://jet.co.id/track',
		'SiCepat'       => 'https://www.sicepat.com/',
		'AnterAja'      => 'https://anteraja.id/id/tracking',
		'Ninja Xpress'  => 'https://www.ninjaxpress.co/id-id/tracking',
		'ID Express'    => 'https://idexpress.com/lacak-paket/',
		'Pos Indonesia' => 'https://www.posindonesia.co.id/id/tracking',
		'TIKI'          => 'https://www.tiki.id/',
	) )[ $courier ] ?? '';
}

/* ---------- Garis waktu untuk pembeli ---------- */
function mh_track_url( $order = null ) {
	$p = get_page_by_path( 'lacak-pesanan' );
	$u = $p ? get_permalink( $p ) : wc_get_page_permalink( 'myaccount' );
	return $p && $order ? add_query_arg( 'orderid', $order->get_order_number(), $u ) : $u;
}

/** Satu kalimat yang menjelaskan keadaan pesanan kepada pembeli. */
function mh_order_message( $order ) {
	$m = array(
		'pending'    => __( 'Complete your payment so we can process this order.', 'mediheal' ),
		'on-hold'    => __( 'We are waiting for your payment to be confirmed.', 'mediheal' ),
		'processing' => __( 'The pharmacy is preparing your order.', 'mediheal' ),
		'shipped'    => __( 'Your order is on its way.', 'mediheal' ),
		'completed'  => __( 'Your order is complete. Thank you for shopping with us.', 'mediheal' ),
		'cancelled'  => __( 'This order was cancelled.', 'mediheal' ),
		'refunded'   => __( 'This order was refunded.', 'mediheal' ),
		'failed'     => __( 'The payment failed, so this order has not been processed.', 'mediheal' ),
	);
	return $m[ $order->get_status() ] ?? '';
}

function mh_track_timeline( $order ) {
	$st   = $order->get_status();
	$cod  = 'cod' === $order->get_payment_method();
	$time = function ( $d ) {
		$ts = $d instanceof WC_DateTime ? $d->getTimestamp() : (int) $d;
		return $ts ? wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $ts ) : '';
	};
	if ( $order->has_status( array( 'cancelled', 'refunded', 'failed' ) ) ) {
		echo '<p class="mh-track__stop">' . esc_html( mh_order_message( $order ) ) . '</p>';
		return;
	}
	$steps = array(
		array( __( 'Order placed', 'mediheal' ), $time( $order->get_date_created() ), '' ),
		$cod
			? array( __( 'Order confirmed', 'mediheal' ), '', __( 'Waiting for the pharmacy to confirm.', 'mediheal' ) )
			: array( $order->is_paid() ? __( 'Payment received', 'mediheal' ) : __( 'Waiting for payment', 'mediheal' ), $time( $order->get_date_paid() ), __( 'Waiting for your payment.', 'mediheal' ) ),
		array( __( 'Being prepared', 'mediheal' ), '', __( 'The pharmacy is preparing your order.', 'mediheal' ) ),
		array( __( 'Shipped', 'mediheal' ), $time( $order->get_meta( '_mh_shipped_at' ) ), __( 'Your order is on its way.', 'mediheal' ) ),
		array( __( 'Completed', 'mediheal' ), $time( $order->get_date_completed() ), '' ),
	);
	$now = array( 'processing' => 2, 'shipped' => 3, 'completed' => 5 )[ $st ] ?? 1;
	echo '<ol class="mh-track__steps">';
	foreach ( $steps as $i => $s ) {
		$c = $i < $now ? 'is-done' : ( $i === $now ? 'is-now' : '' );
		echo '<li class="' . esc_attr( $c ) . '"' . ( 'is-now' === $c ? ' aria-current="step"' : '' ) . '><i>' . ( 'is-done' === $c ? mh_icon( 'check' ) : '' ) . '</i><div><b>' . esc_html( $s[0] ) . '</b>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $c && $s[1] ) {
			echo '<time>' . esc_html( $s[1] ) . '</time>';
		}
		if ( 'is-now' === $c && $s[2] ) {
			echo '<span>' . esc_html( $s[2] ) . '</span>';
		}
		echo '</div></li>';
	}
	echo '</ol>';
	$resi = $order->get_meta( '_mh_resi' );
	$cour = $order->get_meta( '_mh_courier' );
	if ( in_array( $st, array( 'shipped', 'completed' ), true ) && ( $resi || $cour ) ) {
		echo '<dl class="mh-track__ship">';
		if ( $cour ) {
			echo '<div><dt>' . esc_html__( 'Courier', 'mediheal' ) . '</dt><dd>' . esc_html( $cour ) . '</dd></div>';
		}
		if ( $resi ) {
			echo '<div><dt>' . esc_html__( 'Tracking number', 'mediheal' ) . '</dt><dd>' . esc_html( $resi ) . ' <button type="button" data-mh-copy="' . esc_attr( $resi ) . '">' . esc_html__( 'Copy', 'mediheal' ) . '</button></dd></div>';
			if ( mh_courier_url( $cour ) ) {
				/* translators: %s: courier */
				echo '<a href="' . esc_url( mh_courier_url( $cour ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( sprintf( __( 'Track on the %s website', 'mediheal' ), $cour ) ) . mh_icon( 'arrow-up' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</dl>';
	}
}

/* Pembeli yang punya akun melihat garis waktu yang sama di Akun saya > Pesanan. */
function mh_track_view_order( $id ) {
	$order = wc_get_order( $id );
	if ( $order ) {
		echo '<section class="mh-track">';
		mh_track_timeline( $order );
		echo '</section>';
	}
}
add_action( 'woocommerce_view_order', 'mh_track_view_order', 1 );

/** Judul, penjelasan, dan nada halaman "pesanan diterima", menurut status dan cara bayar. */
function mh_thanks_head( $order ) {
	$name = trim( $order->get_billing_first_name() );
	/* translators: %s: name */
	$ty = $name ? sprintf( __( 'Thank you, %s', 'mediheal' ), $name ) : __( 'Thank you', 'mediheal' );
	$sum = html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' );
	switch ( $order->get_status() ) {
		case 'pending':
			$m   = 'yes' === get_option( 'woocommerce_manage_stock' ) ? absint( get_option( 'woocommerce_hold_stock_minutes' ) ) : 0;
			$end = $order->get_date_created()->getTimestamp() + $m * MINUTE_IN_SECONDS;
			return array( 'wait', __( 'One more step: payment', 'mediheal' ), $m && $end > time()
				/* translators: 1: amount, 2: time */
				? sprintf( __( 'Pay %1$s before %2$s. After that the order is cancelled automatically.', 'mediheal' ), $sum, wp_date( get_option( 'time_format' ), $end ) )
				/* translators: %s: amount */
				: sprintf( __( 'Pay %s so we can process your order.', 'mediheal' ), $sum ) );
		case 'on-hold':
			return array( 'wait', $ty, __( 'Your order is saved. We will prepare it once your payment is confirmed.', 'mediheal' ) );
		case 'failed':
			return array( 'bad', __( 'The payment did not go through', 'mediheal' ), __( 'Your order is still saved. Try paying again or choose another method.', 'mediheal' ) );
		case 'cancelled':
		case 'refunded':
			return array( 'bad', rtrim( mh_order_message( $order ), '.' ), __( 'You can order again at any time.', 'mediheal' ) );
		case 'processing':
			return array( 'ok', $ty, 'cod' === $order->get_payment_method()
				/* translators: %s: amount */
				? sprintf( __( 'We have received your order. Prepare %s to pay the courier when it arrives.', 'mediheal' ), $sum )
				: __( 'Your payment is received and the pharmacy is preparing your order.', 'mediheal' ) );
	}
	return array( 'ok', $ty, mh_order_message( $order ) );
}

/* Judul halaman mengikuti status, hanya untuk orang yang memang boleh melihat pesanannya. */
add_filter( 'woocommerce_endpoint_order-received_title', function ( $title ) {
	$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
	$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) ) {
		return __( 'Order not found', 'mediheal' );
	}
	if ( ! $order->get_customer_id() || $order->get_customer_id() !== get_current_user_id() ) {
		return $title;
	}
	return mh_thanks_head( $order )[1];
} );

/* Status pembayaran Midtrans dicek juga saat pesanan dilacak. */
add_action( 'woocommerce_track_order', function ( $id ) {
	mh_midtrans_sync( wc_get_order( $id ) );
} );

/* Nomor pesanan berurutan, jadi batasi percobaan menebak: 15 kali per 15 menit per alamat IP. */
add_action( 'template_redirect', function () {
	// WooCommerce membaca $_REQUEST, jadi permintaan GET ikut dihitung.
	if ( ! isset( $_REQUEST['orderid'] ) || ! ( isset( $_REQUEST['woocommerce-order-tracking-nonce'] ) || isset( $_REQUEST['_wpnonce'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$k = 'mh_track_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$s = get_transient( $k );
	$s = is_array( $s ) && $s['until'] > time() ? $s : array( 'n' => 0, 'until' => time() + 15 * MINUTE_IN_SECONDS );
	$s['n']++;
	set_transient( $k, $s, max( 1, $s['until'] - time() ) );
	if ( $s['n'] > 15 ) {
		unset( $_REQUEST['orderid'], $_POST['orderid'], $_GET['orderid'] );
		$GLOBALS['mh_track_limited'] = true;
	}
} );

/* ---------- Halaman Lacak Pesanan ---------- */
/* "#256", "No. 256", dan " 256 " dibaca sama. */
add_filter( 'woocommerce_shortcode_order_tracking_order_id', fn( $id ) => absint( preg_replace( '/\D+/', '', (string) $id ) ) );

function mh_track_sent() {
	return isset( $_REQUEST['orderid'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['woocommerce-order-tracking-nonce'] ?? '' ), 'woocommerce-order_tracking' );
}

/* Pesanan milik sendiri langsung dibuka di halaman detailnya, yang lebih lengkap. Dijalankan setelah pembatas percobaan. */
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! is_page( 'lacak-pesanan' ) || ! mh_track_sent() ) {
		return;
	}
	$order = wc_get_order( absint( preg_replace( '/\D+/', '', sanitize_text_field( wp_unslash( $_REQUEST['orderid'] ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $order instanceof WC_Order && $order->get_customer_id() === get_current_user_id() ) {
		wp_safe_redirect( $order->get_view_order_url() );
		exit;
	}
}, 20 );

/* WooCommerce mencetak pesannya di atas formulir. Di sini pesan itu ditulis di dalam formulir atau di atas isian masuk. */
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( 'woocommerce_order_tracking' !== $tag ) {
		return $html;
	}
	$at = strpos( $html, '<div class="mh-up' );
	if ( false !== $at ) {
		return '<div class="woocommerce">' . substr( $html, $at );
	}
	$at = strpos( $html, '<form' );
	if ( false === $at || false === strpos( $html, 'woocommerce-form-login' ) ) {
		return $html;
	}
	ob_start();
	mh_track_side();
	return '<div class="woocommerce"><div class="mh-up mh-trk"><div class="mh-trk__login"><h2>' . esc_html__( 'Log in to see this order', 'mediheal' ) . '</h2><p>' . esc_html__( 'This order was made with an account, so its details are only shown to the owner.', 'mediheal' ) . '</p>'
		. substr( $html, $at, strrpos( $html, '</form>' ) + 7 - $at )
		. '<a class="mh-trk__again" href="' . esc_url( mh_track_url() ) . '">' . esc_html__( 'Track another order', 'mediheal' ) . '</a></div>' . ob_get_clean() . '</div></div>';
}, 10, 2 );

/** Kolom samping: arti status dan jawaban singkat. */
function mh_track_side() {
	$st = array(
		array( wc_get_order_status_name( 'pending' ), __( 'The order is saved and waiting to be paid.', 'mediheal' ) ),
		array( wc_get_order_status_name( 'processing' ), __( 'The pharmacy is checking and packing your order.', 'mediheal' ) ),
		array( wc_get_order_status_name( 'shipped' ), __( 'The courier has it. The tracking number appears on this page.', 'mediheal' ) ),
		array( wc_get_order_status_name( 'completed' ), __( 'The order has arrived.', 'mediheal' ) ),
	);
	echo '<aside class="mh-up__side"><h2>' . esc_html__( 'What each status means', 'mediheal' ) . '</h2><ol class="mh-up__steps">';
	foreach ( $st as $i => $x ) {
		echo '<li><i aria-hidden="true">' . (int) ( $i + 1 ) . '</i><div><b>' . esc_html( $x[0] ) . '</b><span>' . esc_html( $x[1] ) . '</span></div></li>';
	}
	echo '</ol><p class="mh-up__safe">' . mh_icon( 'help' ) . '<span>' . esc_html__( 'Has the status not changed for a long time?', 'mediheal' ) . ' <a href="' . esc_url( mh_page_url( 'kontak' ) ) . '">' . esc_html__( 'Ask us', 'mediheal' ) . '</a></span></p></aside>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
