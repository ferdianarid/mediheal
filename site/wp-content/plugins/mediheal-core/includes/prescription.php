<?php
/**
 * Unggah resep: formulir [mh_prescription_form], penyimpanan privat, dan daftar pemeriksaan di admin.
 * Berkas tidak punya URL publik; hanya pengelola toko yang bisa mengunduhnya.
 */
defined( 'ABSPATH' ) || exit;

const MH_RX_MIMES = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' );
const MH_RX_MAX   = 8 * MB_IN_BYTES; // per berkas
const MH_RX_FILES = 5;

function mh_rx_statuses() {
	return array(
		'new'      => __( 'Waiting for review', 'mediheal' ),
		'approved' => __( 'Approved', 'mediheal' ),
		'rejected' => __( 'Rejected', 'mediheal' ),
	);
}

/** Folder privat. Bisa dipindah ke luar web root lewat konstanta MH_RX_DIR di wp-config.php. */
function mh_rx_dir() {
	$dir = defined( 'MH_RX_DIR' ) ? MH_RX_DIR : WP_CONTENT_DIR . '/mh-prescriptions';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( "$dir/.htaccess" ) ) {
		file_put_contents( "$dir/.htaccess", "Require all denied\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( "$dir/index.php", "<?php\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

function mh_rx_register() {
	$cap = 'manage_woocommerce';
	register_post_type( 'mh_prescription', array(
		'labels'          => array(
			'name'          => __( 'Prescriptions', 'mediheal' ),
			'singular_name' => __( 'Prescription', 'mediheal' ),
			'edit_item'     => __( 'Review prescription', 'mediheal' ),
			'search_items'  => __( 'Search prescriptions', 'mediheal' ),
			'not_found'     => __( 'No prescriptions yet.', 'mediheal' ),
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-clipboard',
		'menu_position'   => 56,
		'supports'        => array( 'title' ),
		'capability_type' => 'mh_prescription',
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
		'map_meta_cap'    => false,
	) );
}
add_action( 'init', 'mh_rx_register' );

/** Berkas satu resep: array of array( file, mime ). */
function mh_rx_files( $id ) {
	$l = get_post_meta( $id, '_rx_files', true );
	if ( is_array( $l ) && $l ) {
		return $l;
	}
	$f = get_post_meta( $id, '_rx_file', true ); // Resep dari versi lama hanya punya satu berkas.
	return $f ? array( array( $f, get_post_meta( $id, '_rx_mime', true ) ) ) : array();
}

/** Pesanan yang dituju, hanya bila milik pengguna yang sedang masuk. */
function mh_rx_order( $id ) {
	$o = $id && is_user_logged_in() && function_exists( 'wc_get_order' ) ? wc_get_order( absint( $id ) ) : null;
	return $o instanceof WC_Order && $o->get_customer_id() === get_current_user_id() ? $o : null;
}

/* ---------- Formulir ---------- */
function mh_rx_messages() {
	return array(
		'rx_name'      => __( 'Please enter the patient’s name.', 'mediheal' ),
		'rx_phone'     => __( 'Please enter a valid phone number, for example 081234567890.', 'mediheal' ),
		'rx_consent'   => __( 'Please tick this so the pharmacist may check the prescription.', 'mediheal' ),
		'prescription' => __( 'Please add a photo or PDF of the prescription.', 'mediheal' ),
		/* translators: %s: file name */
		'type'         => __( '%s cannot be used. Please use a JPG, PNG, WebP or PDF file.', 'mediheal' ),
		/* translators: %s: file name */
		'size'         => __( '%s is larger than 8 MB.', 'mediheal' ),
		/* translators: %d: number of files */
		'many'         => sprintf( __( 'You can send up to %d files at once.', 'mediheal' ), MH_RX_FILES ),
		'limit'        => __( 'Too many uploads. Please try again in an hour.', 'mediheal' ),
		'error'        => __( 'We could not save your prescription. Please try again.', 'mediheal' ),
		'old'          => __( 'This page has been open for too long. Please reload it, then send again.', 'mediheal' ),
		'offline'      => __( 'Not sent. Check your connection and try again. Your photos and details are still here.', 'mediheal' ),
	);
}

/** Gambar kecil contoh foto yang benar dan yang salah. */
function mh_rx_sample( $good ) {
	$lines = '<path d="M18 17h20M18 23h28" stroke="#006953" stroke-width="2.500"/><path d="M18 34h34M18 41h26M18 48h31M18 55h22" stroke="#9aa79c" stroke-width="2"/><path d="M38 69c4-6 6 4 10-2s3 2 6-1" stroke="#14180c" stroke-width="1.600"/>';
	return '<svg viewBox="0 0 96 96" fill="none" stroke-linecap="round" aria-hidden="true"><rect width="96" height="96" rx="12" fill="' . ( $good ? '#dfeedb' : '#f4dede' ) . '"/>'
		. ( $good ? '<g transform="translate(13 8)"><rect x="6" width="58" height="80" rx="4" fill="#fff"/>' . $lines . '</g>' : '<g transform="translate(16 34) rotate(-13 35 40) scale(1.250)" opacity=".75"><rect x="6" width="58" height="80" rx="4" fill="#fff"/>' . $lines . '</g><path d="M0 60 96 20v64a12 12 0 0 1-12 12H12A12 12 0 0 1 0 84Z" fill="#14180c" opacity=".22"/>' ) . '</svg>';
}

function mh_rx_steps( $now = 0 ) {
	$steps = array(
		array( __( 'The pharmacist checks it', 'mediheal' ), __( 'If anything is unclear, we will ask you first.', 'mediheal' ) ),
		array( __( 'We contact you', 'mediheal' ), __( 'Through the number you gave, to discuss the medicine and your order.', 'mediheal' ) ),
		array( __( 'Your medicine is prepared', 'mediheal' ), __( 'Once the prescription is in order.', 'mediheal' ) ),
	);
	$h = '<ol class="mh-up__steps">';
	foreach ( $steps as $i => $x ) {
		$h .= '<li' . ( $now === $i + 1 ? ' class="is-now" aria-current="step"' : '' ) . '><i aria-hidden="true">' . ( $i + 1 ) . '</i><div><b>' . esc_html( $x[0] ) . '</b><span>' . esc_html( $x[1] ) . '</span></div></li>';
	}
	return $h . '</ol>';
}

/** Resep yang pernah dikirim oleh pengguna yang sedang masuk. */
function mh_rx_mine( $n = 5 ) {
	return is_user_logged_in() ? get_posts( array( 'post_type' => 'mh_prescription', 'numberposts' => $n, 'meta_key' => '_rx_customer', 'meta_value' => get_current_user_id() ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
}

add_filter( 'the_title', function ( $t, $id = 0 ) {
	if ( ! is_admin() && is_page() && in_the_loop() && 'ok' === ( $_GET['rx'] ?? '' ) && (int) $id === get_queried_object_id() && has_shortcode( get_post_field( 'post_content', $id ), 'mh_prescription_form' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return __( 'Prescription received', 'mediheal' );
	}
	return $t;
}, 20, 2 );

add_shortcode( 'mh_prescription_form', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$state = sanitize_key( $_GET['rx'] ?? '' );
	$no    = absint( $_GET['no'] ?? 0 );
	$order = mh_rx_order( $_GET['pesanan'] ?? 0 );
	// phpcs:enable
	$msg  = mh_rx_messages();
	$msg += array( 'fields' => __( 'Please fill in your name and phone number, and accept the consent.', 'mediheal' ), 'file' => __( 'Please attach a JPG, PNG, WebP or PDF file up to 8 MB.', 'mediheal' ) );
	$u    = wp_get_current_user();
	$tel  = $u->ID ? (string) get_user_meta( $u->ID, 'billing_phone', true ) : '';
	$mine = mh_rx_mine();
	wp_enqueue_script( 'mh-upload', MH_CORE_URL . 'assets/upload.js', array(), filemtime( MH_CORE_DIR . 'assets/upload.js' ), array( 'in_footer' => true ) );
	ob_start();
	echo '<div class="mh-up">';
	if ( 'ok' === $state ) :
		?>
		<section class="mh-up__done">
			<?php echo mh_icon( 'verified' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h2><?php /* translators: %d: prescription number */ echo esc_html( $no ? sprintf( __( 'Your prescription number is #%d', 'mediheal' ), $no ) : __( 'Thank you, your prescription has been sent', 'mediheal' ) ); ?></h2>
			<p><?php esc_html_e( 'Mention this number if you contact us.', 'mediheal' ); ?></p>
			<h3><?php esc_html_e( 'What happens next', 'mediheal' ); ?></h3>
			<?php echo mh_rx_steps( 1 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="mh-up__end">
				<a class="mh-btn mh-btn--green" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'mediheal' ); ?></a>
				<a class="mh-btn mh-btn--line" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Send another prescription', 'mediheal' ); ?></a>
			</div>
		</section>
		<?php
	else :
		?>
		<p class="mh-up__intro"><?php esc_html_e( 'Send a photo of your doctor’s prescription. Our pharmacist will check it, then contact you.', 'mediheal' ); ?></p>
		<form class="mh-form mh-up__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-mh-upload="<?php echo esc_attr( wp_json_encode( $msg + array( 'max' => MH_RX_MAX, 'files' => MH_RX_FILES, 'remove' => __( 'Remove', 'mediheal' ), 'open' => __( 'View', 'mediheal' ), 'page' => __( 'Page %d', 'mediheal' ), 'more' => __( 'Add another page', 'mediheal' ), 'sending' => __( 'Sending… %d%', 'mediheal' ), 'saving' => __( 'Almost done…', 'mediheal' ), 'prep' => __( 'Preparing the photo…', 'mediheal' ) ) ) ); ?>">
			<input type="hidden" name="action" value="mh_prescription">
			<input type="hidden" name="back" value="<?php echo esc_url( get_permalink() ); ?>">
			<?php wp_nonce_field( 'mh_prescription', 'mh_rx_nonce', false ); ?>
			<div class="mh-alert" role="alert"<?php echo isset( $msg[ $state ] ) ? '' : ' hidden'; ?> data-mh-up-alert><?php echo isset( $msg[ $state ] ) ? esc_html( $msg[ $state ] ) : ''; ?></div>
			<?php if ( $order ) : ?>
			<p class="mh-up__order"><?php echo mh_icon( 'basket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'For order #%s', 'mediheal' ), $order->get_order_number() ) ); ?></span><input type="hidden" name="rx_order" value="<?php echo (int) $order->get_id(); ?>"></p>
			<?php endif; ?>

			<fieldset class="mh-up__set" data-mh-up-field="prescription">
				<legend><?php esc_html_e( 'Photo of the prescription', 'mediheal' ); ?></legend>
				<ul class="mh-up__list" data-mh-up-list hidden></ul>
				<label class="mh-drop" data-mh-up-drop>
					<input type="file" name="prescription[]" id="mh-rx-file" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required aria-describedby="mh-rx-note">
					<?php echo mh_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<strong data-mh-up-title><?php esc_html_e( 'Choose or drop your prescription', 'mediheal' ); ?></strong>
				</label>
				<div class="mh-up__pick" data-mh-up-pick hidden>
					<button type="button" class="mh-btn mh-btn--green" data-mh-up-cam><?php echo mh_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Take a photo', 'mediheal' ); ?></span></button>
					<button type="button" class="mh-btn mh-btn--line" data-mh-up-file><?php echo mh_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Choose a file', 'mediheal' ); ?></span></button>
				</div>
				<p class="mh-up__note" id="mh-rx-note"><?php /* translators: %d: number of files */ echo esc_html( sprintf( __( 'JPG, PNG, WebP or PDF. Up to %d files, 8 MB each.', 'mediheal' ), MH_RX_FILES ) ); ?></p>
				<ul class="mh-up__tips">
					<li><?php echo mh_rx_sample( true ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><b><?php esc_html_e( 'Like this', 'mediheal' ); ?></b> <?php esc_html_e( 'The whole sheet is visible, from the doctor’s name to the signature.', 'mediheal' ); ?></span></li>
					<li><?php echo mh_rx_sample( false ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><b><?php esc_html_e( 'Not like this', 'mediheal' ); ?></b> <?php esc_html_e( 'Cut off, blurry, or covered by a shadow.', 'mediheal' ); ?></span></li>
				</ul>
			</fieldset>

			<fieldset class="mh-up__set">
				<legend><?php esc_html_e( 'Patient and contact', 'mediheal' ); ?></legend>
				<div class="mh-form__row">
					<div data-mh-up-field="rx_name"><label for="rx_name"><?php esc_html_e( 'Patient’s name', 'mediheal' ); ?></label><input type="text" id="rx_name" name="rx_name" autocomplete="name" required value="<?php echo esc_attr( trim( "$u->first_name $u->last_name" ) ?: $u->display_name ); ?>" aria-describedby="rx_name_note"><small id="rx_name_note"><?php esc_html_e( 'As written on the prescription.', 'mediheal' ); ?></small></div>
					<div data-mh-up-field="rx_phone"><label for="rx_phone"><?php esc_html_e( 'Phone or WhatsApp', 'mediheal' ); ?></label><input type="tel" id="rx_phone" name="rx_phone" autocomplete="tel" inputmode="tel" placeholder="081234567890" required value="<?php echo esc_attr( $tel ); ?>" aria-describedby="rx_phone_note"><small id="rx_phone_note"><?php esc_html_e( 'The pharmacist will contact this number.', 'mediheal' ); ?></small></div>
				</div>
				<div><label for="rx_notes"><?php esc_html_e( 'Notes for the pharmacist', 'mediheal' ); ?> <em><?php esc_html_e( '(optional)', 'mediheal' ); ?></em></label><textarea id="rx_notes" name="rx_notes" rows="3" placeholder="<?php esc_attr_e( 'For example: allergic to penicillin, or only half of the medicine is needed', 'mediheal' ); ?>"></textarea></div>
			</fieldset>

			<div data-mh-up-field="rx_consent"><label class="mh-check"><input type="checkbox" name="rx_consent" id="rx_consent" value="1" required><span><?php esc_html_e( 'I agree that the pharmacist may use this prescription to process my order.', 'mediheal' ); ?><?php if ( get_privacy_policy_url() ) : ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank"><?php esc_html_e( 'Read our privacy policy', 'mediheal' ); ?></a><?php endif; ?></span></label></div>
			<p class="mh-hp" aria-hidden="true"><label>Website<input type="text" name="rx_url" tabindex="-1" autocomplete="off"></label></p>
			<button class="mh-btn mh-btn--green mh-up__send" type="submit"><span data-mh-up-send><?php esc_html_e( 'Send prescription', 'mediheal' ); ?></span></button>
		</form>

		<aside class="mh-up__side">
			<h2><?php esc_html_e( 'After you send it', 'mediheal' ); ?></h2>
			<?php echo mh_rx_steps(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="mh-up__safe"><?php echo mh_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Only the pharmacist and staff handling your order can open this file.', 'mediheal' ); ?></span></p>
			<p class="mh-up__safe"><?php echo mh_icon( 'help' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Not sure your medicine needs a prescription?', 'mediheal' ); ?> <a href="<?php echo esc_url( mh_page_url( 'kontak' ) ); ?>"><?php esc_html_e( 'Ask us', 'mediheal' ); ?></a></span></p>
		</aside>
		<?php
	endif;
	if ( $mine ) :
		$say = array(
			'new'      => __( 'Waiting for the pharmacist to check it.', 'mediheal' ),
			'approved' => __( 'This prescription is in order.', 'mediheal' ),
			'rejected' => __( 'This prescription cannot be used yet. Contact us for the reason.', 'mediheal' ),
		);
		?>
		<section class="mh-up__mine" id="resep-saya">
			<h2><?php esc_html_e( 'Prescriptions you have sent', 'mediheal' ); ?></h2>
			<ul>
				<?php
				foreach ( $mine as $r ) :
					$st = get_post_meta( $r->ID, '_rx_status', true ) ?: 'new';
					$n  = count( mh_rx_files( $r->ID ) );
					$re = get_post_meta( $r->ID, '_rx_reply', true );
					$or = mh_rx_order( get_post_meta( $r->ID, '_rx_order', true ) );
					?>
				<li>
					<div><b>#<?php echo (int) $r->ID; ?> · <?php echo esc_html( $r->post_title ); ?></b><small><?php echo esc_html( get_the_date( '', $r ) ); ?> · <?php /* translators: %d: number of files */ echo esc_html( sprintf( _n( '%d file', '%d files', $n, 'mediheal' ), $n ) ); ?><?php if ( $or ) : ?> · <a href="<?php echo esc_url( $or->get_view_order_url() ); ?>"><?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'Order #%s', 'mediheal' ), $or->get_order_number() ) ); ?></a><?php endif; ?></small></div>
					<span class="mh-up__pill is-<?php echo esc_attr( $st ); ?>"><?php echo esc_html( mh_rx_statuses()[ $st ] ?? '' ); ?></span>
					<p><?php echo $re ? nl2br( esc_html( $re ) ) : esc_html( $say[ $st ] ?? '' ); ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	endif;
	echo '</div>';
	return ob_get_clean();
} );

function mh_rx_submit() {
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ?? '' ) ), home_url( '/' ) );
	$js   = ! empty( $_POST['rx_js'] );
	// Lewat JavaScript: balas per kolom supaya foto dan isian tetap ada. Tanpa JavaScript: kembali ke halaman dengan satu pesan.
	$go = function ( $state, $errors = array(), $id = 0 ) use ( $back, $js ) {
		$url = add_query_arg( array_filter( array( 'rx' => $state, 'no' => $id ) ), $back );
		if ( $js ) {
			wp_send_json( 'ok' === $state ? array( 'url' => $url ) : array( 'errors' => $errors ?: array( '' => mh_rx_messages()[ $state ] ?? mh_rx_messages()['error'] ) ) );
		}
		wp_safe_redirect( $url );
		exit;
	};
	if ( ! wp_verify_nonce( sanitize_key( $_POST['mh_rx_nonce'] ?? '' ), 'mh_prescription' ) ) {
		$go( 'old' );
	}
	if ( ! empty( $_POST['rx_url'] ) ) {
		$go( 'ok' ); // Bot mengisi kolom tersembunyi.
	}
	$msg   = mh_rx_messages();
	$err   = array();
	$name  = sanitize_text_field( wp_unslash( $_POST['rx_name'] ?? '' ) );
	$phone = preg_replace( '/[\s().-]/', '', sanitize_text_field( wp_unslash( $_POST['rx_phone'] ?? '' ) ) );
	if ( '' === $name ) {
		$err['rx_name'] = $msg['rx_name'];
	}
	if ( ! preg_match( '/^\+?\d{8,15}$/', $phone ) ) {
		$err['rx_phone'] = $msg['rx_phone'];
	}
	if ( empty( $_POST['rx_consent'] ) ) {
		$err['rx_consent'] = $msg['rx_consent'];
	}
	$bad = array_keys( $err );

	$in = array();
	$up = $_FILES['prescription'] ?? array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( (array) ( $up['name'] ?? array() ) as $i => $n ) {
		$e = (array) $up['error'];
		if ( UPLOAD_ERR_NO_FILE !== $e[ $i ] ) {
			$in[] = array( 'name' => sanitize_file_name( $n ), 'tmp' => ( (array) $up['tmp_name'] )[ $i ], 'size' => ( (array) $up['size'] )[ $i ], 'error' => $e[ $i ] );
		}
	}
	$ok = array();
	if ( ! $in ) {
		$err['prescription'] = $msg['prescription'];
	} elseif ( count( $in ) > MH_RX_FILES ) {
		$err['prescription'] = $msg['many'];
	} else {
		foreach ( $in as $f ) {
			if ( in_array( $f['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || $f['size'] > MH_RX_MAX ) {
				$err['prescription'] = sprintf( $msg['size'], $f['name'] );
				break;
			}
			if ( UPLOAD_ERR_OK !== $f['error'] || ! is_uploaded_file( $f['tmp'] ) ) {
				$go( 'error' );
			}
			// Periksa isi berkas sebenarnya, bukan hanya ekstensinya.
			$type = wp_check_filetype_and_ext( $f['tmp'], $f['name'], MH_RX_MIMES );
			$real = ( new finfo( FILEINFO_MIME_TYPE ) )->file( $f['tmp'] );
			if ( ! $type['ext'] || ! $type['type'] || $real !== $type['type'] ) {
				$err['prescription'] = sprintf( $msg['type'], $f['name'] );
				break;
			}
			$ok[] = array( $f['tmp'], $type );
		}
	}
	if ( $err ) {
		$go( $bad ? 'fields' : 'file', $err );
	}

	$key  = 'mh_rx_' . md5( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	$hits = (int) get_transient( $key );
	if ( $hits >= 10 ) {
		$go( 'limit' );
	}
	$files = array();
	$undo  = function () use ( &$files ) {
		foreach ( $files as $x ) {
			wp_delete_file( mh_rx_dir() . "/$x[0]" );
		}
	};
	foreach ( $ok as $x ) {
		$file = wp_generate_password( 40, false ) . '.' . $x[1]['ext'];
		if ( ! move_uploaded_file( $x[0], mh_rx_dir() . "/$file" ) ) {
			$undo();
			$go( 'error' );
		}
		$files[] = array( $file, $x[1]['type'] );
	}
	$order = mh_rx_order( $_POST['rx_order'] ?? 0 );
	$id    = wp_insert_post( array(
		'post_type'   => 'mh_prescription',
		'post_status' => 'publish',
		'post_title'  => $name,
		'meta_input'  => array(
			'_rx_files'    => $files,
			'_rx_phone'    => $phone,
			'_rx_notes'    => sanitize_textarea_field( wp_unslash( $_POST['rx_notes'] ?? '' ) ),
			'_rx_status'   => 'new',
			'_rx_customer' => get_current_user_id(),
			'_rx_order'    => $order ? $order->get_id() : '',
		),
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		$undo();
		$go( 'error' );
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );
	// Email tidak memuat data pasien, hanya tautan ke admin.
	wp_mail( get_option( 'admin_email' ), __( 'New prescription to review', 'mediheal' ), admin_url( "post.php?post=$id&action=edit" ) );
	$go( 'ok', array(), $id );
}
add_action( 'admin_post_mh_prescription', 'mh_rx_submit' );
add_action( 'admin_post_nopriv_mh_prescription', 'mh_rx_submit' );

/* ---------- Admin ---------- */
add_action( 'admin_post_mh_rx_file', function () {
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( "mh_rx_file_$id" );
	$f    = mh_rx_files( $id )[ absint( $_GET['n'] ?? 0 ) ] ?? array( '', '' );
	$path = mh_rx_dir() . '/' . basename( (string) $f[0] );
	if ( ! current_user_can( 'manage_woocommerce' ) || 'mh_prescription' !== get_post_type( $id ) || ! is_file( $path ) ) {
		wp_die( esc_html__( 'File not available.', 'mediheal' ), '', array( 'response' => 404 ) );
	}
	nocache_headers();
	header( 'Content-Type: ' . $f[1] );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: inline; filename="prescription-' . $id . '.' . pathinfo( $path, PATHINFO_EXTENSION ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );

function mh_rx_file_url( $id, $n = 0 ) {
	return wp_nonce_url( admin_url( "admin-post.php?action=mh_rx_file&id=$id&n=$n" ), "mh_rx_file_$id" );
}

add_filter( 'manage_mh_prescription_posts_columns', function () {
	return array(
		'cb'        => '<input type="checkbox">',
		'rx_no'     => __( 'No.', 'mediheal' ),
		'title'     => __( 'Patient', 'mediheal' ),
		'phone'     => __( 'Phone', 'mediheal' ),
		'rx_status' => __( 'Status', 'mediheal' ),
		'date'      => __( 'Date', 'mediheal' ),
	);
} );
add_action( 'manage_mh_prescription_posts_custom_column', function ( $col, $id ) {
	if ( 'rx_no' === $col ) {
		echo '#' . (int) $id;
	} elseif ( 'phone' === $col ) {
		echo esc_html( get_post_meta( $id, '_rx_phone', true ) );
	} elseif ( 'rx_status' === $col ) {
		echo esc_html( mh_rx_statuses()[ get_post_meta( $id, '_rx_status', true ) ] ?? '' );
	}
}, 10, 2 );

add_action( 'add_meta_boxes_mh_prescription', function () {
	add_meta_box( 'mh-rx', __( 'Prescription', 'mediheal' ), function ( $post ) {
		wp_nonce_field( 'mh_rx_save', 'mh_rx_save' );
		$m = fn( $k ) => (string) get_post_meta( $post->ID, $k, true );
		echo '<p><strong>' . esc_html__( 'Phone', 'mediheal' ) . ':</strong> ' . esc_html( $m( '_rx_phone' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Notes', 'mediheal' ) . ':</strong><br>' . nl2br( esc_html( $m( '_rx_notes' ) ) ) . '</p>';
		$o = $m( '_rx_order' ) && function_exists( 'wc_get_order' ) ? wc_get_order( $m( '_rx_order' ) ) : null;
		if ( $o ) {
			/* translators: %s: order number */
			echo '<p><a href="' . esc_url( $o->get_edit_order_url() ) . '">' . esc_html( sprintf( __( 'For order #%s', 'mediheal' ), $o->get_order_number() ) ) . '</a></p>';
		}
		foreach ( mh_rx_files( $post->ID ) as $i => $f ) {
			$url = mh_rx_file_url( $post->ID, $i );
			if ( 0 === strpos( $f[1], 'image/' ) ) {
				echo '<p><img style="max-width:100%;max-height:600px" alt="" src="' . esc_url( $url ) . '"></p>';
			}
			echo '<p><a class="button" target="_blank" href="' . esc_url( $url ) . '">' . esc_html__( 'Open file', 'mediheal' ) . ' ' . (int) ( $i + 1 ) . '</a></p>';
		}
		echo '<p><label>' . esc_html__( 'Status', 'mediheal' ) . ' <select name="mh_rx_status">';
		foreach ( mh_rx_statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $m( '_rx_status' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label>' . esc_html__( 'Message to the customer (optional)', 'mediheal' ) . '<br><textarea name="mh_rx_reply" rows="3" class="large-text">' . esc_textarea( $m( '_rx_reply' ) ) . '</textarea></label><br><span class="description">' . esc_html__( 'Shown on the Upload Prescription page when the customer is logged in. Explain the reason if you reject it.', 'mediheal' ) . '</span></p>';
	}, 'mh_prescription' );
} );
add_action( 'save_post_mh_prescription', function ( $id ) {
	$s = sanitize_key( $_POST['mh_rx_status'] ?? '' );
	if ( isset( mh_rx_statuses()[ $s ] ) && current_user_can( 'manage_woocommerce' ) && wp_verify_nonce( sanitize_key( $_POST['mh_rx_save'] ?? '' ), 'mh_rx_save' ) ) {
		update_post_meta( $id, '_rx_status', $s );
		update_post_meta( $id, '_rx_reply', sanitize_textarea_field( wp_unslash( $_POST['mh_rx_reply'] ?? '' ) ) );
	}
} );
add_action( 'before_delete_post', function ( $id ) {
	foreach ( 'mh_prescription' === get_post_type( $id ) ? mh_rx_files( $id ) : array() as $f ) {
		wp_delete_file( mh_rx_dir() . '/' . basename( $f[0] ) );
	}
} );
/* Pembeli menyebut nomor resepnya: cari "123" atau "#123" langsung menemukan resep itu. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'mh_prescription' === $q->get( 'post_type' ) && preg_match( '/^#?(\d+)$/', trim( (string) $q->get( 's' ) ), $m ) && 'mh_prescription' === get_post_type( (int) $m[1] ) ) {
		$q->set( 's', '' );
		$q->set( 'post__in', array( (int) $m[1] ) );
	}
} );
