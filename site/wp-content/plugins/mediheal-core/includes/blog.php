<?php
/**
 * Blog: kartu artikel, lama baca, daftar isi artikel, dan produk terkait.
 * Templatnya di tema: home.php (daftar), archive.php (kategori), single.php (artikel).
 */
defined( 'ABSPATH' ) || exit;

/** Halaman daftar blog (Pengaturan > Membaca > Halaman pos). */
function mh_blog_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : home_url( '/blog/' );
}

function mh_is_blog() {
	return is_home() || is_category() || is_tag() || is_singular( 'post' ) || ( is_archive() && 'post' === get_post_type() );
}

/** Lama baca dalam menit, sekitar 200 kata per menit. */
function mh_read_minutes( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

function mh_post_meta_line( $post = null ) {
	/* translators: %d: minutes */
	return '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time><span aria-hidden="true">·</span><span>' . esc_html( sprintf( _n( '%d min read', '%d min read', mh_read_minutes( $post ), 'mediheal' ), mh_read_minutes( $post ) ) ) . '</span>';
}

function mh_post_cat( $post = null ) {
	$c = get_the_category( $post ? $post->ID : 0 );
	return $c ? $c[0] : null;
}

/** Kartu artikel. $big: kartu utama mendatar di atas daftar. */
function mh_post_card( $post, $big = false, $level = 'h2' ) {
	$cat = mh_post_cat( $post );
	$url = get_permalink( $post );
	// phpcs:disable WordPress.Security.EscapeOutput
	echo '<article class="mh-pc' . ( $big ? ' mh-pc--big' : '' ) . '">';
	echo '<a class="mh-pc__img" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . ( has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, $big ? 'large' : 'medium_large', array( 'loading' => $big ? 'eager' : 'lazy', 'alt' => '' ) ) : '<span class="mh-pc__ph">' . mh_icon( 'rx' ) . '</span>' ) . '</a>';
	echo '<div class="mh-pc__body">';
	if ( $cat ) {
		echo '<span class="mh-pc__cat">' . esc_html( $cat->name ) . '</span>';
	}
	echo "<$level class=\"mh-pc__title\"><a href=\"" . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . "</a></$level>";
	if ( $big || has_excerpt( $post ) ) {
		echo '<p class="mh-pc__ex">' . esc_html( wp_trim_words( get_the_excerpt( $post ), $big ? 40 : 22 ) ) . '</p>';
	}
	echo '<p class="mh-pc__meta">' . mh_post_meta_line( $post ) . '</p>';
	if ( $big ) {
		echo '<a class="mh-pc__go" href="' . esc_url( $url ) . '" aria-hidden="true" tabindex="-1">' . esc_html__( 'Read article', 'mediheal' ) . mh_icon( 'arrow' ) . '</a>';
	}
	echo '</div></article>';
	// phpcs:enable
}

/** Pilihan kategori di atas daftar artikel. */
function mh_blog_chips() {
	$cats = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
	if ( ! $cats ) {
		return;
	}
	$now = is_category() ? get_queried_object_id() : 0;
	echo '<nav class="mh-blog__chips" aria-label="' . esc_attr__( 'Article topics', 'mediheal' ) . '"><a href="' . esc_url( mh_blog_url() ) . '"' . ( $now ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'All articles', 'mediheal' ) . '</a>';
	foreach ( $cats as $c ) {
		echo '<a href="' . esc_url( get_category_link( $c ) ) . '"' . ( $now === $c->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $c->name ) . ' <span>' . (int) $c->count . '</span></a>';
	}
	echo '</nav>';
}

/* ---------- Isi artikel: daftar isi dan catatan di akhir ---------- */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$toc  = '';
	$html = preg_replace_callback( '#<h2([^>]*)>(.*?)</h2>#s', function ( $m ) use ( &$toc ) {
		$t    = wp_strip_all_tags( $m[2] );
		$id   = preg_match( '/\bid="([^"]+)"/', $m[1], $x ) ? $x[1] : sanitize_title( $t );
		$toc .= '<li><a href="#' . esc_attr( $id ) . '">' . esc_html( $t ) . '</a></li>';
		return '<h2' . ( empty( $x[1] ) ? ' id="' . esc_attr( $id ) . '"' : '' ) . $m[1] . '>' . $m[2] . '</h2>';
	}, $html );
	$note = '<aside class="mh-art__note">' . mh_icon( 'rx' ) . '<div><p><strong>' . esc_html__( 'General information, not a diagnosis.', 'mediheal' ) . '</strong> ' . esc_html__( 'Every body is different. Ask a doctor or pharmacist before starting, stopping or combining medicines, and call 119 in an emergency.', 'mediheal' ) . '</p><button type="button" class="mh-btn mh-btn--green mh-btn--sm" data-mh-chat-open>' . mh_icon( 'chat' ) . esc_html__( 'Ask a pharmacist', 'mediheal' ) . '</button></div></aside>';
	$side = $toc ? '<nav class="mh-legal__toc" aria-label="' . esc_attr__( 'In this article', 'mediheal' ) . '"><details><summary>' . esc_html__( 'In this article', 'mediheal' ) . '</summary><ol>' . $toc . '</ol></details><script>if(matchMedia("(min-width:1000px)").matches)document.querySelector(".mh-legal__toc details").open=true</script></nav>' : '';
	return '<div class="mh-legal mh-legal--art' . ( $toc ? '' : ' mh-legal--solo' ) . '">' . $side . '<div class="mh-legal__body mh-art__body">' . $html . $note . '</div>' . ( $toc ? '<button type="button" class="mh-legal__jump" hidden data-mh-toc-jump>' . mh_icon( 'menu' ) . '<span>' . esc_html__( 'In this article', 'mediheal' ) . '</span></button>' : '' ) . '</div>';
}, 20 );

/* ---------- Produk terkait ---------- */
function mh_post_products( $post_id ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, '_mh_products', true ) ) ) );
	return array_values( array_filter( array_map( 'wc_get_product', $ids ), fn( $p ) => $p && $p->is_visible() ) );
}

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'mh-post-products', __( 'Related products', 'mediheal' ), function ( $post ) {
		wp_nonce_field( 'mh_post_products', 'mh_post_products_nonce' );
		echo '<p><label for="mh-post-products">' . esc_html__( 'Product IDs, separated by commas. Shown under the article.', 'mediheal' ) . '</label></p><input type="text" class="widefat" id="mh-post-products" name="mh_post_products" value="' . esc_attr( get_post_meta( $post->ID, '_mh_products', true ) ) . '">';
	}, 'post', 'side' );
} );

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['mh_post_products_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mh_post_products_nonce'] ), 'mh_post_products' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['mh_post_products'] ?? '' ) ) ) ) );
	update_post_meta( $id, '_mh_products', implode( ',', $ids ) );
} );

/** Kotak "Bagikan": salin tautan dan WhatsApp. */
function mh_post_share() {
	$url = get_permalink();
	return '<div class="mh-art__share"><span>' . esc_html__( 'Share', 'mediheal' ) . '</span><a class="mh-art__sh" href="https://wa.me/?text=' . rawurlencode( get_the_title() . ' ' . $url ) . '" target="_blank" rel="noopener">' . mh_icon( 'chat' ) . 'WhatsApp</a><button type="button" class="mh-art__sh" data-mh-copy="' . esc_url( $url ) . '">' . mh_icon( 'link' ) . '<span>' . esc_html__( 'Copy link', 'mediheal' ) . '</span></button></div>';
}
