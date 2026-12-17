<?php
/**
 * Informasi produk dan ulasan tampil berurutan, tidak disembunyikan di balik tab.
 *
 * @version 9.8.0
 */
defined( 'ABSPATH' ) || exit;

foreach ( apply_filters( 'woocommerce_product_tabs', array() ) as $key => $tab ) :
	if ( ! isset( $tab['callback'] ) ) {
		continue;
	}
	?>
	<section class="mh-psec mh-psec--<?php echo esc_attr( $key ); ?>" id="tab-<?php echo esc_attr( $key ); ?>">
		<h2><?php echo wp_kses_post( apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'], $key ) ); ?></h2>
		<?php call_user_func( $tab['callback'], $key, $tab ); ?>
	</section>
	<?php
endforeach;
do_action( 'woocommerce_product_after_tabs' );
