<?php
/**
 * Jalan keluar saat halaman atau produk tidak ditemukan: tebakan ejaan dari kata-kata di katalog,
 * produk yang cocok dengan kata dari alamat atau pencarian, dan daftar kategori.
 */
defined( 'ABSPATH' ) || exit;

/** Kata yang tidak membantu mencari produk. */
function mh_stop_words() {
	return array( 'obat', 'dan', 'untuk', 'yang', 'dengan', 'the', 'and', 'for', 'html', 'htm', 'php', 'asp', 'www', 'index', 'page', 'halaman', 'product', 'products', 'produk', 'category', 'kategori', 'product-category', 'tag', 'feed', 'amp', 'shop', 'belanja' );
}

/** Kata huruf kecil tanpa aksen, minimal 3 huruf, tanpa angka saja. */
function mh_words( $text ) {
	$text = remove_accents( mb_strtolower( wp_strip_all_tags( (string) $text ) ) );
	return array_values( array_filter( preg_split( '/[^a-z0-9]+/', $text ), fn( $x ) => strlen( $x ) >= 3 && ! ctype_digit( $x ) ) );
}

/** Kosakata katalog dari nama produk dan kategori; disimpan sampai katalog berubah. */
function mh_catalog_words() {
	$w = get_transient( 'mh_catalog_words' );
	if ( is_array( $w ) ) {
		return $w;
	}
	$text = implode( ' ', wp_list_pluck( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 2000 ) ), 'post_title' ) );
	$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'fields' => 'names' ) );
	$text .= ' ' . implode( ' ', is_array( $cats ) ? $cats : array() );
	$w     = array_values( array_diff( array_unique( mh_words( $text ) ), mh_stop_words() ) );
	set_transient( 'mh_catalog_words', $w, DAY_IN_SECONDS );
	return $w;
}
foreach ( array( 'save_post_product', 'deleted_post', 'created_product_cat', 'edited_product_cat', 'delete_product_cat' ) as $mh_h ) {
	add_action( $mh_h, fn() => delete_transient( 'mh_catalog_words' ) );
}

/**
 * Tebakan ejaan: tiap kata yang tidak ada di katalog diganti kata katalog yang paling mirip.
 * Kosong bila tidak ada yang perlu diganti.
 */
function mh_spell_guess( $q ) {
	$vocab = mh_catalog_words();
	$set   = array_flip( $vocab );
	$out   = array();
	$fixed = false;
	foreach ( array_slice( mh_words( $q ), 0, 6 ) as $w ) {
		// Sudah ada di katalog, atau awal dari kata katalog (pencarian akan menemukannya).
		$known = isset( $set[ $w ] ) || in_array( $w, mh_stop_words(), true );
		foreach ( $known || strlen( $w ) < 4 ? array() : $vocab as $v ) {
			if ( 0 === strpos( $v, $w ) ) {
				$known = true;
				break;
			}
		}
		if ( $known ) {
			$out[] = $w;
			continue;
		}
		$max  = strlen( $w ) <= 4 ? 1 : ( strlen( $w ) <= 8 ? 2 : 3 );
		$best = '';
		$dist = $max + 1;
		foreach ( $vocab as $v ) {
			if ( abs( strlen( $v ) - strlen( $w ) ) > $max ) {
				continue;
			}
			$d = levenshtein( $w, $v );
			if ( $d < $dist ) {
				$best = $v;
				$dist = $d;
			}
		}
		if ( $best ) {
			$fixed = true;
		}
		$out[] = $best ? $best : $w;
	}
	return $fixed ? implode( ' ', $out ) : '';
}

/** Produk yang cocok dengan salah satu kata, paling banyak $limit. */
function mh_products_for( $q, $limit = 4 ) {
	$ids = array();
	foreach ( array_slice( array_diff( mh_words( $q ), mh_stop_words() ), 0, 5 ) as $w ) {
		$ids = array_merge( $ids, get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 's' => $w, 'fields' => 'ids', 'numberposts' => $limit ) ) );
	}
	$ids = array_slice( array_unique( $ids ), 0, $limit );
	return $ids ? mh_query_products( 'manual', $limit, $ids ) : array();
}

/** Lengkapi daftar produk sampai $limit dengan produk sekategori, lalu yang paling laris. */
function mh_fill_related( $list, $limit = 4 ) {
	$have = array_map( fn( $p ) => $p->get_id(), $list );
	$cats = array_unique( array_merge( array(), ...array_map( fn( $p ) => $p->get_category_ids(), $list ) ) );
	$more = count( $have ) < $limit && $cats ? get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => $limit, 'post__not_in' => $have, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $cats ) ), 'meta_key' => 'total_sales', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	$ids  = array_slice( array_merge( $have, $more ), 0, $limit );
	foreach ( count( $ids ) < $limit ? mh_query_products( 'best', $limit * 2 ) : array() as $p ) {
		if ( count( $ids ) < $limit && ! in_array( $p->get_id(), $ids, true ) ) {
			$ids[] = $p->get_id();
		}
	}
	return mh_query_products( 'manual', $limit, $ids );
}

/** Kata dari alamat yang tidak ditemukan, misalnya /obat-flu-anak/ menjadi "flu anak". */
function mh_404_terms() {
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$segs = array_filter( explode( '/', urldecode( $path ) ) );
	$last = array_slice( $segs, -2 );
	return implode( ' ', array_slice( array_values( array_diff( mh_words( implode( ' ', $last ) ), mh_stop_words() ) ), 0, 4 ) );
}

function mh_search_url( $q ) {
	return add_query_arg( array( 's' => $q, 'post_type' => 'product' ), home_url( '/' ) );
}

/** Kartu kategori bergambar, sama seperti di beranda. */
function mh_category_tiles( $limit = 6 ) {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ), 'number' => $limit ) );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$h = '<div class="mh-cats">';
	foreach ( $terms as $t ) {
		$id  = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		$img = $id ? wp_get_attachment_image( $id, 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : wc_placeholder_img();
		$h  .= '<a class="mh-cat" href="' . esc_url( get_term_link( $t ) ) . '"><span class="mh-cat__img">' . $img . '</span><span class="mh-cat__name">' . esc_html( $t->name ) . '</span></a>';
	}
	return $h . '</div>';
}

/** Kategori sebagai tombol kecil, untuk hasil pencarian kosong. */
function mh_category_chips() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$h = '<nav class="mh-empty__cats" aria-label="' . esc_attr__( 'Categories', 'mediheal' ) . '"><span>' . esc_html__( 'Or browse a category:', 'mediheal' ) . '</span>';
	foreach ( $terms as $t ) {
		$h .= '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
	}
	return $h . '</nav>';
}
