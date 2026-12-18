<?php
defined( 'ABSPATH' ) || exit;

/* Halaman Voucher: kupon yang dicentang "Tampilkan di halaman Voucher", ditambah voucher cashback milik pembeli yang sedang masuk. */

/* ---------- Centang di halaman kupon admin ---------- */
add_action( 'woocommerce_coupon_options', function ( $id, $coupon ) {
	woocommerce_wp_checkbox( array(
		'id'          => '_mh_public',
		'label'       => __( 'Show on the Voucher page', 'mediheal' ),
		'description' => __( 'Every visitor can see and use this coupon, including its description. Leave it off for private coupons.', 'mediheal' ),
		'value'       => $coupon->get_meta( '_mh_public' ) ? 'yes' : 'no',
	) );
}, 10, 2 );
// Nonce dan izin sudah diperiksa WooCommerce sebelum hook ini.
add_action( 'woocommerce_coupon_options_save', function ( $id, $coupon ) {
	$coupon->update_meta_data( '_mh_public', isset( $_POST['_mh_public'] ) ? '1' : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$coupon->save();
}, 10, 2 );

/* ---------- Daftar kupon ---------- */
function mh_promo_coupons() {
	$ids = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 50, 'fields' => 'ids', 'meta_key' => '_mh_public', 'meta_value' => '1', 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$uid = get_current_user_id();
	$own = $uid ? get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => '_mh_cashback_user', 'meta_value' => $uid, 'orderby' => 'ID', 'order' => 'DESC' ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	return array_filter( array_map( fn( $id ) => new WC_Coupon( $id ), array_unique( array_merge( $own, $ids ) ) ), function ( $c ) {
		$end = $c->get_date_expires();
		return ( ! $end || $end->getTimestamp() > time() ) && ( ! $c->get_usage_limit() || $c->get_usage_count() < $c->get_usage_limit() );
	} );
}

function mh_promo_value( $c ) {
	$n = (float) $c->get_amount();
	if ( $n > 0 ) {
		$v = 'percent' === $c->get_discount_type()
			/* translators: %s: percentage */
			? sprintf( __( '%s%% off', 'mediheal' ), wc_format_localized_decimal( $n ) )
			/* translators: %s: amount */
			: sprintf( __( '%s off', 'mediheal' ), mh_plain_price( $n ) );
		return array( $v, $c->get_free_shipping() ? __( '+ free delivery', 'mediheal' ) : '' );
	}
	return array( $c->get_free_shipping() ? __( 'Free delivery', 'mediheal' ) : __( 'Special offer', 'mediheal' ), '' );
}
function mh_plain_price( $n ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $n ) ), ENT_QUOTES, 'UTF-8' );
}

function mh_promo_terms( $c ) {
	$names = fn( $ids ) => implode( ', ', array_filter( array_map( fn( $i ) => ( $t = get_term( $i, 'product_cat' ) ) && ! is_wp_error( $t ) ? $t->name : '', $ids ) ) );
	$t     = array();
	if ( (float) $c->get_minimum_amount() > 0 ) {
		/* translators: %s: amount */
		$t[] = sprintf( __( 'Minimum spend %s', 'mediheal' ), mh_plain_price( $c->get_minimum_amount() ) );
	} else {
		$t[] = __( 'No minimum spend', 'mediheal' );
	}
	if ( (float) $c->get_maximum_amount() > 0 ) {
		/* translators: %s: amount */
		$t[] = sprintf( __( 'Maximum spend %s', 'mediheal' ), mh_plain_price( $c->get_maximum_amount() ) );
	}
	if ( $c->get_product_categories() ) {
		/* translators: %s: category names */
		$t[] = sprintf( __( 'Only for %s', 'mediheal' ), $names( $c->get_product_categories() ) );
	}
	if ( $c->get_excluded_product_categories() ) {
		/* translators: %s: category names */
		$t[] = sprintf( __( 'Not for %s', 'mediheal' ), $names( $c->get_excluded_product_categories() ) );
	}
	if ( $c->get_product_ids() || $c->get_excluded_product_ids() ) {
		$t[] = __( 'Only for selected products', 'mediheal' );
	}
	if ( $c->get_exclude_sale_items() ) {
		$t[] = __( 'Not for discounted products', 'mediheal' );
	}
	if ( $c->get_usage_limit_per_user() ) {
		/* translators: %d: number of uses */
		$t[] = sprintf( __( 'Can be used %d time(s) per customer', 'mediheal' ), $c->get_usage_limit_per_user() );
	}
	if ( $c->get_individual_use() ) {
		$t[] = __( 'Cannot be combined with other coupons', 'mediheal' );
	}
	return $t;
}

/** Batas waktu kupon: array( teks, mendesak ). */
function mh_promo_until( $c ) {
	if ( ! $c->get_date_expires() ) {
		return array( __( 'No end date', 'mediheal' ), false );
	}
	$end  = $c->get_date_expires()->getTimestamp() - 1; // Hari terakhir yang masih berlaku.
	$days = (int) round( ( strtotime( wp_date( 'Y-m-d', $end ) ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS );
	/* translators: %s: date */
	$text = sprintf( __( 'Until %s', 'mediheal' ), wp_date( get_option( 'date_format' ), $end ) );
	if ( $days > 14 ) {
		return array( $text, false );
	}
	if ( $days < 2 ) {
		return array( $days < 1 ? __( 'Ends today', 'mediheal' ) : __( 'Ends tomorrow', 'mediheal' ), true );
	}
	/* translators: 1: "Until <date>", 2: number of days */
	return array( sprintf( __( '%1$s, %2$d days left', 'mediheal' ), $text, $days ), true );
}

/**
 * Keadaan kupon untuk keranjang yang sedang dibuka.
 * key: used, saved, ready, gap, no, done, atau empty. save = potongan dalam rupiah, gap = belanja yang masih kurang.
 */
function mh_promo_state( $c ) {
	$cart = WC()->cart;
	$uid  = get_current_user_id();
	$out  = array( 'key' => 'empty', 'save' => 0, 'ship' => false, 'gap' => 0, 'why' => '' );
	$in   = $cart && $cart->has_discount( $c->get_code() );
	if ( ! $in && $uid && $c->get_usage_limit_per_user() && $c->get_data_store()->get_usage_by_user_id( $c, $uid ) >= $c->get_usage_limit_per_user() ) {
		return array( 'key' => 'done' ) + $out;
	}
	if ( ! $cart || $cart->is_empty() ) {
		return array( 'key' => WC()->session && WC()->session->get( 'mh_coupon' ) === $c->get_code() ? 'saved' : 'empty' ) + $out;
	}
	$sum = (float) $cart->get_displayed_subtotal();
	$min = (float) $c->get_minimum_amount();
	if ( $sum < $min ) {
		return array( 'key' => WC()->session->get( 'mh_coupon' ) === $c->get_code() ? 'saved' : 'gap', 'gap' => $min - $sum ) + $out;
	}
	$d  = new WC_Discounts( $cart );
	$ok = $d->apply_coupon( $c );
	if ( is_wp_error( $ok ) ) {
		return array( 'key' => 'no', 'why' => wp_strip_all_tags( $ok->get_error_message() ) ) + $out;
	}
	$out['save'] = array_sum( $d->get_discounts_by_coupon() );
	if ( $c->get_free_shipping() && $cart->needs_shipping() ) {
		$free        = mh_free_shipping();
		$out['ship'] = ! $free || $sum - $out['save'] < $free['min']; // Di atas batas ini ongkirnya memang sudah gratis.
	}
	if ( ! $in && $out['save'] <= 0 && ! $out['ship'] ) {
		return array( 'key' => 'no', 'why' => $c->get_free_shipping() ? __( 'Delivery for your cart is already free without this coupon.', 'mediheal' ) : __( 'This coupon gives no discount for the items in your cart.', 'mediheal' ) ) + $out;
	}
	return array( 'key' => $in ? 'used' : 'ready' ) + $out;
}

/** Kupon yang harus dilepas supaya kupon ini bisa dipakai. */
function mh_promo_clash( $c ) {
	$out = array();
	foreach ( WC()->cart ? WC()->cart->get_coupons() : array() as $code => $x ) {
		if ( $code !== $c->get_code() && ( $c->get_individual_use() || $x->get_individual_use() ) ) {
			$out[] = $code;
		}
	}
	return $out;
}

/** Tempat belanja untuk kupon ini: kategorinya bila hanya satu, kalau tidak seluruh toko. */
function mh_promo_shop( $c ) {
	$cat = $c->get_product_categories();
	$url = 1 === count( $cat ) ? get_term_link( (int) reset( $cat ), 'product_cat' ) : '';
	return $url && ! is_wp_error( $url ) ? $url : wc_get_page_permalink( 'shop' );
}

function mh_promo_card( $c, $x, $best ) {
	$code  = strtoupper( $c->get_code() );
	$value = mh_promo_value( $c );
	$until = mh_promo_until( $c );
	$swap  = 'ready' === $x['key'] ? mh_promo_clash( $c ) : array();
	$form  = fn( $name, $label, $class ) => '<form method="post" action="' . esc_url( mh_voucher_url() ) . '">' . wp_nonce_field( 'mh_coupon', 'mh_coupon_nonce', false, false ) . '<button class="' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $c->get_id() ) . '">' . esc_html( $label ) . '<span class="screen-reader-text"> ' . esc_html( $code ) . '</span></button></form>';
	$link  = fn( $url, $label, $class = 'mh-btn--green' ) => '<a class="mh-btn ' . $class . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	$say   = '';
	$act   = '';
	/* translators: %s: amount */
	$save = $x['save'] > 0 ? sprintf( __( 'Saves %s', 'mediheal' ), mh_plain_price( $x['save'] ) ) . ( $x['ship'] ? ' ' . __( '+ free delivery', 'mediheal' ) : '' ) : __( 'Free delivery for this cart', 'mediheal' );
	switch ( $x['key'] ) {
		case 'used':
			$say = $save;
			$act = $link( wc_get_cart_url(), __( 'View cart', 'mediheal' ) ) . $form( 'mh_drop_coupon', __( 'Remove', 'mediheal' ), 'mh-coupon__drop' );
			break;
		case 'ready':
			$say = $save;
			$act = $form( 'mh_use_coupon', $swap ? __( 'Switch to this coupon', 'mediheal' ) : __( 'Use coupon', 'mediheal' ), 'mh-btn mh-btn--green' );
			break;
		case 'gap':
		case 'saved':
			/* translators: %s: amount */
			$say = $x['gap'] ? sprintf( __( 'Spend %s more to use it', 'mediheal' ), mh_plain_price( $x['gap'] ) ) : __( 'Added automatically once your cart meets the terms', 'mediheal' );
			$act = 'saved' === $x['key'] ? $link( mh_promo_shop( $c ), __( 'Shop now', 'mediheal' ) ) . $form( 'mh_drop_coupon', __( 'Cancel', 'mediheal' ), 'mh-coupon__drop' ) : $form( 'mh_use_coupon', __( 'Save and shop', 'mediheal' ), 'mh-btn mh-btn--line' );
			break;
		case 'no':
			$say = $x['why'];
			$act = $c->get_product_categories() ? $link( mh_promo_shop( $c ), __( 'See the products', 'mediheal' ), 'mh-btn--line' ) : '';
			break;
		case 'done':
			$say = __( 'You have already used this coupon.', 'mediheal' );
			break;
		default:
			$act = $form( 'mh_use_coupon', __( 'Use coupon', 'mediheal' ), 'mh-btn mh-btn--green' );
	}
	$tag = array( 'used' => __( 'In use', 'mediheal' ), 'saved' => __( 'Saved', 'mediheal' ) )[ $x['key'] ] ?? ( $best ? __( 'Best for your cart', 'mediheal' ) : ( $c->get_meta( '_mh_cashback_user' ) ? __( 'Your cashback', 'mediheal' ) : '' ) );
	?>
	<li class="mh-coupon is-<?php echo esc_attr( $x['key'] ); ?>">
		<div class="mh-coupon__top"><h2><?php echo esc_html( $value[0] ); ?></h2><?php if ( $value[1] ) : ?><p><?php echo esc_html( $value[1] ); ?></p><?php endif; ?></div>
		<div class="mh-coupon__body">
			<?php if ( $tag ) : ?><span class="mh-coupon__tag"><?php echo 'used' === $x['key'] ? mh_icon( 'check' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $tag ); ?></span><?php endif; ?>
			<?php if ( $c->get_description() ) : ?><b><?php echo esc_html( $c->get_description() ); ?></b><?php endif; ?>
			<ul><?php foreach ( mh_promo_terms( $c ) as $t ) : ?><li><?php echo esc_html( $t ); ?></li><?php endforeach; ?><li<?php echo $until[1] ? ' class="is-soon"' : ''; ?>><?php echo esc_html( $until[0] ); ?></li></ul>
			<?php if ( $say ) : ?>
			<div class="mh-coupon__say"><?php if ( $x['gap'] ) : ?><i aria-hidden="true"><em style="width:<?php echo esc_attr( max( 4, round( 100 - $x['gap'] / (float) $c->get_minimum_amount() * 100 ) ) ); ?>%"></em></i><?php endif; ?><?php echo esc_html( $say ); ?></div>
			<?php endif; ?>
			<?php if ( 'done' !== $x['key'] ) : ?>
			<div class="mh-coupon__foot">
				<button type="button" class="mh-coupon__code" data-mh-copy="<?php echo esc_attr( $code ); ?>" aria-label="<?php /* translators: %s: coupon code */ echo esc_attr( sprintf( __( 'Copy code %s', 'mediheal' ), $code ) ); ?>"><code><?php echo esc_html( $code ); ?></code><span><?php esc_html_e( 'Copy', 'mediheal' ); ?></span></button>
				<?php echo $act ? '<div class="mh-coupon__act">' . $act . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<?php endif; ?>
		</div>
	</li>
	<?php
}

add_shortcode( 'mh_promo', function () {
	$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
	$full = $cart && ! $cart->is_empty();
	$list = array_map( fn( $c ) => array( $c, mh_promo_state( $c ) ), array_values( mh_promo_coupons() ) );
	$best = 0;
	if ( $full ) {
		// Yang dipakai lebih dulu, lalu yang paling hemat, lalu yang kurang sedikit lagi.
		$fee  = max( 0, (float) $cart->get_shipping_total() ) ?: 1;
		$rank = array( 'used' => 0, 'ready' => 1, 'saved' => 2, 'gap' => 3, 'empty' => 3, 'no' => 4, 'done' => 5 );
		$gain = fn( $x ) => $x['save'] + ( $x['ship'] ? $fee : 0 );
		usort( $list, fn( $a, $b ) => array( $rank[ $a[1]['key'] ], -$gain( $a[1] ), $a[1]['gap'] ) <=> array( $rank[ $b[1]['key'] ], -$gain( $b[1] ), $b[1]['gap'] ) );
		$can = array_filter( $list, fn( $x ) => in_array( $x[1]['key'], array( 'used', 'ready' ), true ) );
		if ( count( $can ) > 1 ) {
			$top = array_reduce( $can, fn( $m, $x ) => ! $m || $gain( $x[1] ) > $gain( $m[1] ) ? $x : $m );
			$best = $top[0]->get_id();
		}
	}
	$deal = function_exists( 'mh_deals_url' ) && get_page_by_path( 'promo' );
	ob_start();
	echo '<div class="woocommerce mh-deals">';
	if ( $cart ) {
		woocommerce_output_all_notices();
	}
	if ( $list ) {
		echo '<div data-mh-deals>'; // Dimuat ulang oleh core.js saat isi keranjang berubah.
		if ( $full ) {
			/* translators: %s: amount */
			echo '<p class="mh-deals__cart">' . mh_icon( 'basket' ) . '<span>' . esc_html( sprintf( __( 'Your cart: %s. The savings below are worked out for it.', 'mediheal' ), mh_plain_price( $cart->get_displayed_subtotal() ) ) ) . '</span><a href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View cart', 'mediheal' ) . '</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<p class="mh-deals__intro">' . esc_html__( 'Choose a coupon first, then shop. The discount is added automatically once your cart meets the terms.', 'mediheal' ) . '</p>';
		}
		echo '<ul class="mh-coupons">';
		foreach ( $list as $x ) {
			mh_promo_card( $x[0], $x[1], $best === $x[0]->get_id() );
		}
		echo '</ul></div><p class="mh-deals__help">' . esc_html__( 'Have another code? Enter it in the cart or at checkout.', 'mediheal' ) . ' <a href="' . esc_url( mh_page_url( 'kontak' ) ) . '">' . esc_html__( 'Coupon not working?', 'mediheal' ) . '</a></p>';
	} else {
		echo '<div class="mh-promo-none"><p>' . esc_html__( 'There are no vouchers right now. Please check again later.', 'mediheal' ) . '</p><a class="mh-btn mh-btn--green" href="' . esc_url( $deal ? mh_deals_url() : wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( $deal ? __( 'See today\'s promos', 'mediheal' ) : __( 'Shop now', 'mediheal' ) ) . '</a></div>';
	}
	if ( $deal ) {
		echo '<a class="mh-deals__go" href="' . esc_url( mh_deals_url() ) . '"><span class="mh-doc-sum__ico">' . mh_icon( 'tag' ) . '</span><span><strong>' . esc_html__( 'Today\'s discounts and cashback', 'mediheal' ) . '</strong><span>' . esc_html__( 'Products with a lower price today, and products that earn you a cashback voucher.', 'mediheal' ) . '</span></span>' . mh_icon( 'arrow' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
	return ob_get_clean();
} );

/* ---------- Tombol "Pakai kupon" ---------- */
function mh_promo_check( $coupon ) {
	return ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $coupon );
}
add_action( 'template_redirect', function () {
	if ( ( empty( $_POST['mh_use_coupon'] ) && empty( $_POST['mh_drop_coupon'] ) ) || ! WC()->cart ) {
		return;
	}
	WC()->session->set_customer_session_cookie( true ); // Tanpa ini, pesan dan kupon tersimpan hilang bagi pengunjung baru.
	if ( ! wp_verify_nonce( sanitize_key( $_POST['mh_coupon_nonce'] ?? '' ), 'mh_coupon' ) ) {
		wc_add_notice( __( 'Something went wrong. Please try again.', 'mediheal' ), 'error' );
		wp_safe_redirect( mh_voucher_url() );
		exit;
	}
	if ( ! empty( $_POST['mh_drop_coupon'] ) ) {
		$code = wc_get_coupon_code_by_id( absint( $_POST['mh_drop_coupon'] ) );
		if ( $code && WC()->session->get( 'mh_coupon' ) === $code ) {
			WC()->session->set( 'mh_coupon', null );
		}
		if ( $code && WC()->cart->has_discount( $code ) ) {
			WC()->cart->remove_coupon( $code );
			WC()->cart->calculate_totals();
		}
		wp_safe_redirect( mh_voucher_url() );
		exit;
	}
	$id  = absint( $_POST['mh_use_coupon'] );
	$hit = array_filter( mh_promo_coupons(), fn( $c ) => $c->get_id() === $id );
	$c   = reset( $hit );
	if ( ! $c ) {
		wc_add_notice( __( 'This coupon is no longer available.', 'mediheal' ), 'error' );
		wp_safe_redirect( mh_voucher_url() );
		exit;
	}
	$cart = WC()->cart;
	$code = $c->get_code();
	if ( $cart->is_empty() ) {
		WC()->session->set( 'mh_coupon', $code );
		/* translators: %s: coupon code */
		wc_add_notice( sprintf( __( 'Coupon %s is saved. The discount is added automatically once your cart meets the terms.', 'mediheal' ), strtoupper( $code ) ) );
		wp_safe_redirect( mh_promo_shop( $c ) );
		exit;
	}
	if ( ! $cart->has_discount( $code ) ) {
		$ok  = mh_promo_check( $c );
		$gap = (float) $c->get_minimum_amount() - (float) $cart->get_displayed_subtotal();
		if ( ! is_wp_error( $ok ) ) {
			WC()->session->set( 'mh_coupon', null );
			// Kupon yang tidak bisa digabung diganti, bukan ditolak.
			array_map( array( $cart, 'remove_coupon' ), mh_promo_clash( $c ) );
			$cart->apply_coupon( $code );
		} elseif ( $gap > 0 ) {
			WC()->session->set( 'mh_coupon', $code );
			/* translators: 1: coupon code, 2: amount */
			wc_add_notice( sprintf( __( 'Coupon %1$s is saved. Add %2$s more to your cart and the discount is applied automatically.', 'mediheal' ), strtoupper( $code ), mh_plain_price( $gap ) ), 'notice' );
			wp_safe_redirect( mh_promo_shop( $c ) );
			exit;
		} else {
			wc_add_notice( $ok->get_error_message(), 'error' );
			wp_safe_redirect( mh_voucher_url() );
			exit;
		}
	}
	wp_safe_redirect( wc_get_cart_url() );
	exit;
}, 5 );

/* Kupon yang disimpan dipakai begitu keranjang memenuhi syarat. */
add_action( 'template_redirect', function () {
	if ( ! ( is_cart() || is_checkout() ) || is_wc_endpoint_url() || ! WC()->session || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	$code = WC()->session->get( 'mh_coupon' );
	if ( ! $code ) {
		return;
	}
	$c = new WC_Coupon( $code );
	if ( WC()->cart->has_discount( $code ) || ! $c->get_id() ) {
		WC()->session->set( 'mh_coupon', null );
	} elseif ( ! is_wp_error( mh_promo_check( $c ) ) ) {
		WC()->session->set( 'mh_coupon', null );
		WC()->cart->apply_coupon( $code );
	}
}, 6 );

/* ---------- Tautan ---------- */
function mh_voucher_url() {
	$p = get_page_by_path( 'voucher' ) ?: get_page_by_path( 'promo' );
	return $p ? get_permalink( $p ) : wc_get_page_permalink( 'shop' );
}
add_action( 'woocommerce_cart_coupon', function () {
	echo '<a class="mh-coupon-link" href="' . esc_url( mh_voucher_url() ) . '">' . esc_html__( 'See available coupons', 'mediheal' ) . '</a>';
} );
add_filter( 'woocommerce_checkout_coupon_message', fn( $m ) => $m . ' <a class="mh-coupon-link" href="' . esc_url( mh_voucher_url() ) . '">' . esc_html__( 'See available coupons', 'mediheal' ) . '</a>' );
// Kode di keranjang dan checkout ditulis huruf besar, sama seperti di halaman Promo.
add_filter( 'woocommerce_cart_totals_coupon_label', fn( $l, $c ) => str_replace( $c->get_code(), strtoupper( $c->get_code() ), $l ), 10, 2 );
