<?php
/**
 * Halaman Promo (diskon hari ini dan cashback) serta cashback.
 *
 * Cashback: persen per produk diisi di admin. Nilainya dihitung dari harga yang dibayar,
 * dicatat saat checkout, lalu diberikan sebagai voucher sekali pakai setelah pesanan selesai.
 * Hitung mundur diambil dari jadwal harga promo WooCommerce, jadi selalu sesuai kenyataan.
 */
defined( 'ABSPATH' ) || exit;

const MH_CASHBACK_DAYS = 30; // Masa berlaku voucher cashback.

function mh_deals_url() {
	$p = get_page_by_path( 'promo' );
	return $p ? get_permalink( $p ) : wc_get_page_permalink( 'shop' );
}

/* ---------- Isian cashback di halaman produk admin ---------- */
add_action( 'woocommerce_product_options_pricing', function () {
	woocommerce_wp_text_input( array(
		'id'                => '_mh_cashback',
		'label'             => __( 'Cashback (%)', 'mediheal' ),
		'type'              => 'number',
		'custom_attributes' => array( 'min' => 0, 'max' => 50, 'step' => 1 ),
		'desc_tip'          => true,
		'description'       => __( 'Given as a voucher once the order is completed. Leave empty for no cashback.', 'mediheal' ),
	) );
	woocommerce_wp_text_input( array(
		'id'          => '_mh_cashback_to',
		'label'       => __( 'Cashback until', 'mediheal' ),
		'type'        => 'date',
		'desc_tip'    => true,
		'description' => __( 'The last day of the cashback. Leave empty for no end date.', 'mediheal' ),
	) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	// Nonce sudah diperiksa WooCommerce sebelum hook ini.
	if ( isset( $_POST['_mh_cashback'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$n = min( 50, max( 0, absint( $_POST['_mh_cashback'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( '_mh_cashback', $n ?: '' );
	}
	if ( isset( $_POST['_mh_cashback_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$d = sanitize_text_field( wp_unslash( $_POST['_mh_cashback_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( '_mh_cashback_to', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '' );
	}
} );

/** Persen cashback yang berlaku sekarang. Variasi mengikuti induknya. */
function mh_cashback_pct( $product ) {
	if ( ! $product ) {
		return 0;
	}
	$p   = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	$pct = $p ? (int) $p->get_meta( '_mh_cashback' ) : 0;
	return $pct > 0 && time() <= mh_cashback_end( $p ) ? min( 50, $pct ) : 0;
}
/** Detik terakhir cashback berlaku, PHP_INT_MAX bila tanpa batas. */
function mh_cashback_end( $product ) {
	$d = $product->get_meta( '_mh_cashback_to' );
	return $d ? ( new DateTime( $d . ' 23:59:59', wp_timezone() ) )->getTimestamp() : PHP_INT_MAX;
}
/** Dibulatkan ke bawah per Rp100 supaya angkanya rapi dan tidak lebih dari janji. */
function mh_cashback_round( $n ) {
	return max( 0, floor( $n / 100 ) * 100 );
}

function mh_cashback_tag( $product ) {
	$pct = mh_cashback_pct( $product );
	/* translators: %d: percentage */
	return $pct ? '<span class="mh-cb-tag">' . mh_icon( 'wallet' ) . esc_html( sprintf( __( 'Cashback %d%%', 'mediheal' ), $pct ) ) . '</span>' : '';
}

/** Cashback untuk isi keranjang, dari harga setelah diskon kupon. */
function mh_cart_cashback() {
	$sum = 0;
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		$sum += (float) $item['line_total'] * mh_cashback_pct( $item['data'] ) / 100;
	}
	return mh_cashback_round( $sum );
}

/* ---------- Keranjang dan checkout ---------- */
function mh_cashback_row() {
	$n = mh_cart_cashback();
	if ( $n <= 0 ) {
		return;
	}
	echo '<tr class="mh-cb-row"><th>' . esc_html__( 'Cashback', 'mediheal' ) . '</th><td data-title="' . esc_attr__( 'Cashback', 'mediheal' ) . '"><strong>' . esc_html( mh_plain_price( $n ) ) . '</strong><small>' . esc_html__( 'As a voucher once your order is completed', 'mediheal' ) . '</small></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'woocommerce_cart_totals_after_order_total', 'mh_cashback_row' );
add_action( 'woocommerce_review_order_after_order_total', 'mh_cashback_row' );

// Persen dicatat di tiap baris pesanan, nilai totalnya di pesanan.
add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $values ) {
	$pct = mh_cashback_pct( $values['data'] ?? null );
	if ( $pct ) {
		$item->add_meta_data( '_mh_cashback', $pct, true );
	}
}, 10, 3 );
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$n = mh_cart_cashback();
	if ( $n > 0 ) {
		$order->update_meta_data( '_mh_cashback_total', $n );
	}
} );

/* ---------- Voucher setelah pesanan selesai ---------- */
add_action( 'woocommerce_order_status_completed', 'mh_cashback_give' );
function mh_cashback_give( $order_id ) {
	$order = wc_get_order( $order_id );
	$n     = $order ? (float) $order->get_meta( '_mh_cashback_total' ) : 0;
	// Pengembalian dana sebagian ikut mengurangi cashback.
	$n = mh_cashback_round( $n * ( $order && $order->get_total() > 0 ? max( 0, 1 - $order->get_total_refunded() / $order->get_total() ) : 1 ) );
	if ( $n <= 0 || $order->get_meta( '_mh_cashback_coupon' ) ) {
		return;
	}
	$user   = $order->get_customer_id() ? get_userdata( $order->get_customer_id() ) : null;
	$emails = array_values( array_unique( array_filter( array( $order->get_billing_email(), $user ? $user->user_email : '' ) ) ) );
	do {
		$code = 'cb' . $order->get_id() . strtolower( wp_generate_password( 4, false, false ) );
	} while ( wc_get_coupon_id_by_code( $code ) );
	$c = new WC_Coupon();
	$c->set_code( $code );
	$c->set_discount_type( 'fixed_cart' );
	$c->set_amount( $n );
	/* translators: %s: order number */
	$c->set_description( sprintf( __( 'Cashback from order #%s', 'mediheal' ), $order->get_order_number() ) );
	$c->set_usage_limit( 1 );
	$c->set_usage_limit_per_user( 1 );
	$c->set_email_restrictions( $emails );
	$c->set_date_expires( time() + MH_CASHBACK_DAYS * DAY_IN_SECONDS );
	$c->update_meta_data( '_mh_cashback_user', $order->get_customer_id() );
	$c->update_meta_data( '_mh_cashback_order', $order->get_id() );
	$c->save();
	$order->update_meta_data( '_mh_cashback_coupon', $c->get_id() );
	/* translators: 1: coupon code, 2: amount */
	$order->add_order_note( sprintf( __( 'Cashback voucher %1$s for %2$s created.', 'mediheal' ), strtoupper( $code ), mh_plain_price( $n ) ) );
	$order->save();
}

// Pesanan batal atau dikembalikan penuh: voucher yang belum dipakai ditarik.
foreach ( array( 'cancelled', 'refunded' ) as $mh_st ) {
	add_action( 'woocommerce_order_status_' . $mh_st, function ( $order_id ) {
		$order = wc_get_order( $order_id );
		$id    = $order ? (int) $order->get_meta( '_mh_cashback_coupon' ) : 0;
		$c     = $id ? new WC_Coupon( $id ) : null;
		if ( $c && $c->get_id() && ! $c->get_usage_count() ) {
			wp_trash_post( $id );
			$order->delete_meta_data( '_mh_cashback_coupon' );
			$order->add_order_note( __( 'Unused cashback voucher withdrawn.', 'mediheal' ) );
			$order->save();
		}
	} );
}

/** Keterangan cashback untuk sebuah pesanan: array( teks, kode ) atau null. */
function mh_order_cashback( $order ) {
	$n = (float) $order->get_meta( '_mh_cashback_total' );
	if ( $n <= 0 || $order->has_status( array( 'cancelled', 'refunded', 'failed' ) ) ) {
		return null;
	}
	$id = (int) $order->get_meta( '_mh_cashback_coupon' );
	$c  = $id ? new WC_Coupon( $id ) : null;
	if ( $c && $c->get_id() ) {
		$code = strtoupper( $c->get_code() );
		$used = $c->get_usage_count() > 0;
		$text = $used
			/* translators: 1: amount, 2: coupon code */
			? sprintf( __( 'Your cashback of %1$s (voucher %2$s) has been used.', 'mediheal' ), mh_plain_price( $c->get_amount() ), $code )
			/* translators: 1: amount, 2: coupon code, 3: date */
			: sprintf( __( 'Your cashback of %1$s is ready as voucher %2$s, valid until %3$s.', 'mediheal' ), mh_plain_price( $c->get_amount() ), $code, wp_date( get_option( 'date_format' ), $c->get_date_expires() ? $c->get_date_expires()->getTimestamp() : time() ) );
		return array( $text, $used ? '' : $code );
	}
	/* translators: %s: amount */
	return array( sprintf( __( 'You will get %s cashback as a voucher once this order is completed.', 'mediheal' ), mh_plain_price( $n ) ), '' );
}

add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
	$x = mh_order_cashback( $order );
	if ( ! $x ) {
		return;
	}
	echo '<p class="mh-cb-note">' . mh_icon( 'wallet' ) . '<span>' . esc_html( $x[0] ) . ( $x[1] ? ' <a href="' . esc_url( mh_voucher_url() ) . '">' . esc_html__( 'See your vouchers', 'mediheal' ) . '</a>' : '' ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
}, 5 );

add_action( 'woocommerce_email_after_order_table', function ( $order, $admin, $plain ) {
	$x = $admin ? null : mh_order_cashback( $order );
	if ( ! $x ) {
		return;
	}
	echo $plain ? "\n" . esc_html( $x[0] ) . "\n" : '<p style="margin:0 0 24px;padding:12px 16px;border-radius:8px;background:#eef5e6">' . esc_html( $x[0] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
}, 10, 3 );

/* ---------- Data halaman Promo ---------- */

/** Produk diskon yang paling cepat berakhir: array( produk[], detik berakhir ). Tanpa jadwal: produk diskon biasa dan 0. */
function mh_deals_soon() {
	$all = array_filter( mh_query_products( 'sale', 40 ), fn( $p ) => $p->is_visible() && $p->is_in_stock() );
	$end = function ( $p ) {
		$t = $p->get_date_on_sale_to();
		if ( ! $t && $p->is_type( 'variable' ) ) {
			$ends = array_filter( array_map( fn( $v ) => ( $v = wc_get_product( $v ) ) && $v->is_on_sale() && $v->get_date_on_sale_to() ? $v->get_date_on_sale_to()->getTimestamp() : 0, $p->get_children() ) );
			return $ends ? min( $ends ) : 0;
		}
		return $t ? $t->getTimestamp() : 0;
	};
	$timed = array();
	foreach ( $all as $p ) {
		$t = $end( $p );
		if ( $t > time() ) {
			$timed[ wp_date( 'Y-m-d', $t ) ][] = array( $p, $t );
		}
	}
	if ( ! $timed ) {
		return array( array_slice( $all, 0, 8 ), 0 );
	}
	ksort( $timed );
	$day = reset( $timed );
	return array( array_column( $day, 0 ), max( array_column( $day, 1 ) ) );
}

function mh_deals_cashback() {
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 40, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_mh_cashback', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$out = array_filter( array_map( 'wc_get_product', $ids ), fn( $p ) => $p && $p->is_visible() && $p->is_in_stock() && mh_cashback_pct( $p ) );
	usort( $out, fn( $a, $b ) => mh_cashback_pct( $b ) <=> mh_cashback_pct( $a ) );
	return $out;
}

function mh_deals_saving( $p ) {
	$r = (float) $p->get_regular_price();
	$s = (float) $p->get_price();
	return $r > 0 && $s < $r ? (int) floor( ( 1 - $s / $r ) * 100 ) : 0;
}

/** Hitung mundur. Tanpa JavaScript tetap terbaca karena angka awalnya ditulis server. */
function mh_countdown( $end, $class = '' ) {
	$left  = max( 0, $end - time() );
	$parts = array(
		'd' => array( intdiv( $left, DAY_IN_SECONDS ), __( 'days', 'mediheal' ) ),
		'h' => array( intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ), __( 'hours', 'mediheal' ) ),
		'm' => array( intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ), __( 'min', 'mediheal' ) ),
		's' => array( $left % MINUTE_IN_SECONDS, __( 'sec', 'mediheal' ) ),
	);
	$out = '';
	foreach ( $parts as $k => $v ) {
		if ( 'd' === $k && ! $v[0] ) {
			$out .= '<span data-u="d" hidden><b>0</b><small>' . esc_html( $v[1] ) . '</small></span>';
			continue;
		}
		$out .= '<span data-u="' . $k . '"><b>' . ( 'd' === $k ? $v[0] : sprintf( '%02d', $v[0] ) ) . '</b><small>' . esc_html( $v[1] ) . '</small></span>';
	}
	$when = wp_date( wp_date( 'Y-m-d', $end ) === wp_date( 'Y-m-d' ) ? get_option( 'time_format' ) : get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end );
	/* translators: %s: time or date */
	$label = sprintf( __( 'Ends at %s', 'mediheal' ), $when );
	return '<span class="mh-cd ' . esc_attr( $class ) . '" role="timer" aria-live="off" aria-label="' . esc_attr( $label ) . '" data-mh-until="' . esc_attr( $end ) . '" data-mh-now="' . esc_attr( time() ) . '" data-mh-over="' . esc_attr__( 'This promo has ended', 'mediheal' ) . '">' . $out . '</span>';
}

function mh_deals_title( $end ) {
	if ( ! $end ) {
		return __( 'Discounted products', 'mediheal' );
	}
	$days = (int) round( ( strtotime( wp_date( 'Y-m-d', $end ) ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS );
	return 0 === $days ? __( 'Today\'s discounts', 'mediheal' ) : ( 1 === $days ? __( 'Discounts ending tomorrow', 'mediheal' ) : __( 'Limited-time discounts', 'mediheal' ) );
}

/**
 * Judul, hitung mundur, dan kartu produk diskon. Dipakai halaman Promo dan widget homepage.
 * $title kosong: judul mengikuti tanggal berakhirnya. $more: array( teks, alamat ) di samping hitung mundur.
 */
function mh_deals_block( $items, $end, $title = '', $more = array(), $columns = '' ) {
	echo '<div class="mh-dl__head"><div><h2>' . esc_html( $title ? $title : mh_deals_title( $end ) ) . '</h2><p>' . esc_html( $end ? __( 'Prices go back to normal when the timer ends.', 'mediheal' ) : __( 'Products with a lower price right now.', 'mediheal' ) ) . '</p></div>';
	if ( $end || $more ) {
		echo '<div class="mh-dl__side-head">' . ( $end ? mh_countdown( $end ) : '' ) . ( $more ? '<a class="mh-more" href="' . esc_url( $more[1] ) . '">' . esc_html( $more[0] ) . mh_icon( 'arrow' ) . '</a>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><p class="mh-dl__over" hidden>' . esc_html__( 'This promo has ended. Reload the page to see the latest prices.', 'mediheal' ) . '</p><div class="mh-grid' . ( $columns ? ' mh-grid--' . esc_attr( $columns ) : '' ) . '">';
	array_map( 'mh_product_card', $items );
	echo '</div>';
}

/* ---------- Halaman Promo ---------- */
add_shortcode( 'mh_deals', function () {
	if ( ! function_exists( 'WC' ) ) {
		return '';
	}
	list( $soon, $end ) = mh_deals_soon();
	$cash    = mh_deals_cashback();
	$top_pct = $cash ? mh_cashback_pct( $cash[0] ) : 0;
	$best    = $soon ? max( array_map( 'mh_deals_saving', $soon ) ) : 0;
	$vouch   = array_values( array_filter( mh_promo_coupons(), fn( $c ) => ! $c->get_meta( '_mh_cashback_user' ) ) );
	$many    = count( wc_get_product_ids_on_sale() );
	$pics    = fn( $list ) => implode( '', array_map( fn( $p ) => $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'eager' ) ), array_slice( $list, 0, 3 ) ) );
	ob_start();
	echo '<div class="woocommerce mh-dl">';
	if ( ! $soon && ! $cash && ! $vouch ) {
		echo '<div class="mh-promo-none"><p>' . esc_html__( 'There are no promos right now. Please check again later.', 'mediheal' ) . '</p><a class="mh-btn mh-btn--green" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Shop now', 'mediheal' ) . '</a></div></div>';
		return ob_get_clean();
	}

	// Banner: satu besar untuk diskon, dua kecil untuk cashback dan voucher. Semua dari data asli.
	echo '<section class="mh-dl__hero" aria-label="' . esc_attr__( 'Promotions', 'mediheal' ) . '">';
	if ( $soon ) {
		echo '<a class="mh-ban mh-ban--main" href="#diskon"><div class="mh-ban__text"><span class="mh-ban__kick">' . esc_html( mh_deals_title( $end ) ) . '</span>';
		/* translators: %d: percentage */
		echo '<strong>' . esc_html( $best ? sprintf( __( 'Save up to %d%%', 'mediheal' ), $best ) : __( 'Lower prices on selected products', 'mediheal' ) ) . '</strong>';
		echo $end ? '<span class="mh-ban__time">' . esc_html__( 'Ends in', 'mediheal' ) . mh_countdown( $end, 'mh-cd--light' ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<span class="mh-btn mh-btn--lime">' . esc_html__( 'See the discounts', 'mediheal' ) . mh_icon( 'arrow' ) . '</span></div><div class="mh-ban__pics" aria-hidden="true">' . $pics( $soon ) . '</div></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( $cash || $vouch ) {
		echo '<div class="mh-dl__side">';
		if ( $cash ) {
			/* translators: %d: percentage */
			echo '<a class="mh-ban mh-ban--cash" href="#cashback"><span class="mh-ban__kick">' . esc_html__( 'Cashback', 'mediheal' ) . '</span><strong>' . esc_html( sprintf( __( 'Up to %d%% back', 'mediheal' ), $top_pct ) ) . '</strong><span>' . esc_html__( 'As a voucher for your next order', 'mediheal' ) . '</span>' . mh_icon( 'arrow', 'mh-ban__go' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $vouch ) {
			$v   = $vouch[0];
			$val = mh_promo_value( $v );
			echo '<a class="mh-ban mh-ban--code" href="' . esc_url( mh_voucher_url() ) . '"><span class="mh-ban__kick">' . esc_html__( 'Voucher', 'mediheal' ) . '</span><strong>' . esc_html( $val[0] ) . '</strong><span>' . esc_html__( 'Code', 'mediheal' ) . ' <code>' . esc_html( strtoupper( $v->get_code() ) ) . '</code>' . ( count( $vouch ) > 1 ? ' · ' . esc_html( sprintf( /* translators: %d: number of vouchers */ _n( '%d more voucher', '%d more vouchers', count( $vouch ) - 1, 'mediheal' ), count( $vouch ) - 1 ) ) : '' ) . '</span>' . mh_icon( 'arrow', 'mh-ban__go' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
	echo '</section>';

	if ( $soon ) {
		echo '<section class="mh-dl__sec" id="diskon" data-mh-deal>';
		mh_deals_block( $soon, $end );
		if ( $many > count( $soon ) ) {
			/* translators: %d: number of products */
			echo '<p class="mh-dl__more"><a class="mh-btn mh-btn--line" href="' . esc_url( add_query_arg( 'promo', 1, wc_get_page_permalink( 'shop' ) ) ) . '">' . esc_html( sprintf( __( 'All discounted products (%d)', 'mediheal' ), $many ) ) . '</a></p>';
		}
		echo '</section>';
	}

	if ( $cash ) {
		echo '<section class="mh-dl__sec" id="cashback"><div class="mh-dl__head"><div><h2>' . esc_html__( 'Cashback', 'mediheal' ) . '</h2><p>' . esc_html__( 'Buy these products and get part of the price back as a voucher.', 'mediheal' ) . '</p></div></div>';
		echo '<ol class="mh-dl__steps">';
		foreach ( array(
			array( 'basket', __( 'Buy a product with cashback', 'mediheal' ), __( 'The amount is shown in your cart before you pay.', 'mediheal' ) ),
			array( 'truck', __( 'Your order is completed', 'mediheal' ), __( 'Cashback is counted from the price you paid.', 'mediheal' ) ),
			/* translators: %d: days */
			array( 'tag', __( 'A voucher appears in your account', 'mediheal' ), sprintf( __( 'Use it on your next order within %d days.', 'mediheal' ), MH_CASHBACK_DAYS ) ),
		) as $i => $s ) {
			echo '<li><span class="mh-doc-sum__ico">' . mh_icon( $s[0] ) . '</span><span><strong>' . esc_html( $s[1] ) . '</strong><span>' . esc_html( $s[2] ) . '</span></span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ol><div class="mh-grid">';
		array_map( 'mh_product_card', array_slice( $cash, 0, 8 ) );
		echo '</div></section>';
	}

	echo '<a class="mh-deals__go" href="' . esc_url( mh_voucher_url() ) . '"><span class="mh-doc-sum__ico">' . mh_icon( 'card' ) . '</span><span><strong>' . esc_html__( 'Vouchers', 'mediheal' ) . '</strong><span>' . esc_html__( 'Voucher codes you can use, and your cashback vouchers.', 'mediheal' ) . '</span></span>' . mh_icon( 'arrow' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
	return ob_get_clean();
} );
