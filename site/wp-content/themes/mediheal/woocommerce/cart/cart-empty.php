<?php
/**
 * Keranjang kosong: ajakan belanja dan produk terlaris. Kelas wc-empty-cart-message dipakai skrip WooCommerce.
 *
 * @version 7.0.1
 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_cart_is_empty' );
$mh_best = mh_query_products( 'best', 4 );
?>
<div class="mh-empty wc-empty-cart-message">
	<?php echo mh_icon( 'basket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<h2><?php esc_html_e( 'Your cart is empty', 'mediheal' ); ?></h2>
	<p><?php esc_html_e( 'Find medicines and health products, then add them here.', 'mediheal' ); ?></p>
	<div class="mh-empty__cta">
		<a class="mh-btn mh-btn--green" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Browse products', 'mediheal' ); ?></a>
		<a class="mh-btn mh-btn--line" href="<?php echo esc_url( mh_voucher_url() ); ?>"><?php esc_html_e( 'See available coupons', 'mediheal' ); ?></a>
	</div>
</div>
<?php if ( $mh_best ) : ?>
<section class="mh-cart-best">
	<h2><?php esc_html_e( 'Often bought', 'mediheal' ); ?></h2>
	<div class="mh-grid"><?php array_map( 'mh_product_card', $mh_best ); ?></div>
</section>
<?php endif; ?>
