<?php
/**
 * Halaman belanja: chip kategori, filter promo dan harga, urutan, dan ubah jumlah langsung di kartu.
 * Semua filter berupa tautan biasa, jadi bisa dibagikan dan tetap jalan tanpa JavaScript.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Jumlah di kartu ---------- */

/** Isi keranjang per produk sederhana: [id => jumlah]. Dibaca skrip untuk menampilkan tombol jumlah di kartu. */
function mh_cart_items() {
	$n = array();
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $i ) {
		if ( empty( $i['variation_id'] ) ) {
			$n[ $i['product_id'] ] = ( $n[ $i['product_id'] ] ?? 0 ) + $i['quantity'];
		}
	}
	return $n;
}

function mh_ajax_qty() {
	check_ajax_referer( 'mediheal', 'nonce' );
	$p   = wc_get_product( absint( $_POST['product_id'] ?? 0 ) );
	$qty = absint( $_POST['qty'] ?? 0 );
	if ( ! $p || ! WC()->cart ) {
		wp_send_json_error();
	}
	$max = $p->is_sold_individually() ? 1 : $p->get_max_purchase_quantity();
	$qty = $max > 0 ? min( $qty, $max ) : $qty;
	$key = '';
	foreach ( WC()->cart->get_cart() as $k => $i ) {
		if ( $i['product_id'] === $p->get_id() && empty( $i['variation_id'] ) ) {
			$key = $k;
			break;
		}
	}
	if ( $key ) {
		WC()->cart->set_quantity( $key, $qty );
	} elseif ( $qty && ! WC()->cart->add_to_cart( $p->get_id(), $qty ) ) {
		wc_clear_notices();
		wp_send_json_error();
	}
	wp_send_json_success( array( 'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array() ), 'hash' => WC()->cart->get_cart_hash() ) );
}
add_action( 'wp_ajax_mh_qty', 'mh_ajax_qty' );
add_action( 'wp_ajax_nopriv_mh_qty', 'mh_ajax_qty' );

/* ---------- Filter ---------- */

// Kolom harga yang dikosongkan terkirim sebagai teks kosong, dan WooCommerce membacanya sebagai 0.
add_action( 'init', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	foreach ( array( 'min_price', 'max_price' ) as $k ) {
		if ( isset( $_GET[ $k ] ) && ( ! is_numeric( $_GET[ $k ] ) || $_GET[ $k ] <= 0 ) ) {
			unset( $_GET[ $k ] );
		}
	}
	if ( isset( $_GET['min_price'], $_GET['max_price'] ) && (float) $_GET['min_price'] > (float) $_GET['max_price'] ) {
		list( $_GET['min_price'], $_GET['max_price'] ) = array( $_GET['max_price'], $_GET['min_price'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	// phpcs:enable
}, 1 );

function mh_shop_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
	return array_filter( array(
		'promo'     => empty( $_GET['promo'] ) ? 0 : 1,
		'min_price' => (float) ( $_GET['min_price'] ?? 0 ),
		'max_price' => (float) ( $_GET['max_price'] ?? 0 ),
	) );
	// phpcs:enable
}
add_action( 'woocommerce_product_query', function ( $q ) {
	if ( ! empty( mh_shop_filters()['promo'] ) ) {
		$ids = wc_get_product_ids_on_sale();
		$in  = $q->get( 'post__in' );
		$q->set( 'post__in', ( $in ? array_intersect( $in, $ids ) : $ids ) ?: array( 0 ) );
	}
} );

/** Alamat daftar yang sedang dibuka dengan filter tertentu. Selalu kembali ke halaman pertama. */
function mh_shop_url( $filters ) {
	$keep = array();
	foreach ( array( 's', 'post_type', 'orderby' ) as $k ) {
		if ( isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$keep[ $k ] = rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
	return add_query_arg( $keep + $filters, mh_shop_base() );
}
function mh_shop_base() {
	return is_search() ? home_url( '/' ) : ( is_product_taxonomy() ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' ) );
}

function mh_price_label( $min, $max ) {
	if ( $min && $max ) {
		return mh_plain_price( $min ) . ' – ' . mh_plain_price( $max );
	}
	/* translators: %s: price */
	return $max ? sprintf( __( 'Up to %s', 'mediheal' ), mh_plain_price( $max ) ) : sprintf( __( '%s and up', 'mediheal' ), mh_plain_price( $min ) );
}

/** Rentang harga yang benar-benar ada isinya di kategori ini. */
function mh_price_ranges() {
	global $wpdb;
	$join = '';
	if ( is_product_taxonomy() ) {
		$t    = get_queried_object();
		$ids  = array_map( 'intval', array_merge( array( $t->term_id ), get_term_children( $t->term_id, $t->taxonomy ) ) );
		$join = "JOIN $wpdb->term_relationships r ON r.object_id = p.ID JOIN $wpdb->term_taxonomy x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.term_id IN (" . implode( ',', $ids ) . ')';
	}
	$prices = array_map( 'floatval', $wpdb->get_col( "SELECT l.min_price FROM {$wpdb->prefix}wc_product_meta_lookup l JOIN $wpdb->posts p ON p.ID = l.product_id AND p.post_type = 'product' AND p.post_status = 'publish' $join" ) ); // phpcs:ignore WordPress.DB
	return array_filter( apply_filters( 'mh_price_ranges', array( array( 0, 50000 ), array( 50000, 100000 ), array( 100000, 200000 ), array( 200000, 0 ) ) ), fn( $r ) => array_filter( $prices, fn( $p ) => $p >= $r[0] && ( ! $r[1] || $p <= $r[1] ) ) );
}

/* ---------- Susunan halaman ---------- */

add_action( 'init', function () {
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'mh_shop_chips', 5 );
	add_action( 'woocommerce_before_shop_loop', 'mh_shop_tools', 20 );
	add_action( 'woocommerce_no_products_found', 'mh_shop_chips', 1 );
	add_action( 'woocommerce_no_products_found', fn() => mh_shop_filters() && mh_shop_tools(), 2 );
} );
// 24 habis dibagi 4, 3, dan 2 kolom.
add_filter( 'loop_shop_per_page', fn() => 24, 20 );

function mh_shop_chips() {
	if ( is_search() ) {
		return;
	}
	$cur   = is_product_category() ? get_queried_object_id() : 0;
	$order = isset( $_GET['orderby'] ) ? array( 'orderby' => rawurlencode( sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	echo '<nav class="mh-chips" aria-label="' . esc_attr__( 'Categories', 'mediheal' ) . '"><a href="' . esc_url( add_query_arg( $order, wc_get_page_permalink( 'shop' ) ) ) . '"' . ( $cur ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'All', 'mediheal' ) . '</a>';
	foreach ( mh_header_categories() as $t ) {
		if ( $t->count || $cur === $t->term_id ) {
			echo '<a href="' . esc_url( add_query_arg( $order, get_term_link( $t ) ) ) . '"' . ( $cur === $t->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $t->name ) . '</a>';
		}
	}
	echo '</nav>';
}

function mh_shop_tools() {
	$f     = mh_shop_filters();
	$price = array_intersect_key( $f, array( 'min_price' => 1, 'max_price' => 1 ) );
	$promo = array_intersect_key( $f, array( 'promo' => 1 ) );
	$label = $price ? mh_price_label( $f['min_price'] ?? 0, $f['max_price'] ?? 0 ) : '';
	?>
	<div class="mh-tools">
		<a class="mh-pill" href="<?php echo esc_url( mh_shop_url( $promo ? $price : $f + array( 'promo' => 1 ) ) ); ?>"<?php echo $promo ? ' aria-current="true"' : ''; ?>><?php echo mh_icon( $promo ? 'check' : 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'On sale', 'mediheal' ); ?></a>
		<details class="mh-range">
			<summary class="mh-pill"<?php echo $price ? ' aria-current="true"' : ''; ?>><?php esc_html_e( 'Price', 'mediheal' ); ?><?php echo mh_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="mh-range__box">
				<ul>
					<?php
					foreach ( mh_price_ranges() as $r ) :
						$set = array_filter( array( 'min_price' => $r[0], 'max_price' => $r[1] ) );
						$on  = $price && ( $f['min_price'] ?? 0 ) == $r[0] && ( $f['max_price'] ?? 0 ) == $r[1]; // phpcs:ignore Universal.Operators.StrictComparisons
						?>
					<li><a href="<?php echo esc_url( mh_shop_url( $promo + ( $on ? array() : $set ) ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html( mh_price_label( $r[0], $r[1] ) ); ?><?php echo $on ? mh_icon( 'check' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
					<?php endforeach; ?>
				</ul>
				<form method="get" action="<?php echo esc_url( mh_shop_base() ); ?>">
					<label><?php esc_html_e( 'Lowest (Rp)', 'mediheal' ); ?><input type="number" inputmode="numeric" min="0" name="min_price" value="<?php echo esc_attr( $f['min_price'] ?? '' ); ?>" placeholder="0"></label>
					<label><?php esc_html_e( 'Highest (Rp)', 'mediheal' ); ?><input type="number" inputmode="numeric" min="0" name="max_price" value="<?php echo esc_attr( $f['max_price'] ?? '' ); ?>" placeholder="200000"></label>
					<?php wc_query_string_form_fields( null, array( 'min_price', 'max_price', 'paged', 'product-page' ) ); ?>
					<button class="button" type="submit"><?php esc_html_e( 'Show results', 'mediheal' ); ?></button>
				</form>
			</div>
		</details>
		<?php mh_shop_sort(); ?>
	</div>
	<?php if ( $f ) : ?>
	<div class="mh-active">
		<?php if ( $promo ) : ?><a href="<?php echo esc_url( mh_shop_url( $price ) ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Remove filter:', 'mediheal' ); ?> </span><?php esc_html_e( 'On sale', 'mediheal' ); ?><?php echo mh_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
		<?php if ( $price ) : ?><a href="<?php echo esc_url( mh_shop_url( $promo ) ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Remove filter:', 'mediheal' ); ?> </span><?php echo esc_html( $label ); ?><?php echo mh_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
	</div>
		<?php
	endif;
}

/**
 * Pilihan urutan sebagai menu tautan bergaya sama dengan menu harga, pengganti select bawaan
 * yang daftarnya tidak bisa diberi gaya. Tetap jalan tanpa JavaScript.
 */
function mh_shop_sort() {
	$def  = apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
	$opts = apply_filters(
		'woocommerce_catalog_orderby',
		array(
			'menu_order' => __( 'Standard order', 'mediheal' ),
			'popularity' => __( 'Best selling', 'mediheal' ),
			'rating'     => __( 'Highest rated', 'mediheal' ),
			'date'       => __( 'Newest', 'mediheal' ),
			'price'      => __( 'Lowest price', 'mediheal' ),
			'price-desc' => __( 'Highest price', 'mediheal' ),
		)
	);
	if ( ! wc_review_ratings_enabled() ) {
		unset( $opts['rating'] );
	}
	if ( is_search() ) {
		$opts = array( 'relevance' => __( 'Most relevant', 'mediheal' ) ) + $opts;
		$def  = 'relevance';
	}
	$cur = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : $def; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cur = isset( $opts[ $cur ] ) ? $cur : $def;
	$set = $cur !== $def;
	$url = mh_shop_url( mh_shop_filters() );
	?>
	<details class="mh-range mh-sort">
		<summary class="mh-pill"<?php echo $set ? ' aria-current="true"' : ''; ?>><?php echo mh_icon( 'sort' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Sort by:', 'mediheal' ); ?> </span><span class="mh-sort__now"><?php echo esc_html( $set ? $opts[ $cur ] : __( 'Sort', 'mediheal' ) ); ?></span><?php echo mh_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
		<div class="mh-range__box">
			<p class="mh-sort__head"><?php esc_html_e( 'Sort products by', 'mediheal' ); ?></p>
			<ul>
				<?php foreach ( $opts as $k => $label ) : ?>
				<li><a href="<?php echo esc_url( $k === $def ? remove_query_arg( 'orderby', $url ) : add_query_arg( 'orderby', $k, $url ) ); ?>"<?php echo $k === $cur ? ' aria-current="true"' : ''; ?>><?php echo esc_html( 'menu_order' === $k ? __( 'Recommended', 'mediheal' ) : $label ); ?><?php echo $k === $cur ? mh_icon( 'check' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</details>
	<?php
}

/* Nama urutan yang singkat. Rating baru ditawarkan setelah ada ulasan. */
add_filter( 'woocommerce_catalog_orderby', function ( $o ) {
	global $wpdb;
	$new = array(
		'menu_order' => __( 'Standard order', 'mediheal' ),
		'popularity' => __( 'Best selling', 'mediheal' ),
		'rating'     => __( 'Highest rated', 'mediheal' ),
		'date'       => __( 'Newest', 'mediheal' ),
		'price'      => __( 'Lowest price', 'mediheal' ),
		'price-desc' => __( 'Highest price', 'mediheal' ),
	);
	$o   = array_merge( $o, array_intersect_key( $new, $o ) );
	if ( isset( $o['rating'] ) && ! $wpdb->get_var( "SELECT 1 FROM {$wpdb->prefix}wc_product_meta_lookup WHERE rating_count > 0 LIMIT 1" ) ) { // phpcs:ignore WordPress.DB
		unset( $o['rating'] );
	}
	return $o;
} );
