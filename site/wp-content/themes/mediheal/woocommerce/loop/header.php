<?php
/**
 * Judul daftar produk dan jumlahnya dalam satu baris.
 *
 * @version 8.6.0
 */
defined( 'ABSPATH' ) || exit;
global $wp_query;
$mh_n = (int) $wp_query->found_posts;
?>
<header class="woocommerce-products-header mh-shop__head">
	<?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
		<h1 class="woocommerce-products-header__title page-title"><?php is_search() ? printf( /* translators: %s: search words */ esc_html__( 'Results for “%s”', 'mediheal' ), esc_html( get_search_query( false ) ) ) : woocommerce_page_title(); ?></h1>
	<?php endif; ?>
	<?php if ( $mh_n ) : ?>
		<p class="mh-shop__count" role="status"><?php /* translators: %d: number of products */ echo esc_html( sprintf( __( '%d products', 'mediheal' ), $mh_n ) ); ?></p>
	<?php endif; ?>
	<?php do_action( 'woocommerce_archive_description' ); ?>
</header>
