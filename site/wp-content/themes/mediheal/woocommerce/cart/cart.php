<?php
/**
 * Keranjang: daftar barang dengan tombol jumlah, dan ringkasan di samping.
 * Nama kelas bawaan WooCommerce dipertahankan karena dipakai skrip pembaruannya.
 *
 * @version 11.3.0
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' ); ?>

<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
	<?php do_action( 'woocommerce_before_cart_table' ); ?>
	<div class="mh-cart__head">
		<h2><?php /* translators: %d: number of items */ echo esc_html( sprintf( __( 'Items in your cart: %d', 'mediheal' ), WC()->cart->get_cart_contents_count() ) ); ?></h2>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'mediheal' ); ?></a>
	</div>

	<ul class="woocommerce-cart-form__contents mh-cart-list">
		<?php
		do_action( 'woocommerce_before_cart_contents' );
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
			$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
			if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}
			$mh_name = WC()->cart->get_item_product_name( $cart_item, $_product );
			$name    = apply_filters( 'woocommerce_cart_item_name', $mh_name, $cart_item, $cart_item_key );
			$link    = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
			$thumb   = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ), $cart_item, $cart_item_key );
			$single  = $_product->is_sold_individually();
			$max     = $single ? 1 : $_product->get_max_purchase_quantity();
			$qty     = $cart_item['quantity'];
			$pack    = $_product->get_meta( '_mh_pack' );
			$price   = $_product->is_on_sale() ? $_product->get_price_html() : WC()->cart->get_product_price( $_product );
			?>
		<li class="woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
			<div class="product-thumbnail"><?php echo $link ? '<a href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>' : $thumb; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="product-name">
				<?php
				echo wp_kses_post( $link ? apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s">%s</a>', esc_url( $link ), $mh_name ), $cart_item, $cart_item_key ) : $name );
				do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );
				echo wc_get_formatted_cart_item_data( $cart_item, false, $mh_name ); // phpcs:ignore WordPress.Security.EscapeOutput
				?>
				<p class="mh-cart-list__unit"><?php echo apply_filters( 'woocommerce_cart_item_price', $price, $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php if ( $pack ) : ?> <span class="mh-cart-list__pack"><?php echo esc_html( $pack ); ?></span><?php endif; ?></p>
				<?php
				if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $qty ) ) {
					echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>', $product_id, $cart_item, $cart_item_key ) );
				} elseif ( ! $single && $max > 0 && $qty >= $max ) {
					/* translators: %d: stock */
					echo '<p class="mh-cart-list__stock">' . esc_html( sprintf( __( 'Only %d left', 'mediheal' ), $max ) ) . '</p>';
				}
				?>
			</div>
			<div class="product-quantity">
				<?php
				$input = woocommerce_quantity_input( array( 'input_name' => "cart[{$cart_item_key}][qty]", 'input_value' => $qty, 'max_value' => $max, 'min_value' => $single ? 1 : 0, 'product_name' => $name ), $_product, false );
				$input = apply_filters( 'woocommerce_cart_item_quantity', $input, $cart_item_key, $cart_item );
				if ( $single || 1 === $max ) {
					echo $input . '<span class="mh-cart-list__one">1</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					/* translators: %s: product name */
					$less = sprintf( __( 'Reduce quantity of %s', 'mediheal' ), wp_strip_all_tags( $name ) );
					/* translators: %s: product name */
					$more = sprintf( __( 'Increase quantity of %s', 'mediheal' ), wp_strip_all_tags( $name ) );
					?>
				<div class="mh-step">
					<button type="button" data-mh-step="-1" aria-label="<?php echo esc_attr( $less ); ?>"<?php disabled( $qty <= 1 ); ?>><?php echo mh_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<?php echo $input; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<button type="button" data-mh-step="1" aria-label="<?php echo esc_attr( $more ); ?>"<?php disabled( $max > 0 && $qty >= $max ); ?>><?php echo mh_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
				<?php } ?>
			</div>
			<div class="product-subtotal"><?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $qty ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="product-remove">
				<?php
				echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput
					'woocommerce_cart_item_remove_link',
					/* translators: %s: product name */
					sprintf( '<a role="button" href="%s" class="remove" aria-label="%s" title="%s" data-product_id="%s" data-product_sku="%s">%s</a>', esc_url( wc_get_cart_remove_url( $cart_item_key ) ), esc_attr( sprintf( __( 'Remove %s from cart', 'woocommerce' ), wp_strip_all_tags( $name ) ) ), esc_attr__( 'Remove', 'mediheal' ), esc_attr( $product_id ), esc_attr( $_product->get_sku() ), mh_icon( 'trash' ) ),
					$cart_item_key
				);
				?>
			</div>
		</li>
			<?php
		endforeach;
		do_action( 'woocommerce_cart_contents' );
		do_action( 'woocommerce_after_cart_contents' );
		?>
	</ul>
	<button type="submit" class="button mh-cart__update" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>
	<?php
	do_action( 'woocommerce_cart_actions' );
	wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' );
	do_action( 'woocommerce_after_cart_table' );
	?>
</form>

<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>
<aside class="cart-collaterals" aria-label="<?php esc_attr_e( 'Order summary', 'mediheal' ); ?>"><?php do_action( 'woocommerce_cart_collaterals' ); ?></aside>
<?php do_action( 'woocommerce_after_cart' ); ?>
