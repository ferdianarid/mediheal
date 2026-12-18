<?php
/**
 * Tidak ada hasil: jelaskan sebabnya, beri jalan keluar, dan tampilkan produk yang sering dibeli.
 *
 * @version 7.8.0
 */
defined( 'ABSPATH' ) || exit;
$mh_f    = mh_shop_filters();
$mh_best = mh_query_products( 'best', 4 );
// Tebakan ejaan dari kata-kata katalog, misalnya "kolagen" menjadi "collagen".
$mh_q     = is_search() ? get_search_query( false ) : '';
$mh_guess = $mh_q && ! $mh_f && function_exists( 'mh_spell_guess' ) ? mh_spell_guess( $mh_q ) : '';
$mh_guess = $mh_guess && mh_products_for( $mh_guess, 1 ) ? $mh_guess : '';
?>
<div class="mh-empty woocommerce-no-products-found">
	<?php echo mh_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<h2><?php echo esc_html( $mh_f ? __( 'No products match this filter', 'mediheal' ) : __( 'No products found', 'mediheal' ) ); ?></h2>
	<p><?php echo esc_html( $mh_f ? __( 'Remove the filter to see more products.', 'mediheal' ) : ( is_search() ? __( 'Check the spelling, or try a shorter word such as the name of the medicine.', 'mediheal' ) : __( 'There are no products here yet.', 'mediheal' ) ) ); ?></p>
	<?php if ( $mh_guess ) : ?>
	<p class="mh-empty__guess"><?php esc_html_e( 'Did you mean', 'mediheal' ); ?> <a href="<?php echo esc_url( mh_search_url( $mh_guess ) ); ?>"><?php echo esc_html( $mh_guess ); ?></a>?</p>
	<?php endif; ?>
	<div class="mh-empty__cta">
		<?php if ( $mh_f ) : ?>
			<a class="mh-btn mh-btn--green" href="<?php echo esc_url( mh_shop_url( array() ) ); ?>"><?php esc_html_e( 'Remove filter', 'mediheal' ); ?></a>
		<?php else : ?>
			<a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'See all products', 'mediheal' ); ?></a>
			<button type="button" class="mh-btn mh-btn--line" data-mh-chat-open><?php echo mh_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Ask a pharmacist', 'mediheal' ); ?></button>
		<?php endif; ?>
	</div>
	<?php echo ! $mh_f && function_exists( 'mh_category_chips' ) ? mh_category_chips() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
<?php if ( $mh_best ) : ?>
<section class="mh-cart-best">
	<h2><?php esc_html_e( 'Often bought', 'mediheal' ); ?></h2>
	<div class="mh-grid"><?php array_map( 'mh_product_card', $mh_best ); ?></div>
</section>
<?php endif; ?>
