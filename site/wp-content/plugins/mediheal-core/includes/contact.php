<?php
/**
 * Halaman kontak: formulir "Kirim pesan" yang disimpan di admin (menu Pesan masuk),
 * jadi pembeli tetap bisa menghubungi apotek walau email dan WhatsApp toko belum diisi.
 */
defined( 'ABSPATH' ) || exit;

function mh_msg_topics() {
	return array(
		'order'   => array( __( 'An order', 'mediheal' ), __( 'Status, tracking number and delivery are in Track order.', 'mediheal' ), mh_track_url(), __( 'Track order', 'mediheal' ) ),
		'rx'      => array( __( 'Medicine or prescription', 'mediheal' ), __( 'Need a prescription medicine? Send the prescription photo first.', 'mediheal' ), mh_page_url( 'upload-prescription' ), __( 'Upload prescription', 'mediheal' ) ),
		'return'  => array( __( 'Return or refund', 'mediheal' ), __( 'Check the conditions and deadlines before you send.', 'mediheal' ), mh_page_url( 'pengembalian' ), __( 'Read the returns policy', 'mediheal' ) ),
		'payment' => array( __( 'Payment', 'mediheal' ), __( 'Payment methods and deadlines are explained in Help.', 'mediheal' ), mh_page_url( 'bantuan' ), __( 'Open Help', 'mediheal' ) ),
		'privacy' => array( __( 'Personal data', 'mediheal' ), __( 'Ask for a copy, a correction or deletion of your data. We may check your identity first.', 'mediheal' ), mh_page_url( 'kebijakan-privasi' ), __( 'Read the privacy policy', 'mediheal' ) ),
		'other'   => array( __( 'Something else', 'mediheal' ), '', '', '' ),
	);
}

function mh_msg_states() {
	return array(
		'new'  => __( 'New', 'mediheal' ),
		'done' => __( 'Answered', 'mediheal' ),
	);
}

/** Nomor WhatsApp dalam format 62…, atau kosong bila bukan nomor HP Indonesia. */
function mh_wa_number( $phone ) {
	return preg_match( '/^(?:62|0)?(8\d{7,12})$/', preg_replace( '/\D/', '', (string) $phone ), $x ) ? '62' . $x[1] : '';
}

/** Kanal kontak dari Tampilan > Sesuaikan > Data apotek. */
function mh_contact_channels() {
	$v   = fn( $k ) => trim( (string) get_theme_mod( $k ) );
	$out = array();
	if ( $v( 'mh_phone' ) ) {
		$d  = preg_replace( '/\D/', '', $v( 'mh_phone' ) );
		$wa = mh_wa_number( $d );
		// Nomor HP: satu baris dengan tombol WhatsApp dan tombol telepon.
		$out[] = $wa
			? array( 'phone', __( 'WhatsApp or phone', 'mediheal' ), $v( 'mh_phone' ), "https://wa.me/$wa?text=" . rawurlencode( __( 'Hello MediHeal, I have a question.', 'mediheal' ) ), __( 'Chat', 'mediheal' ), 'tel:' . $d )
			: array( 'phone', __( 'Phone', 'mediheal' ), $v( 'mh_phone' ), 'tel:' . $d, __( 'Call', 'mediheal' ) );
	}
	if ( is_email( $v( 'mh_email' ) ) ) {
		$out[] = array( 'mail', __( 'Email', 'mediheal' ), $v( 'mh_email' ), 'mailto:' . $v( 'mh_email' ), __( 'Write', 'mediheal' ) );
	}
	if ( $v( 'mh_address' ) ) {
		$out[] = array( 'pin', __( 'Address', 'mediheal' ), $v( 'mh_address' ), 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( preg_replace( '/\s+/', ' ', $v( 'mh_address' ) ) ), __( 'Map', 'mediheal' ) );
	}
	if ( $v( 'mh_hours' ) ) {
		$out[] = array( 'clock', __( 'Opening hours', 'mediheal' ), $v( 'mh_hours' ), '', '' );
	}
	return $out;
}

/* ---------- Simpan pesan ---------- */
function mh_msg_submit() {
	$js   = ! empty( $_POST['js'] );
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ?? '' ) ), home_url( '/' ) );
	$go   = function ( $state, $err = array(), $id = 0 ) use ( $js, $back ) {
		if ( $js ) {
			'ok' === $state ? wp_send_json_success( array( 'id' => $id ) ) : wp_send_json_error( array( 'state' => $state, 'fields' => $err ) );
		}
		wp_safe_redirect( add_query_arg( array_filter( array( 'pesan' => $state, 'no' => $id ) ), $back ) . '#kirim-pesan' );
		exit;
	};
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mh_msg_nonce'] ?? '' ) ), 'mh_message' ) ) {
		$go( 'expired' );
	}
	if ( ! empty( $_POST['msg_url'] ) ) { // Isian jebakan untuk robot.
		$go( 'ok' );
	}
	$topics = mh_msg_topics();
	$topic  = sanitize_key( wp_unslash( $_POST['msg_topic'] ?? '' ) );
	$name   = sanitize_text_field( wp_unslash( $_POST['msg_name'] ?? '' ) );
	$email  = sanitize_email( wp_unslash( $_POST['msg_email'] ?? '' ) );
	$phone  = sanitize_text_field( wp_unslash( $_POST['msg_phone'] ?? '' ) );
	$text   = trim( sanitize_textarea_field( wp_unslash( $_POST['msg_text'] ?? '' ) ) );
	$err    = array();
	if ( ! isset( $topics[ $topic ] ) ) {
		$err['msg_topic'] = __( 'Choose what your message is about.', 'mediheal' );
	}
	if ( '' === $name ) {
		$err['msg_name'] = __( 'Enter your name.', 'mediheal' );
	}
	if ( ! is_email( $email ) ) {
		$err['msg_email'] = __( 'Enter a valid email address, for example nama@email.com.', 'mediheal' );
	}
	if ( '' !== $phone && ! preg_match( '/^\+?[\d\s().-]{8,20}$/', $phone ) ) {
		$err['msg_phone'] = __( 'Enter a valid phone number, for example 081234567890.', 'mediheal' );
	}
	if ( mb_strlen( $text ) < 10 ) {
		$err['msg_text'] = __( 'Write your message, at least 10 characters.', 'mediheal' );
	} elseif ( mb_strlen( $text ) > 3000 ) {
		$err['msg_text'] = __( 'Your message is too long. Keep it under 3,000 characters.', 'mediheal' );
	}
	if ( empty( $_POST['msg_consent'] ) ) {
		$err['msg_consent'] = __( 'Tick this box so we can use your details to answer you.', 'mediheal' );
	}
	if ( $err ) {
		$go( 'fields', $err );
	}
	$key  = 'mh_msg_' . md5( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) {
		$go( 'limit' );
	}
	// Pesanan dari daftar hanya diterima bila memang milik akun ini; dari tamu disimpan sebagai teks.
	$order = '';
	$raw   = sanitize_text_field( wp_unslash( $_POST['msg_order'] ?? '' ) );
	if ( is_user_logged_in() && ctype_digit( $raw ) ) {
		$o     = wc_get_order( (int) $raw );
		$order = $o && $o->get_customer_id() === get_current_user_id() ? $o->get_id() : '';
	} elseif ( ! is_user_logged_in() ) {
		$order = substr( preg_replace( '/\D/', '', $raw ), 0, 12 );
	}
	$id = wp_insert_post( array(
		'post_type'    => 'mh_message',
		'post_status'  => 'publish',
		'post_title'   => wp_trim_words( $text, 10, '…' ),
		'post_content' => $text,
		'meta_input'   => array(
			'_msg_topic'    => $topic,
			'_msg_name'     => $name,
			'_msg_email'    => $email,
			'_msg_phone'    => $phone,
			'_msg_order'    => $order,
			'_msg_customer' => get_current_user_id(),
			'_msg_state'    => 'new',
		),
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		$go( 'error' );
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );
	// Email ke apotek hanya berisi tautan; isi pesan bisa memuat data kesehatan.
	wp_mail( get_option( 'admin_email' ), __( 'New message from the contact page', 'mediheal' ), admin_url( "post.php?post=$id&action=edit" ) );
	$go( 'ok', array(), $id );
}
add_action( 'admin_post_mh_message', 'mh_msg_submit' );
add_action( 'admin_post_nopriv_mh_message', 'mh_msg_submit' );

/* ---------- Formulir ---------- */
function mh_msg_form() {
	$state  = sanitize_key( wp_unslash( $_GET['pesan'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$topics = mh_msg_topics();
	$pick   = sanitize_key( wp_unslash( $_GET['topik'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$want   = absint( $_GET['pesanan'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$u      = wp_get_current_user();
	$orders = $u->ID ? wc_get_orders( array( 'customer_id' => $u->ID, 'limit' => 10, 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
	$msgs   = array(
		'fields'  => __( 'Some details need fixing. They are marked in red below.', 'mediheal' ),
		'limit'   => __( 'You have sent several messages in a short time. Please try again in an hour, or contact us directly.', 'mediheal' ),
		'expired' => __( 'This page was open too long. Please send your message again.', 'mediheal' ),
		'error'   => __( 'Your message could not be saved. Please try again.', 'mediheal' ),
		'offline' => __( 'No internet connection. Your message is still here, so you can send it again.', 'mediheal' ),
	);
	ob_start();
	?>
	<section class="mh-cx__form" id="kirim-pesan" aria-labelledby="mh-cx-form-h">
		<div class="mh-cx__done" data-mh-msg-done<?php echo 'ok' === $state ? '' : ' hidden'; ?> tabindex="-1">
			<?php echo mh_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h2><?php esc_html_e( 'Message sent', 'mediheal' ); ?></h2>
			<p><?php /* translators: %s: message number */ echo wp_kses( sprintf( __( 'Your message number is %s. We reply by email, or by WhatsApp if you gave a number.', 'mediheal' ), '<b data-mh-msg-no>#' . absint( $_GET['no'] ?? 0 ) . '</b>' ), array( 'b' => array( 'data-mh-msg-no' => array() ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p>
			<div class="mh-cx__done-act">
				<a class="mh-btn mh-btn--line" href="<?php echo esc_url( remove_query_arg( array( 'pesan', 'no' ) ) . '#kirim-pesan' ); ?>" data-mh-msg-again><?php esc_html_e( 'Send another message', 'mediheal' ); ?></a>
				<a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'mediheal' ); ?></a>
			</div>
		</div>
		<form class="mh-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-mh-msg="<?php echo esc_attr( wp_json_encode( $msgs + array( 'sending' => __( 'Sending…', 'mediheal' ) ) ) ); ?>"<?php echo 'ok' === $state ? ' hidden' : ''; ?> novalidate>
			<h2 id="mh-cx-form-h"><?php esc_html_e( 'Send us a message', 'mediheal' ); ?></h2>
			<input type="hidden" name="action" value="mh_message">
			<input type="hidden" name="back" value="<?php echo esc_url( get_permalink() ); ?>">
			<?php wp_nonce_field( 'mh_message', 'mh_msg_nonce', false ); ?>
			<div class="mh-alert" role="alert" data-mh-msg-alert<?php echo isset( $msgs[ $state ] ) ? '' : ' hidden'; ?>><?php echo isset( $msgs[ $state ] ) ? esc_html( $msgs[ $state ] ) : ''; ?></div>

			<fieldset class="mh-cx__topics" data-mh-msg-field="msg_topic">
				<legend><?php esc_html_e( 'What is it about?', 'mediheal' ); ?></legend>
				<div>
					<?php foreach ( $topics as $k => $t ) : ?>
					<label><input type="radio" name="msg_topic" value="<?php echo esc_attr( $k ); ?>" required<?php checked( $pick, $k ); ?> data-hint="<?php echo esc_attr( $t[1] ); ?>" data-link="<?php echo esc_url( $t[2] ); ?>" data-link-text="<?php echo esc_attr( $t[3] ); ?>"><span><?php echo esc_html( $t[0] ); ?></span></label>
					<?php endforeach; ?>
				</div>
				<p class="mh-cx__hint" data-mh-msg-hint aria-live="polite" hidden><?php echo mh_icon( 'help' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span></span></p>
			</fieldset>

			<?php if ( $orders ) : ?>
			<div data-mh-msg-field="msg_order"><label for="msg_order"><?php esc_html_e( 'Related order', 'mediheal' ); ?> <em><?php esc_html_e( '(optional)', 'mediheal' ); ?></em></label>
				<select id="msg_order" name="msg_order">
					<option value=""><?php esc_html_e( 'Not about an order', 'mediheal' ); ?></option>
					<?php foreach ( $orders as $o ) : ?>
					<option value="<?php echo (int) $o->get_id(); ?>"<?php selected( $want, $o->get_id() ); ?>><?php echo esc_html( '#' . $o->get_order_number() . ' · ' . wc_format_datetime( $o->get_date_created() ) . ' · ' . wp_strip_all_tags( wc_price( $o->get_total() ) ) . ' · ' . wc_get_order_status_name( $o->get_status() ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<?php elseif ( ! $u->ID ) : ?>
			<div data-mh-msg-field="msg_order"><label for="msg_order"><?php esc_html_e( 'Order number', 'mediheal' ); ?> <em><?php esc_html_e( '(if any)', 'mediheal' ); ?></em></label><input type="text" id="msg_order" name="msg_order" inputmode="numeric" autocomplete="off" placeholder="<?php esc_attr_e( 'For example 1024', 'mediheal' ); ?>" value="<?php echo $want ? (int) $want : ''; ?>"></div>
			<?php endif; ?>

			<div class="mh-form__row">
				<div data-mh-msg-field="msg_name"><label for="msg_name"><?php esc_html_e( 'Your name', 'mediheal' ); ?></label><input type="text" id="msg_name" name="msg_name" autocomplete="name" required value="<?php echo esc_attr( trim( "$u->first_name $u->last_name" ) ?: ( $u->ID ? $u->display_name : '' ) ); ?>"></div>
				<div data-mh-msg-field="msg_email"><label for="msg_email"><?php esc_html_e( 'Email', 'mediheal' ); ?></label><input type="email" id="msg_email" name="msg_email" autocomplete="email" required value="<?php echo esc_attr( $u->user_email ); ?>" placeholder="nama@email.com"></div>
			</div>
			<div data-mh-msg-field="msg_phone"><label for="msg_phone"><?php esc_html_e( 'WhatsApp number', 'mediheal' ); ?> <em><?php esc_html_e( '(optional)', 'mediheal' ); ?></em></label><input type="tel" id="msg_phone" name="msg_phone" autocomplete="tel" inputmode="tel" placeholder="081234567890" value="<?php echo esc_attr( $u->ID ? get_user_meta( $u->ID, 'billing_phone', true ) : '' ); ?>" aria-describedby="msg_phone_note"><small id="msg_phone_note"><?php esc_html_e( 'Fill this in if you would rather get a reply on WhatsApp.', 'mediheal' ); ?></small></div>
			<div data-mh-msg-field="msg_text"><label for="msg_text"><?php esc_html_e( 'Message', 'mediheal' ); ?></label><textarea id="msg_text" name="msg_text" rows="5" required minlength="10" maxlength="3000" placeholder="<?php esc_attr_e( 'Tell us what happened or what you need. The more detail, the faster we can help.', 'mediheal' ); ?>"></textarea></div>
			<div data-mh-msg-field="msg_consent"><label class="mh-check"><input type="checkbox" name="msg_consent" id="msg_consent" value="1" required><span><?php esc_html_e( 'I agree that MediHeal may use these details to answer my message.', 'mediheal' ); ?><?php if ( get_privacy_policy_url() ) : ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank"><?php esc_html_e( 'Read our privacy policy', 'mediheal' ); ?></a><?php endif; ?></span></label></div>
			<p class="mh-hp" aria-hidden="true"><label>Website<input type="text" name="msg_url" tabindex="-1" autocomplete="off"></label></p>
			<button class="mh-btn mh-btn--green mh-cx__send" type="submit"><?php echo mh_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Send message', 'mediheal' ); ?></span></button>
		</form>
	</section>
	<?php
	return ob_get_clean();
}

/* ---------- Admin: menu Pesan masuk ---------- */
add_action( 'init', function () {
	$cap = 'manage_woocommerce';
	register_post_type( 'mh_message', array(
		'labels'          => array(
			'name'          => __( 'Messages', 'mediheal' ),
			'menu_name'     => __( 'Messages', 'mediheal' ),
			'singular_name' => __( 'Message', 'mediheal' ),
			'edit_item'     => __( 'Message', 'mediheal' ),
			'search_items'  => __( 'Search messages', 'mediheal' ),
			'not_found'     => __( 'No messages yet.', 'mediheal' ),
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 57,
		'supports'        => array( 'title' ),
		'capability_type' => 'mh_message',
		'capabilities'    => array(
			'edit_post'          => $cap,
			'read_post'          => $cap,
			'delete_post'        => $cap,
			'edit_posts'         => $cap,
			'edit_others_posts'  => $cap,
			'publish_posts'      => $cap,
			'read_private_posts' => $cap,
			'delete_posts'       => $cap,
			'create_posts'       => 'do_not_allow',
		),
	) );
} );

/* Jumlah pesan baru di menu. */
add_action( 'admin_menu', function () {
	global $menu;
	$n = count( get_posts( array( 'post_type' => 'mh_message', 'numberposts' => 99, 'fields' => 'ids', 'meta_key' => '_msg_state', 'meta_value' => 'new' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( (array) $menu as $i => $m ) {
		if ( $n && 'edit.php?post_type=mh_message' === ( $m[2] ?? '' ) ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
}, 99 );

add_filter( 'manage_mh_message_posts_columns', fn() => array(
	'cb'        => '<input type="checkbox">',
	'title'     => __( 'Message', 'mediheal' ),
	'msg_from'  => __( 'From', 'mediheal' ),
	'msg_topic' => __( 'Topic', 'mediheal' ),
	'msg_order' => __( 'Order', 'mediheal' ),
	'msg_state' => __( 'Status', 'mediheal' ),
	'date'      => __( 'Date', 'mediheal' ),
) );
add_action( 'manage_mh_message_posts_custom_column', function ( $col, $id ) {
	$m = fn( $k ) => get_post_meta( $id, $k, true );
	if ( 'msg_from' === $col ) {
		echo esc_html( $m( '_msg_name' ) ) . '<br><a href="mailto:' . esc_attr( $m( '_msg_email' ) ) . '">' . esc_html( $m( '_msg_email' ) ) . '</a>' . ( $m( '_msg_phone' ) ? '<br>' . esc_html( $m( '_msg_phone' ) ) : '' );
	} elseif ( 'msg_topic' === $col ) {
		echo esc_html( mh_msg_topics()[ $m( '_msg_topic' ) ][0] ?? '' );
	} elseif ( 'msg_order' === $col ) {
		echo mh_msg_order_link( $m( '_msg_order' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'msg_state' === $col ) {
		$s = $m( '_msg_state' ) ?: 'new';
		echo '<span class="mh-msg-pill is-' . esc_attr( $s ) . '">' . esc_html( mh_msg_states()[ $s ] ) . '</span>';
	}
}, 10, 2 );

function mh_msg_order_link( $no ) {
	if ( ! $no ) {
		return '–';
	}
	$o = wc_get_order( (int) $no );
	return $o ? '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' : '#' . esc_html( $no ) . ' <em>(' . esc_html__( 'not found', 'mediheal' ) . ')</em>';
}

add_action( 'add_meta_boxes_mh_message', function () {
	remove_meta_box( 'submitdiv', 'mh_message', 'side' );
	add_meta_box( 'mh_msg_body', __( 'Message', 'mediheal' ), function ( $post ) {
		$m  = fn( $k ) => get_post_meta( $post->ID, $k, true );
		$wa = mh_wa_number( $m( '_msg_phone' ) );
		/* translators: %d: message number */
		$subject = sprintf( __( 'Re: your message #%d to MediHeal', 'mediheal' ), $post->ID );
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( array(
			__( 'Topic', 'mediheal' )   => esc_html( mh_msg_topics()[ $m( '_msg_topic' ) ][0] ?? '' ),
			__( 'Name', 'mediheal' )    => esc_html( $m( '_msg_name' ) ) . ( $m( '_msg_customer' ) ? ' · <a href="' . esc_url( get_edit_user_link( (int) $m( '_msg_customer' ) ) ) . '">' . esc_html__( 'Customer account', 'mediheal' ) . '</a>' : '' ),
			__( 'Email', 'mediheal' )   => '<a href="mailto:' . esc_attr( $m( '_msg_email' ) ) . '?subject=' . rawurlencode( $subject ) . '">' . esc_html( $m( '_msg_email' ) ) . '</a>',
			__( 'Phone', 'mediheal' )   => $m( '_msg_phone' ) ? esc_html( $m( '_msg_phone' ) ) . ( $wa ? ' · <a href="https://wa.me/' . esc_attr( $wa ) . '" target="_blank" rel="noopener">WhatsApp</a>' : '' ) : '–',
			__( 'Order', 'mediheal' )   => mh_msg_order_link( $m( '_msg_order' ) ),
			__( 'Message', 'mediheal' ) => '<div style="max-width:70ch;white-space:pre-wrap">' . esc_html( $post->post_content ) . '</div>',
		) as $k => $v ) {
			echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
	}, 'mh_message', 'normal', 'high' );
	add_meta_box( 'mh_msg_state', __( 'Status', 'mediheal' ), function ( $post ) {
		$s = get_post_meta( $post->ID, '_msg_state', true ) ?: 'new';
		wp_nonce_field( 'mh_msg_state', 'mh_msg_state_nonce' );
		echo '<p><select name="mh_msg_state" style="width:100%">';
		foreach ( mh_msg_states() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $s, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></p><p class="description">' . esc_html__( 'Reply by email or WhatsApp, then mark the message as answered.', 'mediheal' ) . '</p>';
		submit_button( __( 'Save', 'mediheal' ), 'primary', 'save', false );
	}, 'mh_message', 'side', 'high' );
} );
add_action( 'save_post_mh_message', function ( $id ) {
	if ( ! isset( $_POST['mh_msg_state_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mh_msg_state_nonce'] ) ), 'mh_msg_state' ) || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$s = sanitize_key( wp_unslash( $_POST['mh_msg_state'] ?? '' ) );
	if ( isset( mh_msg_states()[ $s ] ) ) {
		update_post_meta( $id, '_msg_state', $s );
	}
} );
/* Judul diambil dari isi pesan, jadi kolom judul di layar edit tidak perlu. */
add_action( 'admin_head-post.php', function () {
	if ( 'mh_message' === get_current_screen()->post_type ) {
		echo '<style>#titlediv{display:none}</style>';
	}
} );

/* Daftar pesan: tanpa label "Telah terbit" bawaan, status dengan warna sendiri. */
add_filter( 'views_edit-mh_message', fn( $v ) => array_intersect_key( $v, array( 'all' => 1, 'trash' => 1 ) ) );
add_filter( 'post_date_column_status', fn( $s, $post ) => 'mh_message' === $post->post_type ? '' : $s, 10, 2 );
add_action( 'admin_head-edit.php', function () {
	if ( 'mh_message' === get_current_screen()->post_type ) {
		echo '<style>.mh-msg-pill{display:inline-block;padding:3px 10px;border-radius:99px;background:#fff1d2;color:#5d4300;font-weight:600}.mh-msg-pill.is-done{background:#e3f1df;color:#1e5b2a}.column-msg_state{width:120px}</style>';
	}
} );
