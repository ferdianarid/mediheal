<?php
/**
 * Daftar pesanan sebagai kartu, dengan saringan status. Menggantikan myaccount/orders.php.
 *
 * @version 9.5.0
 */
defined( 'ABSPATH' ) || exit;

$mh_n   = mh_order_counts();
$mh_now = mh_order_filter();
$mh_url = wc_get_account_endpoint_url( 'orders' );
$mh_tab = array_filter( mh_order_groups(), fn( $k ) => $mh_n[ $k ] || $k === $mh_now, ARRAY_FILTER_USE_KEY );
$mh_go  = fn( $p ) => $mh_now ? add_query_arg( 'status', $mh_now, wc_get_endpoint_url( 'orders', $p ) ) : wc_get_endpoint_url( 'orders', $p );

do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<div class="mh-od">
	<?php if ( $mh_n[''] && count( $mh_tab ) > 1 || $mh_now ) : ?>
	<nav class="mh-chips mh-ords__tabs" aria-label="<?php esc_attr_e( 'Filter by status', 'mediheal' ); ?>">
		<a href="<?php echo esc_url( $mh_url ); ?>"<?php echo $mh_now ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'All', 'mediheal' ); ?> <small><?php echo (int) $mh_n['']; ?></small></a>
		<?php foreach ( $mh_tab as $mh_k => $mh_g ) : ?>
		<a href="<?php echo esc_url( add_query_arg( 'status', $mh_k, $mh_url ) ); ?>"<?php echo $mh_k === $mh_now ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $mh_g[0] ); ?> <small><?php echo (int) $mh_n[ $mh_k ]; ?></small></a>
		<?php endforeach; ?>
	</nav>
	<?php endif; ?>

	<?php if ( $has_orders ) : ?>
	<ul class="mh-ords">
		<?php
		foreach ( $customer_orders->orders as $customer_order ) {
			mh_order_card( wc_get_order( $customer_order ) );
		}
		?>
	</ul>
		<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>
		<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
	<nav class="mh-ords__more" aria-label="<?php esc_attr_e( 'Order pages', 'mediheal' ); ?>">
			<?php if ( 1 < $current_page ) : ?><a class="mh-btn mh-btn--line" href="<?php echo esc_url( $mh_go( $current_page - 1 ) ); ?>"><?php esc_html_e( 'Newer', 'mediheal' ); ?></a><?php endif; ?>
		<span><?php /* translators: 1: current page, 2: number of pages */ echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'mediheal' ), $current_page, $customer_orders->max_num_pages ) ); ?></span>
			<?php if ( $current_page < (int) $customer_orders->max_num_pages ) : ?><a class="mh-btn mh-btn--line" href="<?php echo esc_url( $mh_go( $current_page + 1 ) ); ?>"><?php esc_html_e( 'Older', 'mediheal' ); ?></a><?php endif; ?>
	</nav>
		<?php endif; ?>
	<?php elseif ( $mh_n[''] ) : ?>
	<div class="mh-empty"><?php echo mh_icon( 'basket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h2><?php esc_html_e( 'No orders with this status', 'mediheal' ); ?></h2><p><?php esc_html_e( 'See all orders to find the one you need.', 'mediheal' ); ?></p><a class="mh-btn mh-btn--green" href="<?php echo esc_url( $mh_url ); ?>"><?php esc_html_e( 'All orders', 'mediheal' ); ?></a></div>
	<?php else : ?>
	<div class="mh-empty"><?php echo mh_icon( 'basket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><h2><?php esc_html_e( 'You have no orders yet.', 'mediheal' ); ?></h2><p><?php esc_html_e( 'After you order, its status appears here.', 'mediheal' ); ?></p><a class="mh-btn mh-btn--green" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Shop now', 'mediheal' ); ?></a></div>
	<?php endif; ?>
</div>
<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
