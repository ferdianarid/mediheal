<?php
/**
 * Isi halaman Akun saya: judul, kartu pesanan, saringan pesanan, alamat, dan penyimpanan profil.
 * Susunannya ada di tema: woocommerce/myaccount/.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Judul ---------- */
add_filter( 'the_title', function ( $t, $id = 0 ) {
	if ( is_admin() || ! is_user_logged_in() || ! did_action( 'wp' ) || (int) $id !== wc_get_page_id( 'myaccount' ) || ! is_account_page() || is_wc_endpoint_url() || ! in_the_loop() ) {
		return $t;
	}
	/* translators: %s: name */
	return sprintf( __( 'Hi, %s', 'mediheal' ), mh_user_name() );
}, 20, 2 );
add_filter( 'woocommerce_endpoint_orders_title', fn() => __( 'My orders', 'mediheal' ) );
add_filter( 'woocommerce_endpoint_edit-account_title', fn() => __( 'Profile and password', 'mediheal' ) );
add_filter( 'woocommerce_endpoint_edit-address_title', function () {
	$t = mh_address_type();
	return $t ? mh_address_titles()[ $t ] : __( 'Address', 'mediheal' );
} );

/* ---------- Pesanan ---------- */
/** Kelompok status seperti yang dipahami pembeli. */
function mh_order_groups() {
	return array(
		'belum-dibayar' => array( __( 'Unpaid', 'mediheal' ), array( 'pending', 'failed' ) ),
		'diproses'      => array( __( 'In progress', 'mediheal' ), array( 'processing', 'on-hold' ) ),
		'dikirim'       => array( __( 'On the way', 'mediheal' ), array( 'shipped' ) ),
		'selesai'       => array( __( 'Completed', 'mediheal' ), array( 'completed' ) ),
		'dibatalkan'    => array( __( 'Cancelled', 'mediheal' ), array( 'cancelled', 'refunded' ) ),
	);
}

/** Jumlah pesanan pembeli ini di tiap kelompok. */
function mh_order_counts() {
	static $n = array();
	$u = get_current_user_id();
	if ( ! isset( $n[ $u ] ) ) {
		$n[ $u ] = array( '' => 0 );
		$find    = fn( $s ) => count( wc_get_orders( array( 'customer' => $u, 'limit' => -1, 'return' => 'ids' ) + ( $s ? array( 'status' => $s ) : array() ) ) );
		if ( $u ) {
			$n[ $u ][''] = $find( null );
			foreach ( mh_order_groups() as $k => $g ) {
				$n[ $u ][ $k ] = $n[ $u ][''] ? $find( $g[1] ) : 0;
			}
		}
	}
	return $n[ $u ];
}

function mh_order_filter() {
	$s = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return isset( mh_order_groups()[ $s ] ) ? $s : '';
}
add_filter( 'woocommerce_my_account_my_orders_query', function ( $q ) {
	if ( mh_order_filter() ) {
		$q['status'] = mh_order_groups()[ mh_order_filter() ][1];
	}
	return $q;
} );

function mh_order_tone( $order ) {
	return array( 'completed' => 'ok', 'processing' => 'go', 'shipped' => 'go', 'cancelled' => 'bad', 'failed' => 'bad', 'refunded' => 'bad' )[ $order->get_status() ] ?? 'wait';
}
function mh_order_pill( $order ) {
	return '<span class="mh-od__pill is-' . esc_attr( mh_order_tone( $order ) ) . '">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span>';
}

/** Nama barang pertama dan jumlah barang lainnya. */
function mh_order_goods( $order ) {
	$items = array_values( $order->get_items() );
	if ( ! $items ) {
		/* translators: %s: order number */
		return array( sprintf( __( 'Order #%s', 'mediheal' ), $order->get_order_number() ), '' );
	}
	$more = count( $items ) - 1;
	/* translators: %d: number of other products */
	return array( mh_keep_units( $items[0]->get_name() ), $more ? sprintf( _n( '+ %d other product', '+ %d other products', $more, 'mediheal' ), $more ) : '' );
}

/** Foto kecil barang, paling banyak tiga. */
function mh_order_thumbs( $order, $max = 3 ) {
	$items = array_values( $order->get_items() );
	$more  = count( $items ) - $max;
	$h     = '';
	foreach ( array_slice( $items, 0, $max ) as $i => $item ) {
		$p  = $item->get_product();
		$h .= '<span>' . ( $p ? $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) : wc_placeholder_img( 'woocommerce_thumbnail', array( 'alt' => '' ) ) ) . ( $more > 0 && $i === $max - 1 ? '<em>+' . (int) ( $more + 1 ) . '</em>' : '' ) . '</span>';
	}
	return '<span class="mh-ord__pics" aria-hidden="true">' . $h . '</span>';
}

/** Tombol pada kartu: bayar atau beli lagi. Membatalkan pesanan hanya ada di halaman detailnya. */
function mh_order_actions( $order ) {
	$a = array_diff_key( wc_get_account_orders_actions( $order ), array( 'view' => 1, 'cancel' => 1 ) );
	if ( isset( $a['pay'] ) ) {
		$a['pay']['name'] = __( 'Pay now', 'mediheal' );
		unset( $a['pay']['aria-label'] );
	}
	if ( $order->has_status( apply_filters( 'woocommerce_valid_order_statuses_for_order_again', array( 'completed' ) ) ) ) {
		$a['again'] = array( 'url' => wp_nonce_url( add_query_arg( 'order_again', $order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ), 'name' => __( 'Buy again', 'mediheal' ) );
	}
	$h = '';
	foreach ( $a as $k => $x ) {
		/* translators: 1: action, 2: order number */
		$h .= '<a class="mh-btn ' . ( 'pay' === $k ? 'mh-btn--green' : 'mh-btn--line' ) . ' ' . sanitize_html_class( $k ) . '" href="' . esc_url( $x['url'] ) . '" aria-label="' . esc_attr( $x['aria-label'] ?? sprintf( __( '%1$s order number %2$s', 'mediheal' ), $x['name'], $order->get_order_number() ) ) . '">' . esc_html( $x['name'] ) . '</a>';
	}
	return $h;
}

/* Keadaan satu pesanan: kalimat status, tombol, barang, dan garis waktu. */
function mh_order_panel( $order ) {
	list( $name, $more ) = mh_order_goods( $order );
	$act = mh_order_actions( $order );
	?>
<section class="mh-od__card mh-od__status">
	<div class="mh-od__head">
		<div>
			<?php echo mh_order_pill( $order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h2 class="mh-od__msg"><?php echo esc_html( mh_order_message( $order ) ); ?></h2>
		</div>
		<div class="mh-od__act">
			<?php echo $act; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<a class="mh-btn <?php echo $act ? 'mh-btn--line' : 'mh-btn--green'; ?>" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php esc_html_e( 'View order', 'mediheal' ); ?></a>
		</div>
	</div>
	<div class="mh-dash__goods">
		<?php echo mh_order_thumbs( $order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div><b><?php echo esc_html( $name ); ?></b><?php if ( $more ) : ?> <small><?php echo esc_html( $more ); ?></small><?php endif; ?><span>#<?php echo esc_html( $order->get_order_number() ); ?> · <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span></div>
		<strong><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></strong>
	</div>
	<?php
	if ( ! $order->has_status( 'failed' ) ) {
		mh_track_timeline( $order );
	}
	?>
</section>
	<?php
}

/** Halaman daftar atau detail pesanan di Akun saya. */
function mh_is_orders_page() {
	return function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'orders' ) || is_wc_endpoint_url( 'view-order' ) );
}

/** Jumlah pesanan pembeli yang masih berjalan (belum dibayar, diproses, atau dikirim), untuk angka di menu. */
function mh_active_order_count() {
	static $n = null;
	if ( null === $n ) {
		$n = is_user_logged_in() ? count( wc_get_orders( array( 'customer_id' => get_current_user_id(), 'status' => array( 'wc-pending', 'wc-on-hold', 'wc-processing', 'wc-shipped' ), 'limit' => 99, 'return' => 'ids' ) ) ) : 0;
	}
	return $n;
}

function mh_order_card( $order ) {
	list( $name, $more ) = mh_order_goods( $order );
	$act = mh_order_actions( $order );
	?>
	<li class="mh-ord">
		<div class="mh-ord__top"><?php echo mh_order_pill( $order ); // phpcs:ignore WordPress.Security.EscapeOutput ?><time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created(), str_replace( 'F', 'M', wc_date_format() ) ) ); ?></time><span>#<?php echo esc_html( $order->get_order_number() ); ?></span></div>
		<?php echo mh_order_thumbs( $order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<h3><a href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php echo esc_html( $name ); ?><span class="screen-reader-text">, <?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'Order #%s', 'mediheal' ), $order->get_order_number() ) ); ?></span></a><?php if ( $more ) : ?><small><?php echo esc_html( $more ); ?></small><?php endif; ?></h3>
		<b class="mh-ord__sum"><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></b>
		<?php if ( $act ) : ?><div class="mh-ord__act"><?php echo $act; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
	</li>
	<?php
}

/* ---------- Alamat ---------- */
function mh_address_titles() {
	return array( 'billing' => __( 'Main address', 'mediheal' ), 'shipping' => __( 'Another recipient', 'mediheal' ) );
}
/** Jenis alamat yang sedang diubah, atau kosong di daftar alamat. */
function mh_address_type() {
	$v = get_query_var( 'edit-address' );
	$v = $v ? wc_edit_address_i18n( sanitize_title( $v ), true ) : '';
	return isset( mh_address_titles()[ $v ] ) ? $v : '';
}
/** Alamat tersimpan, ringkas: nama dan telepon di atas, alamat satu baris. Kosong bila belum diisi. */
function mh_saved_address( $type ) {
	$c = new WC_Customer( get_current_user_id() );
	$g = fn( $k ) => trim( (string) $c->{"get_{$type}_$k"}() );
	if ( '' === $g( 'address_1' ) ) {
		return '';
	}
	$name = trim( $g( 'first_name' ) . ' ' . $g( 'last_name' ) );
	$line = array( $g( 'address_1' ), $g( 'address_2' ), $g( 'city' ), trim( ( WC()->countries->get_states( $g( 'country' ) ?: 'ID' )[ $g( 'state' ) ] ?? $g( 'state' ) ) . ' ' . $g( 'postcode' ) ) );
	return '<address>' . ( $name ? '<b>' . esc_html( $name ) . '</b>' : '' ) . ( $g( 'phone' ) ? '<span>' . esc_html( $g( 'phone' ) ) . '</span>' : '' ) . '<span>' . esc_html( implode( ', ', array_filter( $line ) ) ) . '</span></address>';
}

/* Formulir alamat memakai isian yang sama dengan checkout. */
add_filter( 'woocommerce_address_to_edit', function ( $f, $t ) {
	$name = "{$t}_first_name";
	if ( isset( $f[ $name ] ) ) {
		$f[ $name ]['value'] = trim( ( $f[ $name ]['value'] ?? '' ) . ' ' . ( $f[ "{$t}_last_name" ]['value'] ?? '' ) );
	}
	$f = mh_shape_address( $f, $t );
	if ( isset( $f[ "{$t}_phone" ] ) ) {
		$f[ "{$t}_phone" ] = array_merge( $f[ "{$t}_phone" ], array( 'class' => array( 'form-row-wide' ), 'priority' => 20 ) );
	}
	// Email sudah ada di profil. Hanya tampil bila email pesanan memang berbeda.
	if ( isset( $f['billing_email'] ) ) {
		$f['billing_email']['label'] = __( 'Email for order updates', 'mediheal' );
		$f['billing_email']['class'] = array( 'form-row-wide' );
		if ( wp_get_current_user()->user_email === wc_get_post_data_by_key( 'billing_email', $f['billing_email']['value'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$f['billing_email']['class'][] = 'mh-hide';
		}
	}
	uasort( $f, 'wc_checkout_fields_uasort_comparison' );
	return $f;
}, 100, 2 );

/* ---------- Simpan alamat dan profil ---------- */
function mh_split_name( $name ) {
	$p = explode( ' ', trim( preg_replace( '/\s+/', ' ', (string) $name ) ), 2 );
	return array( $p[0], $p[1] ?? '' );
}

// Sebelum WooCommerce menyimpan (prioritas 10): pecah nama lengkap, lengkapi kolom yang tidak ditampilkan.
// Nonce diperiksa oleh WooCommerce di langkah penyimpanannya.
add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$act = $_POST['action'] ?? '';
	if ( ! is_user_logged_in() || ! is_string( $act ) ) {
		return;
	}
	if ( 'edit_address' === $act ) {
		$t = mh_address_type();
		if ( $t && isset( $_POST[ "{$t}_first_name" ] ) && is_string( $_POST[ "{$t}_first_name" ] ) && ! isset( $_POST[ "{$t}_last_name" ] ) ) {
			list( $_POST[ "{$t}_first_name" ], $_POST[ "{$t}_last_name" ] ) = mh_split_name( $_POST[ "{$t}_first_name" ] );
			$_POST[ "{$t}_company" ] = $_POST[ "{$t}_company" ] ?? wp_slash( ( new WC_Customer( get_current_user_id() ) )->{"get_{$t}_company"}() );
		}
	} elseif ( 'save_account_details' === $act && isset( $_POST['account_first_name'] ) && is_string( $_POST['account_first_name'] ) && ! isset( $_POST['account_last_name'] ) ) {
		$u    = wp_get_current_user();
		$full = trim( preg_replace( '/\s+/', ' ', $_POST['account_first_name'] ) );
		list( $_POST['account_first_name'], $_POST['account_last_name'] ) = mh_split_name( $full );
		// Nama yang tampil di ulasan ikut berubah, kecuali dulu sengaja dibuat berbeda.
		$same = in_array( $u->display_name, array( '', trim( "$u->first_name $u->last_name" ), $u->first_name ), true );
		$_POST['account_display_name'] = $same && '' !== $full ? $full : wp_slash( $u->display_name );
	}
	// phpcs:enable
}, 5 );

add_filter( 'woocommerce_save_account_details_required_fields', function ( $f ) {
	unset( $f['account_display_name'] );
	$f['account_first_name'] = __( 'Full name', 'mediheal' );
	$f['account_email']      = __( 'Email', 'mediheal' );
	return $f;
}, 20 );

/* WooCommerce menyamakan nama depan dan belakang satu per satu, sehingga nama penerima yang berbeda bisa tercampur.
   Nama di alamat utama hanya ikut berubah bila tadinya memang sama dengan nama profil. */
add_action( 'woocommerce_save_account_details_errors', function ( $e, $u ) {
	$old  = get_userdata( $u->ID );
	$c    = new WC_Customer( $u->ID );
	$bill = array( $c->get_billing_first_name(), $c->get_billing_last_name() );
	if ( array( '', '' ) === $bill || array( $old->first_name, $old->last_name ) === $bill ) {
		return;
	}
	add_action( 'woocommerce_save_account_details', function ( $id ) use ( $bill ) {
		$c = new WC_Customer( $id );
		$c->set_billing_first_name( $bill[0] );
		$c->set_billing_last_name( $bill[1] );
		$c->save();
	}, 5 );
}, 10, 2 );

foreach ( array( 'billing', 'shipping' ) as $mh_t ) {
	add_filter( "woocommerce_process_myaccount_field_{$mh_t}_phone", fn( $v ) => preg_replace( '/[\s().-]/', '', (string) $v ) );
}

function mh_phone_ok( $v ) {
	return (bool) preg_match( '/^\+?\d{8,15}$/', preg_replace( '/[\s().-]/', '', (string) $v ) );
}

add_action( 'woocommerce_save_account_details_errors', function ( $e ) {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$tel = trim( sanitize_text_field( wp_unslash( $_POST['mh_tel'] ?? '' ) ) );
	if ( '' !== $tel && ! mh_phone_ok( $tel ) ) {
		$e->add( 'mh_tel', __( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ) );
	}
	if ( ! empty( $_POST['password_1'] ) && strlen( (string) wp_unslash( $_POST['password_1'] ) ) < 8 ) {
		$e->add( 'mh_pass', __( 'The password must have at least 8 characters.', 'mediheal' ) );
	}
	// phpcs:enable
} );
add_action( 'woocommerce_save_account_details', function ( $id ) {
	if ( isset( $_POST['mh_tel'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$c = new WC_Customer( $id );
		$c->set_billing_phone( preg_replace( '/[\s().-]/', '', sanitize_text_field( wp_unslash( $_POST['mh_tel'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$c->save();
	}
} );

add_action( 'woocommerce_after_save_address_validation', function ( $uid, $t ) {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$val  = fn( $k ) => trim( sanitize_text_field( wp_unslash( $_POST[ "{$t}_$k" ] ?? '' ) ) );
	$bad  = array(
		'phone'    => '' !== $val( 'phone' ) && ! mh_phone_ok( $val( 'phone' ) ) ? __( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ) : '',
		'postcode' => '' !== $val( 'postcode' ) && 'ID' === $val( 'country' ) && ! preg_match( '/^\d{5}$/', $val( 'postcode' ) ) ? __( 'The postal code must have 5 digits.', 'mediheal' ) : '',
	);
	// phpcs:enable
	// Pesan bawaan untuk kolom yang sama dibuang supaya satu kesalahan tidak ditulis dua kali.
	$all = wc_get_notices();
	$all['error'] = array_values( array_filter( $all['error'] ?? array(), function ( $n ) use ( $bad, $t ) {
		return ! ( $bad['postcode'] && __( 'Please enter a valid postcode / ZIP.', 'woocommerce' ) === $n['notice'] )
			&& ! ( $bad['phone'] && sprintf( __( '%s is not a valid phone number.', 'woocommerce' ), '<strong>' . __( 'Phone or WhatsApp', 'mediheal' ) . '</strong>' ) === $n['notice'] ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
	} ) );
	wc_set_notices( array_filter( $all ) );
	foreach ( array_filter( $bad ) as $k => $msg ) {
		wc_add_notice( $msg, 'error', array( 'id' => "{$t}_$k" ) );
	}
}, 10, 2 );

// Tandai kolom mana yang dimaksud oleh tiap pesan profil, supaya pesannya muncul di bawah kolom itu.
add_action( 'template_redirect', function () {
	if ( 'save_account_details' !== ( $_POST['action'] ?? '' ) || ! wc_notice_count( 'error' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$map = array(
		__( 'Please provide a valid email address.', 'woocommerce' )    => 'account_email',
		__( 'This email address is already registered.', 'woocommerce' ) => 'account_email',
		__( 'Please fill out all password fields.', 'woocommerce' )     => 'password_1',
		__( 'Please enter your current password.', 'woocommerce' )      => 'password_current',
		__( 'Your current password is incorrect.', 'woocommerce' )      => 'password_current',
		__( 'Please re-enter your password.', 'woocommerce' )           => 'password_2',
		__( 'New passwords do not match.', 'woocommerce' )              => 'password_2',
		__( 'The password must have at least 8 characters.', 'mediheal' ) => 'password_1',
		__( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ) => 'mh_tel',
	);
	$all = wc_get_notices();
	foreach ( $all['error'] as &$n ) {
		if ( empty( $n['data']['id'] ) && isset( $map[ $n['notice'] ] ) ) {
			$n['data'] = array( 'id' => $map[ $n['notice'] ] );
		}
	}
	unset( $n );
	wc_set_notices( $all );
}, 11 );
