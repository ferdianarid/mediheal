<?php
/** Halaman informasi (kontak, bantuan, syarat, pengembalian, privasi): daftar isi, tanggal, dan data toko dari Customizer. */
defined( 'ABSPATH' ) || exit;

/** Kontak dari Tampilan > Sesuaikan > Data apotek. */
add_shortcode( 'mh_contact', function () {
	$v   = fn( $k ) => trim( (string) get_theme_mod( $k ) );
	$out = '';
	foreach ( array(
		__( 'Name', 'mediheal' )                    => $v( 'mh_legal' ) ?: get_bloginfo( 'name' ),
		__( 'Pharmacy licence number', 'mediheal' ) => $v( 'mh_license' ),
		__( 'Email', 'mediheal' )                   => is_email( $v( 'mh_email' ) ) ? '<a href="mailto:' . esc_attr( antispambot( $v( 'mh_email' ) ) ) . '">' . esc_html( antispambot( $v( 'mh_email' ) ) ) . '</a>' : '',
		__( 'Phone or WhatsApp', 'mediheal' )       => $v( 'mh_phone' ),
		__( 'Address', 'mediheal' )                 => $v( 'mh_address' ),
	) as $label => $value ) {
		if ( '' !== $value ) {
			$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . nl2br( wp_kses_post( $value ) ) . '</dd></div>';
		}
	}
	$note = '';
	if ( ! $v( 'mh_email' ) && ! $v( 'mh_phone' ) && ! $v( 'mh_address' ) ) {
		$note = current_user_can( 'customize' )
			? '<p class="mh-contact__todo">' . esc_html__( 'The shop contact is empty. Only you can see this note.', 'mediheal' ) . ' <a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=mh_store' ) ) . '">' . esc_html__( 'Fill in the contact', 'mediheal' ) . '</a></p>'
			: '<p>' . esc_html__( 'The shop contact is not available yet.', 'mediheal' ) . '</p>';
	}
	return '<dl class="mh-contact">' . $out . '</dl>' . $note;
} );

/** Beri tiap judul sebuah jangkar, lalu pasang daftar isi di sampingnya. */
add_filter( 'the_content', function ( $html ) {
	$kind = is_page() ? get_post_meta( get_the_ID(), '_mh_doc', true ) : '';
	if ( ! $kind && is_privacy_policy() ) {
		$kind = 'policy';
	}
	if ( ! in_array( $kind, array( 'policy', 'faq' ), true ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$toc  = '';
	$html = preg_replace_callback( '#<h2([^>]*)>(.*?)</h2>#s', function ( $m ) use ( &$toc ) {
		$t    = wp_strip_all_tags( $m[2] );
		$id   = preg_match( '/\bid="([^"]+)"/', $m[1], $x ) ? $x[1] : sanitize_title( $t );
		$toc .= '<li><a href="#' . esc_attr( $id ) . '">' . esc_html( $t ) . '</a></li>';
		return '<h2' . ( empty( $x[1] ) ? ' id="' . esc_attr( $id ) . '"' : '' ) . $m[1] . '>' . $m[2] . '</h2>';
	}, $html );
	/* translators: %s: date */
	$date = 'policy' !== $kind ? '' : '<p class="mh-legal__date">' . esc_html( sprintf( __( 'Last updated %s', 'mediheal' ), get_the_modified_date() ) ) . '</p>';
	return '<div class="mh-legal"><nav class="mh-legal__toc" aria-label="' . esc_attr__( 'On this page', 'mediheal' ) . '"><details><summary>' . esc_html__( 'On this page', 'mediheal' ) . '</summary><ol>' . $toc . '</ol></details><script>if(matchMedia("(min-width:1000px)").matches)document.querySelector(".mh-legal__toc details").open=true</script></nav><div class="mh-legal__body">' . mh_doc_todo() . $date . $html . '</div></div>';
}, 20 );

/** Catatan untuk admin: bagian mana yang masih perlu diputuskan. Pengunjung tidak melihatnya. */
function mh_doc_todo() {
	if ( ! current_user_can( 'customize' ) ) {
		return '';
	}
	$c    = (string) get_post_field( 'post_content', get_the_ID() );
	$miss = array();
	foreach ( array(
		'mh_report_days' => array( 'mh_days for="report"', __( 'Days to report a problem after delivery', 'mediheal' ) ),
		'mh_refund_days' => array( 'mh_days for="refund"', __( 'Working days to send a refund', 'mediheal' ) ),
		'mh_hours'       => array( 'mh_contact_page', __( 'Opening hours', 'mediheal' ) ),
	) as $k => $a ) {
		if ( false !== strpos( $c, $a[0] ) && ! trim( (string) get_theme_mod( $k ) ) ) {
			$miss[] = $a[1];
		}
	}
	/* translators: %s: list of settings */
	return $miss ? '<p class="mh-contact__todo">' . esc_html( sprintf( __( 'Not set yet: %s. Only you can see this note.', 'mediheal' ), implode( ', ', $miss ) ) ) . ' <a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=mh_store' ) ) . '">' . esc_html__( 'Set now', 'mediheal' ) . '</a></p>' : '';
}

/** [mh_days for="report|refund"]: batas waktu dari Customizer, atau kalimat netral bila belum diatur. */
add_shortcode( 'mh_days', function ( $a ) {
	$for = $a['for'] ?? '';
	$n   = absint( get_theme_mod( 'refund' === $for ? 'mh_refund_days' : 'mh_report_days' ) );
	if ( 'refund' === $for ) {
		/* translators: %d: working days */
		return esc_html( $n ? sprintf( __( 'within %d working days after the report is approved', 'mediheal' ), $n ) : __( 'after the report is approved', 'mediheal' ) );
	}
	/* translators: %d: days */
	return esc_html( $n ? sprintf( __( 'at most %d days after the parcel arrives', 'mediheal' ), $n ) : __( 'as soon as possible after the parcel arrives', 'mediheal' ) );
} );

/** [mh_shipping]: kalimat ongkir dari pengaturan WooCommerce, jadi ikut berubah bila tarifnya diubah. */
add_shortcode( 'mh_shipping', function () {
	$flat  = array();
	$free  = array();
	$zones = array_map( fn( $z ) => $z['zone_id'], WC_Shipping_Zones::get_zones() );
	foreach ( array_merge( $zones, array( 0 ) ) as $z ) {
		foreach ( ( new WC_Shipping_Zone( $z ) )->get_shipping_methods( true ) as $m ) {
			if ( 'flat_rate' === $m->id ) {
				$flat[] = $m->get_option( 'cost' );
			} elseif ( 'free_shipping' === $m->id && in_array( $m->get_option( 'requires' ), array( 'min_amount', 'either' ), true ) ) {
				$free[] = $m->get_option( 'min_amount' );
			}
		}
	}
	$out = 1 === count( array_unique( $flat ) ) && is_numeric( $flat[0] )
		/* translators: %s: price */
		? sprintf( __( 'Shipping costs %s per order.', 'mediheal' ), mh_plain_price( $flat[0] ) )
		: __( 'The shipping cost is shown at checkout before you pay.', 'mediheal' );
	if ( 1 === count( array_unique( $free ) ) && (float) $free[0] > 0 ) {
		/* translators: %s: price */
		$out .= ' ' . sprintf( __( 'Shipping is free for orders of %s or more.', 'mediheal' ), mh_plain_price( $free[0] ) );
	}
	return esc_html( $out );
} );

/** [mh_pay_limit]: batas waktu bayar, sesuai pengaturan stok WooCommerce. */
add_shortcode( 'mh_pay_limit', function () {
	$m = 'yes' === get_option( 'woocommerce_manage_stock' ) ? absint( get_option( 'woocommerce_hold_stock_minutes' ) ) : 0;
	/* translators: %d: minutes */
	return esc_html( $m ? sprintf( __( 'Orders that are not paid within %d minutes are cancelled automatically.', 'mediheal' ), $m ) : __( 'Orders that are not paid can be cancelled.', 'mediheal' ) );
} );

/** [mh_contact_page]: kartu kontak dan jalan pintas bantuan. */
add_shortcode( 'mh_contact_page', function () {
	$v     = fn( $k ) => trim( (string) get_theme_mod( $k ) );
	$cards = array();
	if ( $v( 'mh_phone' ) ) {
		$d  = preg_replace( '/\D/', '', $v( 'mh_phone' ) );
		$wa = preg_match( '/^(?:62|0)?(8\d{7,12})$/', $d, $x ) ? '62' . $x[1] : '';
		$cards[] = array( 'phone', $wa ? 'WhatsApp' : __( 'Phone', 'mediheal' ), $v( 'mh_phone' ), $wa ? "https://wa.me/$wa" : 'tel:' . $d, $wa ? __( 'Chat on WhatsApp', 'mediheal' ) : __( 'Call us', 'mediheal' ) );
	}
	if ( is_email( $v( 'mh_email' ) ) ) {
		$cards[] = array( 'mail', __( 'Email', 'mediheal' ), $v( 'mh_email' ), 'mailto:' . $v( 'mh_email' ), __( 'Write an email', 'mediheal' ) );
	}
	if ( $v( 'mh_address' ) ) {
		$cards[] = array( 'pin', __( 'Address', 'mediheal' ), $v( 'mh_address' ), 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( preg_replace( '/\s+/', ' ', $v( 'mh_address' ) ) ), __( 'Open in Google Maps', 'mediheal' ) );
	}
	if ( $v( 'mh_hours' ) ) {
		$cards[] = array( 'clock', __( 'Opening hours', 'mediheal' ), $v( 'mh_hours' ), '', '' );
	}
	ob_start();
	echo mh_doc_todo(); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( $cards ) {
		echo '<ul class="mh-ct">';
		foreach ( $cards as $c ) {
			echo '<li>' . mh_icon( $c[0] ) . '<h2>' . esc_html( $c[1] ) . '</h2><p>' . nl2br( esc_html( $c[2] ) ) . '</p>' . ( $c[3] ? '<a href="' . esc_url( $c[3] ) . '"' . ( 0 === strpos( $c[3], 'http' ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $c[4] ) . '</a>' : '' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ul>';
	} else {
		echo do_shortcode( '[mh_contact]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<h2 class="mh-ct__h">' . esc_html__( 'Maybe the answer is here', 'mediheal' ) . '</h2><ul class="mh-dash__tiles">';
	foreach ( array(
		array( mh_track_url(), 'truck', __( 'Track order', 'mediheal' ), __( 'Status and tracking number', 'mediheal' ) ),
		array( mh_page_url( 'bantuan' ), 'help', __( 'Help', 'mediheal' ), __( 'Ordering, payment and delivery', 'mediheal' ) ),
		array( mh_page_url( 'pengembalian' ), 'return', __( 'Returns', 'mediheal' ), __( 'Wrong or damaged items', 'mediheal' ) ),
		array( mh_page_url( 'upload-prescription' ), 'rx', __( 'Upload Prescription', 'mediheal' ), __( 'Checked by our pharmacist', 'mediheal' ) ),
	) as $t ) {
		echo '<li><a href="' . esc_url( $t[0] ) . '">' . mh_icon( $t[1] ) . '<b>' . esc_html( $t[2] ) . '</b><span>' . esc_html( $t[3] ) . '</span></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</ul>';
	return ob_get_clean();
} );

/* Di checkout, tautan syarat membuka halamannya di tab baru, bukan menjejalkan seluruh isinya ke dalam formulir. */
add_action( 'init', fn() => remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 ), 20 );
