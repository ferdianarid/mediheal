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

function mh_is_privacy_page() {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	return is_page() && ( ( $id && get_the_ID() === $id ) || is_page( 'kebijakan-privasi' ) );
}

/** Ikon pertama yang kata kuncinya cocok dengan teks. */
function mh_doc_pick_icon( $text, $map, $fallback = 'check' ) {
	foreach ( $map as $re => $icon ) {
		if ( preg_match( '/' . $re . '/iu', $text ) ) {
			return $icon;
		}
	}
	return $fallback;
}

/**
 * Tabel kebijakan: tiap sel diberi label kolomnya (dipakai di HP saat tabel jadi tumpukan),
 * kolom pertama diberi ikon, dan kolom "lama disimpan" menjadi lencana.
 */
function mh_doc_tables( $html ) {
	return preg_replace_callback( '#<table([^>]*)>(.*?)</table>#s', function ( $t ) {
		preg_match_all( '#<th[^>]*>(.*?)</th>#s', $t[2], $th );
		$heads = array_map( 'wp_strip_all_tags', $th[1] );
		$time  = $heads && preg_match( '/lama|disimpan|duration|kept/i', end( $heads ) );
		$body  = preg_replace_callback( '#<tr>(.*?)</tr>#s', function ( $r ) use ( $heads, $time ) {
			if ( false === strpos( $r[1], '<td' ) ) {
				return $r[0];
			}
			$i = 0;
			$n = substr_count( $r[1], '<td' );
			return '<tr>' . preg_replace_callback( '#<td([^>]*)>(.*?)</td>#s', function ( $c ) use ( &$i, $n, $heads, $time ) {
				$label = $heads[ $i ] ?? '';
				$inner = $c[2];
				if ( 0 === $i ) {
					$icon  = mh_doc_pick_icon( wp_strip_all_tags( $inner ), array( 'akun|account|masuk|sign' => 'user', 'memesan|order' => 'basket', 'bayar|pay' => 'card', 'resep|prescri' => 'rx', 'ulasan|review' => 'star', 'keranjang|cart' => 'basket', 'kota|city|kirim' => 'pin', 'wishlist' => 'heart', 'situs|site|kunjungan|visit' => 'search' ), '' );
					$inner = $icon ? '<span class="mh-doc-tbl__ico">' . mh_icon( $icon ) . '</span>' . $inner : $inner;
				} elseif ( $time && $i === $n - 1 ) {
					$inner = '<span class="mh-doc-tbl__time">' . mh_icon( 'clock' ) . '<span>' . $inner . '</span></span>';
				}
				++$i;
				return '<td' . $c[1] . ( '' !== $label && $i > 1 ? ' data-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $inner . '</td>';
			}, $r[1] ) . '</tr>';
		}, $t[2] );
		$attr = false !== strpos( $t[1], 'class="' ) ? str_replace( 'class="', 'class="mh-doc-tbl ', $t[1] ) : $t[1] . ' class="mh-doc-tbl"';
		return '<table' . $attr . '>' . $body . '</table>';
	}, $html );
}

/** Daftar tepat di bawah judul yang cocok dengan $re. $fn menerima dan mengembalikan HTML daftar. */
function mh_doc_list_after( $html, $re, $fn ) {
	return preg_replace_callback( '#(<h2[^>]*>(?:(?!</h2>).)*(?:' . $re . ')(?:(?!</h2>).)*</h2>(?:\s*<p[^>]*>.*?</p>)?\s*)(<ul[^>]*>.*?</ul>)#isu', fn( $m ) => $m[1] . $fn( $m[2] ), $html, 1 );
}

/** Butir daftar menjadi kartu berikon. Teks tebal di awal butir menjadi judul kartu. */
function mh_doc_cards( $ul, $map, $class = '' ) {
	return preg_replace_callback( '#<ul[^>]*>(.*?)</ul>#s', function ( $u ) use ( $map, $class ) {
		$items = preg_replace_callback( '#<li>(.*?)</li>#s', function ( $l ) use ( $map ) {
			$text = $l[1];
			$head = '';
			if ( preg_match( '#^\s*<strong>(.*?)</strong>\s*:?\s*(.*)$#s', $text, $s ) ) {
				$head = '<strong>' . rtrim( $s[1], ': ' ) . '</strong>';
				$text = $s[2];
			}
			// Butir dari kalimat berantai ("...;") dirapikan menjadi kalimat sendiri tanpa tanda baca akhir.
			$text = ucfirst( $head ? rtrim( trim( $text ), ';' ) : rtrim( trim( $text ), ';.' ) );
			return '<li><span class="mh-doc-sum__ico">' . mh_icon( mh_doc_pick_icon( wp_strip_all_tags( $l[1] ), $map ) ) . '</span><span>' . $head . '<span>' . $text . '</span></span></li>';
		}, $u[1] );
		return '<ul class="wp-block-list mh-doc-cards' . $class . '">' . $items . '</ul>';
	}, $ul );
}

/** Kebijakan privasi: janji singkat di atas, daftar menjadi kartu, dan tombol untuk mengatur data. */
function mh_privacy_enhance( $html ) {
	$ids = array();
	preg_match_all( '#<h2[^>]*id="([^"]+)"[^>]*>(.*?)</h2>#s', $html, $h, PREG_SET_ORDER );
	foreach ( $h as $x ) {
		$ids[ $x[1] ] = wp_strip_all_tags( $x[2] );
	}
	$find = function ( $re ) use ( $ids ) {
		foreach ( $ids as $id => $t ) {
			if ( preg_match( '/' . $re . '/iu', $t ) ) {
				return '#' . $id;
			}
		}
		return '';
	};

	// Daftar pertama setelah pembuka menjadi tiga janji yang menaut ke bagiannya.
	$html = preg_replace_callback( '#^(.*?</p>\s*)(<ul[^>]*>(.*?)</ul>)#s', function ( $m ) use ( $find ) {
		preg_match_all( '#<li>(.*?)</li>#s', $m[3], $li );
		$out = '';
		foreach ( $li[1] as $item ) {
			$t = wp_strip_all_tags( $item );
			if ( preg_match( '/menjual|jual|sell|iklan|advert/i', $t ) ) {
				$p = array( 'verified', $find( 'cookie' ) );
			} elseif ( preg_match( '/hapus|perbaiki|memperbaiki|melihat|delete|correct|rights/i', $t ) ) {
				$p = array( 'user', $find( '^hak|rights' ) );
			} else {
				$p = array( 'lock', $find( 'kumpulkan|collect' ) );
			}
			$body = '<span class="mh-doc-sum__ico">' . mh_icon( $p[0] ) . '</span><span>' . $item . '</span>';
			$out .= '<li>' . ( $p[1] ? '<a href="' . esc_url( $p[1] ) . '">' . $body . mh_icon( 'chevron', 'mh-doc-sum__go' ) . '</a>' : '<div>' . $body . '</div>' ) . '</li>';
		}
		return $m[1] . '<section class="mh-doc-sum mh-doc-sum--promise" aria-labelledby="mh-doc-sum"><h2 id="mh-doc-sum">' . esc_html__( 'Our promise', 'mediheal' ) . '</h2><ul>' . $out . '</ul></section>';
	}, $html, 1 );

	$html = mh_doc_list_after( $html, 'kesehatan|health', fn( $ul ) => preg_replace( '#^<ul[^>]*>#', '<ul class="wp-block-list mh-doc-ok">', $ul ) );
	$html = mh_doc_list_after( $html, 'menerima|receives|share', fn( $ul ) => mh_doc_cards( $ul, array( 'kurir|courier' => 'truck', 'bayar|payment|midtrans' => 'card', 'server|email' => 'mail', 'instansi|authorit|hukum|law' => 'verified' ) ) );
	$html = mh_doc_list_after( $html, 'berapa lama|how long', fn( $ul ) => mh_doc_cards( $ul, array( 'akun|account' => 'user', 'pesanan|order' => 'basket', 'resep|prescri' => 'rx' ), ' mh-doc-cards--rows' ) );
	$html = mh_doc_list_after( $html, 'hak anda|your rights', fn( $ul ) => mh_doc_cards( $ul, array( 'mengetahui|salinan|copy|know' => 'search', 'memperbaiki|correct' => 'user', 'menghapus|hapus|delete|berhenti' => 'trash', 'menarik|withdraw' => 'return', 'keberatan|keluhan|complain' => 'mail' ) ) . mh_privacy_actions() );
	return $html;
}

/** Tombol untuk mengubah data sendiri atau mengirim permintaan data pribadi. */
function mh_privacy_actions() {
	$acc  = wc_get_page_permalink( 'myaccount' );
	$out  = '<div class="mh-doc-act"><div><strong>' . esc_html__( 'Manage your data', 'mediheal' ) . '</strong><span>' . esc_html__( 'Change your details yourself, or ask us for a copy, a correction or deletion.', 'mediheal' ) . '</span></div><p>';
	$out .= '<a class="mh-btn mh-btn--ghost mh-btn--sm" href="' . esc_url( wc_get_endpoint_url( 'edit-account', '', $acc ) ) . '">' . mh_icon( 'user' ) . esc_html__( 'Profile and password', 'mediheal' ) . '</a>';
	$out .= '<a class="mh-btn mh-btn--ghost mh-btn--sm" href="' . esc_url( wc_get_endpoint_url( 'edit-address', '', $acc ) ) . '">' . mh_icon( 'pin' ) . esc_html__( 'Addresses', 'mediheal' ) . '</a>';
	$out .= '<a class="mh-btn mh-btn--green mh-btn--sm" href="' . esc_url( add_query_arg( 'topik', 'privacy', home_url( '/kontak/' ) ) . '#kirim-pesan' ) . '">' . mh_icon( 'mail' ) . esc_html__( 'Send a data request', 'mediheal' ) . '</a>';
	return $out . '</p></div>';
}
