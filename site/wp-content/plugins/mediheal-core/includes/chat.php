<?php
/**
 * Chat pembeli dengan apoteker. Satu percakapan per akun pembeli, disimpan di tabel {prefix}mh_chat.
 * Pembeli membuka jendela chat dari tombol mengambang; apoteker membalas di menu Chat admin.
 * Pesan baru diambil berkala lewat admin-ajax (tanpa layanan luar).
 */
defined( 'ABSPATH' ) || exit;

const MH_CHAT_MAX   = 1000; // Panjang satu pesan.
const MH_CHAT_BURST = 20;   // Pesan pembeli per 10 menit.

function mh_chat_table() {
	return $GLOBALS['wpdb']->prefix . 'mh_chat';
}

/* ---------- Tabel ---------- */
add_action( 'init', function () {
	if ( '2' === get_option( 'mh_chat_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . mh_chat_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		by_admin tinyint(1) NOT NULL DEFAULT 0,
		author_id bigint(20) unsigned NOT NULL DEFAULT 0,
		body text NOT NULL,
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		seen tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY thread (user_id,id)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'mh_chat_db', '2', true );
} );

/** Siapa yang boleh membalas chat. */
function mh_chat_staff() {
	return current_user_can( 'manage_woocommerce' );
}

/* ---------- Data ---------- */
function mh_chat_add( $user_id, $body, $by_admin, $order_id = 0 ) {
	global $wpdb;
	$wpdb->insert( mh_chat_table(), array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		'user_id'   => $user_id,
		'by_admin'  => $by_admin ? 1 : 0,
		'author_id' => get_current_user_id(),
		'body'      => $body,
		'order_id'  => $order_id,
		'created'   => current_time( 'mysql', true ),
	) );
	return (int) $wpdb->insert_id;
}

function mh_chat_rows( $user_id, $after = 0, $limit = 200 ) {
	global $wpdb;
	$t = mh_chat_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d AND id > %d ORDER BY id DESC LIMIT %d", $user_id, $after, $limit ) );
	return array_reverse( (array) $rows );
}

/** Tandai pesan dari pihak lain sudah dibaca. $by_admin: pesan apoteker (dibaca pembeli) atau pesan pembeli (dibaca apoteker). */
function mh_chat_seen( $user_id, $by_admin ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->update( mh_chat_table(), array( 'seen' => 1 ), array( 'user_id' => $user_id, 'by_admin' => $by_admin ? 1 : 0, 'seen' => 0 ) );
}

function mh_chat_unread( $user_id ) {
	global $wpdb;
	$t = mh_chat_table();
	return $user_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND by_admin = 1 AND seen = 0", $user_id ) ) : 0; // phpcs:ignore WordPress.DB
}

function mh_chat_unread_staff() {
	global $wpdb;
	$t = mh_chat_table();
	return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE by_admin = 0 AND seen = 0" ); // phpcs:ignore WordPress.DB
}

/** Pesanan yang boleh dilampirkan: milik pembeli itu sendiri. */
function mh_chat_order( $order_id, $user_id ) {
	$o = $order_id ? wc_get_order( $order_id ) : false;
	return $o && ! $o instanceof WC_Order_Refund && (int) $o->get_customer_id() === (int) $user_id ? $o : false;
}

/** Satu pesan dalam bentuk yang dikirim ke browser. */
function mh_chat_json( $r, $staff = false ) {
	$out   = array(
		'id'    => (int) $r->id,
		'admin' => (bool) $r->by_admin,
		'text'  => $r->body,
		'ts'    => strtotime( $r->created . ' UTC' ),
		'seen'  => (bool) $r->seen,
	);
	$o = $r->order_id ? wc_get_order( $r->order_id ) : false;
	if ( $o && ! $o instanceof WC_Order_Refund ) {
		$out['order'] = array(
			/* translators: %s: order number */
			'no'     => sprintf( __( 'Order #%s', 'mediheal' ), $o->get_order_number() ),
			'status' => wc_get_order_status_name( $o->get_status() ),
			'total'  => wp_strip_all_tags( wc_price( $o->get_total(), array( 'currency' => $o->get_currency() ) ) ),
			'url'    => $staff ? $o->get_edit_order_url() : $o->get_view_order_url(),
		);
	}
	return $out;
}

/* ---------- Pembeli ---------- */
function mh_chat_ajax() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'login' => 1 ), 401 );
	}
	check_ajax_referer( 'mediheal', 'nonce' );
	$uid = get_current_user_id();
	$op  = sanitize_key( wp_unslash( $_POST['op'] ?? 'get' ) );
	if ( 'send' === $op ) {
		$body = trim( preg_replace( "/\n{3,}/", "\n\n", sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) ) );
		$oid  = absint( $_POST['order'] ?? 0 );
		$o    = mh_chat_order( $oid, $uid );
		if ( '' === $body && ! $o ) {
			wp_send_json_error( array( 'msg' => __( 'Write a message first.', 'mediheal' ) ), 400 );
		}
		if ( mb_strlen( $body ) > MH_CHAT_MAX ) {
			/* translators: %d: maximum number of characters */
			wp_send_json_error( array( 'msg' => sprintf( __( 'Messages can be up to %d characters.', 'mediheal' ), MH_CHAT_MAX ) ), 400 );
		}
		$key  = 'mh_chat_' . $uid;
		$sent = (int) get_transient( $key );
		if ( $sent >= MH_CHAT_BURST ) {
			wp_send_json_error( array( 'msg' => __( 'You are sending messages too quickly. Wait a few minutes, then try again.', 'mediheal' ) ), 429 );
		}
		set_transient( $key, $sent + 1, 10 * MINUTE_IN_SECONDS );
		mh_chat_add( $uid, $body, false, $o ? $o->get_id() : 0 );
	}
	if ( ! empty( $_POST['open'] ) ) {
		mh_chat_seen( $uid, true );
	}
	$after = absint( $_POST['after'] ?? 0 );
	wp_send_json_success( array(
		'items'  => array_map( 'mh_chat_json', mh_chat_rows( $uid, $after ) ),
		'unread' => mh_chat_unread( $uid ),
		// Pesan sendiri yang sudah dibaca apoteker, supaya tanda centangnya ikut berubah.
		'seen'   => (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( 'SELECT MAX(id) FROM ' . mh_chat_table() . ' WHERE user_id = %d AND by_admin = 0 AND seen = 1', $uid ) ), // phpcs:ignore WordPress.DB
	) );
}
add_action( 'wp_ajax_mh_chat', 'mh_chat_ajax' );
add_action( 'wp_ajax_nopriv_mh_chat', 'mh_chat_ajax' );

/** Pesanan terakhir pembeli untuk pilihan "Lampirkan pesanan". */
function mh_chat_orders( $uid ) {
	$out = array();
	foreach ( wc_get_orders( array( 'customer_id' => $uid, 'limit' => 6, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ) ) ) as $o ) {
		$out[] = array(
			'id'    => $o->get_id(),
			/* translators: 1: order number, 2: order status */
			'label' => sprintf( __( '#%1$s · %2$s', 'mediheal' ), $o->get_order_number(), wc_get_order_status_name( $o->get_status() ) ),
		);
	}
	return $out;
}

/** Jam buka singkat untuk kepala jendela chat. */
function mh_chat_hours() {
	$h = trim( (string) get_theme_mod( 'mh_hours' ) );
	return $h ? preg_replace( '/\s*\n\s*/', ' · ', $h ) : '';
}

add_action( 'wp_footer', function () {
	if ( is_admin() || is_checkout() && ! is_wc_endpoint_url() ) {
		return; // Checkout dibiarkan bersih supaya tidak menutupi tombol bayar.
	}
	$uid   = get_current_user_id();
	$user  = $uid ? wp_get_current_user() : null;
	$hours = mh_chat_hours();
	$acc   = wc_get_page_permalink( 'myaccount' );
	$back  = rawurlencode( home_url( strtok( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '#' ) ) . '#chat' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$prod  = is_product() ? wc_get_product( get_queried_object_id() ) : null;
	$unread = mh_chat_unread( $uid );
	// phpcs:disable WordPress.Security.EscapeOutput
	?>
	<div class="mh-chat" data-mh-chat-root<?php echo $uid ? ' data-user' : ''; ?>>
		<button type="button" class="mh-chat__fab" aria-expanded="false" aria-controls="mh-chat-panel" data-mh-chat-toggle>
			<?php echo mh_icon( 'chat' ); ?><span class="mh-chat__fab-txt"><?php esc_html_e( 'Chat pharmacist', 'mediheal' ); ?></span>
			<span class="mh-chat__badge"<?php echo $unread ? '' : ' hidden'; ?>><?php echo (int) $unread; ?></span>
		</button>
		<section class="mh-chat__panel" id="mh-chat-panel" role="dialog" aria-modal="false" aria-labelledby="mh-chat-title" hidden>
			<header class="mh-chat__head">
				<span class="mh-chat__ava"><?php echo mh_icon( 'rx' ); ?></span>
				<div>
					<h2 id="mh-chat-title"><?php esc_html_e( 'MediHeal pharmacist', 'mediheal' ); ?></h2>
					<p><?php echo esc_html( $hours ? sprintf( /* translators: %s: opening hours */ __( 'Replies during opening hours: %s', 'mediheal' ), $hours ) : __( 'We reply as soon as we can.', 'mediheal' ) ); ?></p>
				</div>
				<button type="button" class="mh-chat__x" data-mh-chat-toggle aria-label="<?php esc_attr_e( 'Close chat', 'mediheal' ); ?>"><?php echo mh_icon( 'close' ); ?></button>
			</header>
			<?php if ( ! $uid ) : ?>
				<div class="mh-chat__guest">
					<span class="mh-chat__guest-ico"><?php echo mh_icon( 'chat' ); ?></span>
					<h3><?php esc_html_e( 'Sign in to chat with a pharmacist', 'mediheal' ); ?></h3>
					<p><?php esc_html_e( 'Your conversation is saved in your account, so you can read the reply later from any device.', 'mediheal' ); ?></p>
					<a class="mh-btn mh-btn--green" href="<?php echo esc_url( add_query_arg( 'redirect_to', $back, $acc ) ); ?>"><?php esc_html_e( 'Sign in or create an account', 'mediheal' ); ?></a>
					<a class="mh-chat__alt" href="<?php echo esc_url( mh_page_url( 'kontak' ) . '#kirim-pesan' ); ?>"><?php esc_html_e( 'Or send a message without an account', 'mediheal' ); ?></a>
				</div>
			<?php else : ?>
				<div class="mh-chat__log" aria-live="polite" aria-relevant="additions" tabindex="0" aria-label="<?php esc_attr_e( 'Conversation', 'mediheal' ); ?>">
					<div class="mh-chat__hello">
						<p class="mh-chat__msg mh-chat__msg--them"><span class="mh-chat__bubble"><?php
							/* translators: %s: customer first name */
							echo esc_html( sprintf( __( 'Hello %s! Ask us about medicines, dosage, stock, prescriptions or your order.', 'mediheal' ), $user->first_name ? $user->first_name : $user->display_name ) );
						?></span></p>
						<div class="mh-chat__quick" data-mh-chat-quick>
							<?php
							$quick = array(
								__( 'Is this product in stock?', 'mediheal' ),
								__( 'How should I take this medicine?', 'mediheal' ),
								__( 'Where is my order?', 'mediheal' ),
								__( 'Do I need a prescription?', 'mediheal' ),
							);
							if ( $prod ) {
								/* translators: %s: product name */
								array_unshift( $quick, sprintf( __( 'I have a question about %s', 'mediheal' ), $prod->get_name() ) );
							}
							foreach ( $quick as $q ) {
								echo '<button type="button">' . esc_html( $q ) . '</button>';
							}
							?>
						</div>
					</div>
				</div>
				<form class="mh-chat__form" data-mh-chat-form novalidate>
					<div class="mh-chat__att" hidden><?php echo mh_icon( 'basket' ); ?><span></span><button type="button" aria-label="<?php esc_attr_e( 'Remove order', 'mediheal' ); ?>"><?php echo mh_icon( 'close' ); ?></button></div>
					<p class="mh-chat__err" role="alert" hidden></p>
					<div class="mh-chat__row">
						<?php $orders = mh_chat_orders( $uid ); if ( $orders ) : ?>
							<label class="mh-chat__pick" title="<?php esc_attr_e( 'Attach an order', 'mediheal' ); ?>">
								<?php echo mh_icon( 'basket' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Attach an order', 'mediheal' ); ?></span>
								<select name="order">
									<option value=""><?php esc_html_e( 'Attach an order', 'mediheal' ); ?></option>
									<?php foreach ( $orders as $o ) : ?><option value="<?php echo (int) $o['id']; ?>"><?php echo esc_html( $o['label'] ); ?></option><?php endforeach; ?>
								</select>
							</label>
						<?php endif; ?>
						<label class="screen-reader-text" for="mh-chat-text"><?php esc_html_e( 'Message', 'mediheal' ); ?></label>
						<textarea id="mh-chat-text" name="text" rows="1" maxlength="<?php echo (int) MH_CHAT_MAX; ?>" placeholder="<?php esc_attr_e( 'Write a message…', 'mediheal' ); ?>"></textarea>
						<button type="submit" class="mh-chat__send" aria-label="<?php esc_attr_e( 'Send', 'mediheal' ); ?>"><?php echo mh_icon( 'send' ); ?></button>
					</div>
					<p class="mh-chat__note"><?php esc_html_e( 'In an emergency call 119. Do not share your password or OTP code.', 'mediheal' ); ?></p>
				</form>
			<?php endif; ?>
		</section>
	</div>
	<?php
	// phpcs:enable
} );

/** Setelah masuk atau mendaftar dari jendela chat, kembali ke halaman tadi dengan chat terbuka. */
function mh_chat_back_field() {
	$to = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $to ) {
		echo '<input type="hidden" name="redirect" value="' . esc_url( $to ) . '">';
	}
}
add_action( 'woocommerce_login_form_end', 'mh_chat_back_field' );
add_action( 'woocommerce_register_form_end', 'mh_chat_back_field' );

/** Data untuk chat.js. */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'mediheal-chat', MH_CORE_URL . 'assets/chat.js', array(), mh_asset_ver( 'assets/chat.js' ), array( 'in_footer' => true ) );
	wp_localize_script( 'mediheal-chat', 'mhChat', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'mediheal' ),
		'i18n'  => array(
			'today'     => __( 'Today', 'mediheal' ),
			'yesterday' => __( 'Yesterday', 'mediheal' ),
			'sent'      => __( 'Sent', 'mediheal' ),
			'read'      => __( 'Read', 'mediheal' ),
			'failed'    => __( 'Not sent. Check your connection and try again.', 'mediheal' ),
			'pharm'     => __( 'Pharmacist', 'mediheal' ),
			'unread'    => __( 'New message from the pharmacist', 'mediheal' ),
		),
	) );
} );

/** Tombol "Tanya soal pesanan ini" di detail pesanan. */
function mh_chat_order_button( $order ) {
	if ( ! is_user_logged_in() || (int) $order->get_customer_id() !== get_current_user_id() ) {
		return '';
	}
	return '<button type="button" class="mh-btn mh-btn--green mh-chat-ask" data-mh-chat-open data-order="' . (int) $order->get_id() . '">' . mh_icon( 'chat' ) . esc_html__( 'Chat about this order', 'mediheal' ) . '</button>';
}

/* ---------- Admin ---------- */
add_action( 'admin_menu', function () {
	$n = mh_chat_unread_staff();
	add_menu_page(
		__( 'Chat', 'mediheal' ),
		__( 'Chat', 'mediheal' ) . ( $n ? ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>' : '' ),
		'manage_woocommerce',
		'mh-chat',
		'mh_chat_admin_page',
		'dashicons-format-chat',
		'55.4'
	);
} );

function mh_chat_admin_page() {
	// phpcs:disable WordPress.Security.EscapeOutput
	?>
	<div class="wrap mh-ac" data-mh-admin-chat data-user="<?php echo absint( $_GET['user'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification ?>">
		<h1><?php esc_html_e( 'Chat with buyers', 'mediheal' ); ?></h1>
		<div class="mh-ac__box">
			<aside class="mh-ac__side">
				<label class="screen-reader-text" for="mh-ac-q"><?php esc_html_e( 'Search buyers', 'mediheal' ); ?></label>
				<input type="search" id="mh-ac-q" placeholder="<?php esc_attr_e( 'Search name or email', 'mediheal' ); ?>">
				<ul class="mh-ac__list" aria-label="<?php esc_attr_e( 'Conversations', 'mediheal' ); ?>"></ul>
				<p class="mh-ac__none" hidden><?php esc_html_e( 'No conversations yet. Buyers start a chat from the button at the bottom right of the shop.', 'mediheal' ); ?></p>
			</aside>
			<section class="mh-ac__main">
				<div class="mh-ac__empty"><?php esc_html_e( 'Choose a conversation on the left.', 'mediheal' ); ?></div>
				<header class="mh-ac__head" hidden><div><strong></strong><span></span></div><a class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Orders from this buyer', 'mediheal' ); ?></a></header>
				<div class="mh-ac__log" hidden></div>
				<form class="mh-ac__form" hidden>
					<label class="screen-reader-text" for="mh-ac-text"><?php esc_html_e( 'Reply', 'mediheal' ); ?></label>
					<textarea id="mh-ac-text" rows="3" maxlength="<?php echo (int) MH_CHAT_MAX; ?>" placeholder="<?php esc_attr_e( 'Write a reply. Enter sends, Shift+Enter adds a new line.', 'mediheal' ); ?>"></textarea>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'mediheal' ); ?></button>
				</form>
			</section>
		</div>
	</div>
	<?php
	// phpcs:enable
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_mh-chat' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'mediheal-chat-admin', MH_CORE_URL . 'assets/chat-admin.css', array(), mh_asset_ver( 'assets/chat-admin.css' ) );
	wp_enqueue_script( 'mediheal-chat-admin', MH_CORE_URL . 'assets/chat-admin.js', array(), mh_asset_ver( 'assets/chat-admin.js' ), array( 'in_footer' => true ) );
	wp_localize_script( 'mediheal-chat-admin', 'mhChat', array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'mh_chat_admin' ),
		'orders' => admin_url( 'admin.php?page=wc-orders&_customer_user=' ),
		'i18n'   => array(
			'today'     => __( 'Today', 'mediheal' ),
			'yesterday' => __( 'Yesterday', 'mediheal' ),
			'you'       => __( 'You', 'mediheal' ),
			'order'     => __( 'Attached order', 'mediheal' ),
			'failed'    => __( 'Not sent. Check your connection and try again.', 'mediheal' ),
			'read'      => __( 'Read by the buyer', 'mediheal' ),
		),
	) );
} );

function mh_chat_admin_ajax() {
	check_ajax_referer( 'mh_chat_admin', 'nonce' );
	if ( ! mh_chat_staff() ) {
		wp_send_json_error( null, 403 );
	}
	global $wpdb;
	$t   = mh_chat_table();
	$uid = absint( $_POST['user'] ?? 0 );
	if ( $uid && 'send' === sanitize_key( wp_unslash( $_POST['op'] ?? '' ) ) ) {
		$body = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
		if ( '' === $body || mb_strlen( $body ) > MH_CHAT_MAX || ! get_userdata( $uid ) ) {
			wp_send_json_error( null, 400 );
		}
		mh_chat_add( $uid, $body, true );
	}
	$out = array();
	if ( $uid ) {
		mh_chat_seen( $uid, false );
		$u           = get_userdata( $uid );
		$out['user'] = $u ? array( 'id' => $uid, 'name' => $u->display_name, 'email' => $u->user_email ) : null;
		$out['items'] = array_map( fn( $r ) => mh_chat_json( $r, true ), mh_chat_rows( $uid, absint( $_POST['after'] ?? 0 ) ) );
		$out['seen']  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $t WHERE user_id = %d AND by_admin = 1 AND seen = 1", $uid ) ); // phpcs:ignore WordPress.DB
	}
	// Daftar percakapan: yang terbaru di atas.
	// phpcs:ignore WordPress.DB
	$threads = $wpdb->get_results( "SELECT user_id, MAX(id) AS last, SUM(by_admin = 0 AND seen = 0) AS unread FROM $t GROUP BY user_id ORDER BY last DESC LIMIT 200" );
	$last    = $threads ? $wpdb->get_results( 'SELECT id, body, by_admin, order_id, created FROM ' . $t . ' WHERE id IN (' . implode( ',', array_map( 'intval', wp_list_pluck( $threads, 'last' ) ) ) . ')', OBJECT_K ) : array(); // phpcs:ignore WordPress.DB
	$out['threads'] = array();
	foreach ( $threads as $th ) {
		$u = get_userdata( $th->user_id );
		$l = $last[ $th->last ] ?? null;
		if ( ! $u || ! $l ) {
			continue;
		}
		$out['threads'][] = array(
			'id'     => (int) $th->user_id,
			'name'   => $u->display_name,
			'email'  => $u->user_email,
			'text'   => '' !== $l->body ? $l->body : __( 'Attached order', 'mediheal' ),
			'admin'  => (bool) $l->by_admin,
			'ts'     => strtotime( $l->created . ' UTC' ),
			'unread' => (int) $th->unread,
		);
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_mh_chat_admin', 'mh_chat_admin_ajax' );

/* ---------- Data pribadi ---------- */
add_action( 'delete_user', function ( $uid ) {
	$GLOBALS['wpdb']->delete( mh_chat_table(), array( 'user_id' => $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
} );

add_filter( 'wp_privacy_personal_data_exporters', function ( $ex ) {
	$ex['mediheal-chat'] = array(
		'exporter_friendly_name' => __( 'Chat with pharmacist', 'mediheal' ),
		'callback'               => function ( $email ) {
			$u    = get_user_by( 'email', $email );
			$data = array();
			foreach ( $u ? mh_chat_rows( $u->ID, 0, 5000 ) : array() as $r ) {
				$data[] = array(
					'group_id'    => 'mediheal-chat',
					'group_label' => __( 'Chat with pharmacist', 'mediheal' ),
					'item_id'     => 'mh-chat-' . $r->id,
					'data'        => array(
						array( 'name' => __( 'Time', 'mediheal' ), 'value' => get_date_from_gmt( $r->created ) ),
						array( 'name' => __( 'From', 'mediheal' ), 'value' => $r->by_admin ? __( 'Pharmacist', 'mediheal' ) : __( 'You', 'mediheal' ) ),
						array( 'name' => __( 'Message', 'mediheal' ), 'value' => $r->body ),
					),
				);
			}
			return array( 'data' => $data, 'done' => true );
		},
	);
	return $ex;
} );

add_filter( 'wp_privacy_personal_data_erasers', function ( $er ) {
	$er['mediheal-chat'] = array(
		'eraser_friendly_name' => __( 'Chat with pharmacist', 'mediheal' ),
		'callback'             => function ( $email ) {
			$u = get_user_by( 'email', $email );
			$n = $u ? (int) $GLOBALS['wpdb']->delete( mh_chat_table(), array( 'user_id' => $u->ID ) ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $er;
} );
