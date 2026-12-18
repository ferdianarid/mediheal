<?php
/**
 * Halaman kebijakan (syarat, privasi, pengembalian): kotak catatan, ringkasan syarat,
 * daftar larangan, dan halaman terkait. Teksnya tetap dari editor.
 */
defined( 'ABSPATH' ) || exit;

function mh_is_terms_page() {
	$id = (int) get_option( 'woocommerce_terms_page_id' );
	return is_page() && ( ( $id && get_the_ID() === $id ) || is_page( 'syarat-ketentuan' ) );
}

/** Paragraf tentang PIN/OTP, nomor darurat 119, atau ongkir balik menjadi kotak catatan. */
function mh_doc_notes( $html, $shipping = false ) {
	return preg_replace_callback( '#<p(?: class="wp-block-paragraph")?>(.*?)</p>#s', function ( $m ) use ( $shipping ) {
		$t = wp_strip_all_tags( $m[1] );
		if ( preg_match( '/\bOTP\b|\bPIN\b/', $t ) ) {
			return '<p class="mh-doc-note mh-doc-note--safe">' . mh_icon( 'lock' ) . '<span>' . $m[1] . '</span></p>';
		}
		if ( preg_match( '/\b119\b/', $t ) ) {
			$body = false === strpos( $m[1], 'tel:119' ) ? preg_replace( '/\b119\b/', '<a href="tel:119">119</a>', $m[1], 1 ) : $m[1];
			return '<p class="mh-doc-note mh-doc-note--urgent">' . mh_icon( 'phone' ) . '<span>' . $body . '</span></p>';
		}
		if ( $shipping && preg_match( '/ongkos kirim|ongkir|return shipping/i', $t ) ) {
			return '<p class="mh-doc-note">' . mh_icon( 'truck' ) . '<span>' . $m[1] . '</span></p>';
		}
		return $m[0];
	}, $html );
}

/** Daftar tepat di bawah judul "Yang tidak diperbolehkan" memakai tanda silang. */
function mh_doc_forbidden( $html ) {
	return preg_replace( '#(<h2[^>]*>[^<]*(?:tidak diperbolehkan|dilarang|not allowed)[^<]*</h2>\s*)<ul(?: class="wp-block-list")?>#i', '$1<ul class="wp-block-list mh-doc-no">', $html );
}

/** Ringkasan di atas Syarat dan Ketentuan; tiap poin menaut ke bagiannya. */
function mh_terms_summary( $html ) {
	$m     = 'yes' === get_option( 'woocommerce_manage_stock' ) ? absint( get_option( 'woocommerce_hold_stock_minutes' ) ) : 0;
	$to    = fn( $id ) => false !== strpos( $html, 'id="' . $id . '"' ) ? '#' . $id : '';
	$items = array(
		array( 'user', __( 'Order with an account', 'mediheal' ), __( 'Use correct details so your order can be delivered.', 'mediheal' ), $to( 'akun' ) ),
		/* translators: %d: minutes */
		array( 'card', $m ? sprintf( __( 'Pay within %d minutes', 'mediheal' ), $m ) : __( 'Pay at checkout', 'mediheal' ), __( 'Unpaid orders are cancelled automatically.', 'mediheal' ), $to( 'pembayaran' ) ),
		array( 'rx', __( 'Prescription medicines need a prescription', 'mediheal' ), __( 'A pharmacist checks it before we send the order.', 'mediheal' ), $to( 'obat-dan-resep' ) ),
		array( 'return', __( 'A problem with an item?', 'mediheal' ), __( 'We replace it or refund you in full.', 'mediheal' ), home_url( '/pengembalian/' ) ),
	);
	$out = '<section class="mh-doc-sum" aria-labelledby="mh-doc-sum"><h2 id="mh-doc-sum">' . esc_html__( 'In short', 'mediheal' ) . '</h2><ul>';
	foreach ( $items as $i ) {
		$body = '<span class="mh-doc-sum__ico">' . mh_icon( $i[0] ) . '</span><span><strong>' . esc_html( $i[1] ) . '</strong><span>' . esc_html( $i[2] ) . '</span></span>';
		$out .= '<li>' . ( $i[3] ? '<a href="' . esc_url( $i[3] ) . '">' . $body . mh_icon( 'chevron', 'mh-doc-sum__go' ) . '</a>' : '<div>' . $body . '</div>' ) . '</li>';
	}
	$out .= '</ul><p>' . esc_html__( 'This summary helps you read faster. The full terms below are what apply.', 'mediheal' ) . '</p></section>';
	return preg_replace( '#</p>#', '</p>' . $out, $html, 1 );
}

/** Kartu ke halaman informasi lain di akhir dokumen. */
function mh_doc_related() {
	$here = get_the_ID();
	$out  = '';
	foreach ( array(
		array( 'bantuan', 'help', __( 'Help', 'mediheal' ), __( 'Answers to common questions', 'mediheal' ) ),
		array( 'pengembalian', 'return', __( 'Returns', 'mediheal' ), __( 'Wrong, damaged or missing items', 'mediheal' ) ),
		array( 'syarat-ketentuan', 'check', __( 'Terms and conditions', 'mediheal' ), __( 'The rules for ordering from us', 'mediheal' ) ),
		array( 'kebijakan-privasi', 'lock', __( 'Privacy policy', 'mediheal' ), __( 'How we look after your data', 'mediheal' ) ),
		array( 'kontak', 'mail', __( 'Contact us', 'mediheal' ), __( 'Send a message to our team', 'mediheal' ) ),
	) as $r ) {
		$p = get_page_by_path( $r[0] );
		if ( ! $p || 'publish' !== $p->post_status || (int) $p->ID === (int) $here ) {
			continue;
		}
		$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '"><span class="mh-doc-sum__ico">' . mh_icon( $r[1] ) . '</span><span><strong>' . esc_html( $r[2] ) . '</strong><span>' . esc_html( $r[3] ) . '</span></span></a></li>';
	}
	return $out ? '<nav class="mh-doc-rel" aria-labelledby="mh-doc-rel"><h2 id="mh-doc-rel">' . esc_html__( 'Related pages', 'mediheal' ) . '</h2><ul>' . $out . '</ul></nav>' : '';
}
