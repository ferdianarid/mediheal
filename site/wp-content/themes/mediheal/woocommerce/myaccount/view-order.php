<?php
/**
 * Detail pesanan di Akun saya. Menggantikan templat WooCommerce myaccount/view-order.php
 * dan, khusus di halaman ini, order/order-details.php.
 *
 * @version 10.6.0
 */
defined( 'ABSPATH' ) || exit;

$mh_st      = $order->get_status();
$mh_tone    = array( 'completed' => 'ok', 'processing' => 'go', 'shipped' => 'go', 'cancelled' => 'bad', 'failed' => 'bad', 'refunded' => 'bad' )[ $mh_st ] ?? 'wait';
$mh_stopped = 'bad' === $mh_tone;
$mh_actions = array_diff_key( wc_get_account_orders_actions( $order ), array( 'view' => 1 ) );
foreach ( array( 'pay' => __( 'Pay now', 'mediheal' ), 'cancel' => __( 'Cancel order', 'mediheal' ) ) as $mh_k => $mh_l ) {
	if ( isset( $mh_actions[ $mh_k ] ) ) {
		$mh_actions[ $mh_k ]['name'] = $mh_l;
		unset( $mh_actions[ $mh_k ]['aria-label'] );
	}
}
$mh_notes   = array_filter( $order->get_customer_order_notes(), fn( $n ) => ! get_comment_meta( $n->comment_ID, '_mh_auto', true ) && __( 'Your order is on its way.', 'mediheal' ) !== trim( $n->comment_content ) );
$mh_when    = fn( $ts ) => wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $ts );
?>
<div class="mh-od">
	<a class="mh-od__back" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php echo mh_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'All orders', 'mediheal' ); ?></a>

	<section class="mh-od__card mh-od__status" aria-label="<?php esc_attr_e( 'Order status', 'mediheal' ); ?>">
		<div class="mh-od__head">
			<div>
				<span class="mh-od__pill is-<?php echo esc_attr( $mh_tone ); ?>"><?php echo esc_html( wc_get_order_status_name( $mh_st ) ); ?></span>
				<?php if ( mh_order_message( $order ) ) : ?><p class="mh-od__msg"><?php echo esc_html( mh_order_message( $order ) ); ?></p><?php endif; ?>
				<p class="mh-od__date"><?php /* translators: %s: date and time */ echo esc_html( sprintf( __( 'Ordered on %s', 'mediheal' ), $mh_when( $order->get_date_created()->getTimestamp() ) ) ); ?></p>
			</div>
			<?php if ( $mh_actions ) : ?>
			<div class="mh-od__act">
				<?php foreach ( $mh_actions as $mh_k => $mh_a ) : ?>
				<a class="mh-btn <?php echo in_array( $mh_k, array( 'cancel', 'nota' ), true ) ? 'mh-btn--line' : 'mh-btn--green'; ?> <?php echo sanitize_html_class( $mh_k ); ?>" href="<?php echo esc_url( $mh_a['url'] ); ?>"<?php echo 'cancel' === $mh_k ? ' data-mh-confirm="' . esc_attr__( 'Cancel this order? This cannot be undone.', 'mediheal' ) . '"' : ''; ?> aria-label="<?php /* translators: 1: action, 2: order number */ echo esc_attr( $mh_a['aria-label'] ?? sprintf( __( '%1$s order number %2$s', 'mediheal' ), $mh_a['name'], $order->get_order_number() ) ); ?>"><?php echo esc_html( $mh_a['name'] ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
		if ( ! $mh_stopped ) {
			mh_track_timeline( $order );
		}
		?>
	</section>

	<?php if ( $mh_notes ) : ?>
	<section class="mh-od__card mh-od__notes">
		<h2><?php esc_html_e( 'Message from the pharmacy', 'mediheal' ); ?></h2>
		<?php foreach ( $mh_notes as $mh_n ) : ?>
		<div><?php echo wp_kses_post( wpautop( wptexturize( $mh_n->comment_content ) ) ); ?><time><?php echo esc_html( $mh_when( strtotime( $mh_n->comment_date_gmt . ' UTC' ) ) ); ?></time></div>
		<?php endforeach; ?>
	</section>
	<?php endif; ?>

	<?php
	if ( $order->has_downloadable_item() && $order->is_download_permitted() ) {
		wc_get_template( 'order/order-downloads.php', array( 'downloads' => $order->get_downloadable_items(), 'show_title' => true ) );
	}
	?>

	<?php include get_stylesheet_directory() . '/woocommerce/order/mh-order-body.php'; ?>
</div>
