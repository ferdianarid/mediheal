<?php
/**
 * Halaman Bantuan: isi tetap ditulis di editor (judul H2 + blok Details),
 * lalu disusun ulang menjadi pencarian, daftar topik, dan kartu pertanyaan.
 */
defined( 'ABSPATH' ) || exit;

/** Ikon untuk judul topik, ditebak dari katanya. */
function mh_faq_icon( $title ) {
	$t = strtolower( $title );
	foreach ( array(
		'resep'   => 'rx',
		'obat'    => 'rx',
		'bayar'   => 'card',
		'payment' => 'card',
		'kirim'   => 'truck',
		'ngirim'  => 'truck',
		'antar'   => 'truck',
		'ship'    => 'truck',
		'akun'    => 'user',
		'account' => 'user',
		'masalah' => 'return',
		'kembali' => 'return',
		'return'  => 'return',
		'mesan'   => 'basket',
		'pesan'   => 'basket',
		'order'   => 'basket',
	) as $word => $icon ) {
		if ( false !== strpos( $t, $word ) ) {
			return $icon;
		}
	}
	return 'help';
}

/** Pertanyaan yang ditampilkan sebagai "Sering ditanyakan", bila ada di halaman. */
function mh_faq_popular() {
	return apply_filters( 'mh_faq_popular', array( 'berapa-ongkirnya', 'berapa-lama-batas-waktu-membayar', 'bagaimana-cara-mengirim-resep', 'bisakah-pesanan-diubah-atau-dibatalkan' ) );
}

/** Susun isi halaman Bantuan. $html sudah melewati blok dan shortcode. */
function mh_faq_render( $html ) {
	$parts    = preg_split( '#(<h2[^>]*>.*?</h2>)#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$intro    = trim( (string) array_shift( $parts ) );
	$sections = array();
	$ids      = array();
	$uniq     = function ( $id ) use ( &$ids ) {
		$base = $id ?: 'q';
		for ( $n = 2; isset( $ids[ $id ] ) || '' === $id; $n++ ) {
			$id = $base . '-' . $n;
		}
		$ids[ $id ] = 1;
		return $id;
	};
	for ( $i = 0; $i < count( $parts ); $i += 2 ) {
		$title = trim( wp_strip_all_tags( $parts[ $i ] ) );
		$id    = $uniq( preg_match( '/\bid="([^"]+)"/', $parts[ $i ], $x ) ? $x[1] : sanitize_title( $title ) );
		$qs    = array();
		$rest  = preg_replace_callback( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#s', function ( $m ) use ( &$qs, $uniq ) {
			$q    = trim( $m[1] );
			$qs[] = array( $q, trim( $m[2] ), $uniq( sanitize_title( wp_strip_all_tags( $q ) ) ) );
			return '';
		}, $parts[ $i + 1 ] ?? '' );
		$sections[] = array( $title, $id, $qs, trim( $rest ) );
	}
	if ( ! $sections ) {
		return $html;
	}

	$all = array();
	foreach ( $sections as $s ) {
		foreach ( $s[2] as $q ) {
			$all[ $q[2] ] = $q[0];
		}
	}

	/* Pencarian (muncul bila JavaScript jalan) dan pertanyaan populer. */
	$pop = '';
	foreach ( mh_faq_popular() as $pid ) {
		if ( isset( $all[ $pid ] ) ) {
			$pop .= '<li><a href="#' . esc_attr( $pid ) . '" data-mh-faq-open>' . wp_kses_post( $all[ $pid ] ) . '</a></li>';
		}
	}
	$out  = '<div class="mh-faq" data-mh-faq>' . mh_doc_todo();
	$out .= '<div class="mh-faq__find">'
		. '<form class="mh-faq__search" role="search" hidden data-mh-faq-search>'
		. '<label for="mh-faq-q">' . esc_html__( 'Search the answers', 'mediheal' ) . '</label>'
		. '<div class="mh-faq__box">' . mh_icon( 'search' )
		. '<input id="mh-faq-q" type="search" autocomplete="off" enterkeyhint="search" placeholder="' . esc_attr__( 'For example shipping or prescription', 'mediheal' ) . '" data-mh-faq-q>'
		. '<button type="button" class="mh-faq__clear" hidden data-mh-faq-clear aria-label="' . esc_attr__( 'Clear search', 'mediheal' ) . '">' . mh_icon( 'close' ) . '</button></div>'
		. '<p class="mh-faq__status" role="status" aria-live="polite" data-mh-faq-status></p></form>'
		. ( $pop ? '<div class="mh-faq__popular" data-mh-faq-popular><p>' . esc_html__( 'Frequently asked', 'mediheal' ) . '</p><ul>' . $pop . '</ul></div>' : '' )
		. '</div>';

	/* Daftar topik: kolom samping di layar lebar, baris geser di HP. */
	$nav = '';
	foreach ( $sections as $s ) {
		$nav .= '<li><a href="#' . esc_attr( $s[1] ) . '" data-mh-faq-topic>' . mh_icon( mh_faq_icon( $s[0] ) ) . '<span>' . esc_html( $s[0] ) . '</span>'
			. ( $s[2] ? '<small>' . count( $s[2] ) . '</small>' : '' ) . '</a></li>';
	}
	$out .= '<div class="mh-faq__wrap"><nav class="mh-faq__nav" aria-label="' . esc_attr__( 'Help topics', 'mediheal' ) . '"><p>' . esc_html__( 'Topics', 'mediheal' ) . '</p><ul>' . $nav . '</ul></nav><div class="mh-faq__main">';
	$out .= $intro ? '<div class="mh-faq__intro">' . $intro . '</div>' : '';

	foreach ( $sections as $s ) {
		$out .= '<section class="mh-faq__sec" id="' . esc_attr( $s[1] ) . '" aria-labelledby="' . esc_attr( $s[1] ) . '-t" data-mh-faq-sec>'
			. '<h2 id="' . esc_attr( $s[1] ) . '-t"><span class="mh-faq__ico">' . mh_icon( mh_faq_icon( $s[0] ) ) . '</span>' . esc_html( $s[0] ) . '</h2>'
			. ( $s[3] ? '<div class="mh-faq__note">' . $s[3] . '</div>' : '' );
		foreach ( $s[2] as $q ) {
			$out .= '<details class="mh-faq__q" id="' . esc_attr( $q[2] ) . '" data-mh-faq-q-item>'
				. '<summary><span>' . wp_kses_post( $q[0] ) . '</span>' . mh_icon( 'chevron' ) . '</summary>'
				. '<div class="mh-faq__a">' . $q[1] . '</div></details>';
		}
		$out .= '</section>';
	}

	$ask = add_query_arg( 'topik', 'other', home_url( '/kontak/' ) ) . '#kirim-pesan';
	$out .= '<div class="mh-faq__none" hidden data-mh-faq-none>' . mh_icon( 'search' )
		/* translators: %s: search words */
		. '<h2>' . sprintf( esc_html__( 'No answer for %s yet', 'mediheal' ), '<q data-mh-faq-word></q>' ) . '</h2>'
		. '<p>' . esc_html__( 'Try another word, or ask us directly. We reply by email or WhatsApp.', 'mediheal' ) . '</p>'
		. '<div><a class="mh-btn mh-btn--green mh-btn--sm" href="' . esc_url( $ask ) . '" data-mh-faq-ask>' . esc_html__( 'Ask us', 'mediheal' ) . '</a>'
		. '<button type="button" class="mh-faq__link" data-mh-faq-clear>' . esc_html__( 'Show all questions', 'mediheal' ) . '</button></div></div>';

	/* Jalan keluar bila jawaban tidak ketemu. */
	$wa   = function_exists( 'mh_wa_number' ) ? mh_wa_number( get_theme_mod( 'mh_phone' ) ) : '';
	$out .= '<aside class="mh-faq__more"><span class="mh-faq__ico">' . mh_icon( 'mail' ) . '</span><div><h2>' . esc_html__( 'Still need help?', 'mediheal' ) . '</h2>'
		. '<p>' . esc_html__( 'Send us your question. A pharmacist or our team will reply by email or WhatsApp.', 'mediheal' ) . '</p></div>'
		. '<div class="mh-faq__acts"><a class="mh-btn mh-btn--lime mh-btn--sm" href="' . esc_url( home_url( '/kontak/#kirim-pesan' ) ) . '">' . esc_html__( 'Send a message', 'mediheal' ) . '</a>'
		. ( $wa ? '<a class="mh-btn mh-btn--ghost mh-btn--sm" href="' . esc_url( 'https://wa.me/' . $wa ) . '" target="_blank" rel="noopener">' . esc_html__( 'Chat on WhatsApp', 'mediheal' ) . '</a>' : '' )
		. '</div></aside>';

	return $out . '</div></div></div>';
}
