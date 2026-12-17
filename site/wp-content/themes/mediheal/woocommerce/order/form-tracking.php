<?php
/**
 * Halaman Lacak Pesanan. Menggantikan templat WooCommerce order/form-tracking.php.
 * Yang sudah masuk langsung melihat pesanannya; formulir nomor dan email hanya untuk pesanan di luar akunnya.
 *
 * @version 7.0.1
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$mh_id    = isset( $_REQUEST['orderid'] ) && is_string( $_REQUEST['orderid'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderid'] ) ) : '';
$mh_email = isset( $_REQUEST['order_email'] ) && is_string( $_REQUEST['order_email'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order_email'] ) ) : '';
// phpcs:enable
$mh_in    = is_user_logged_in();
$mh_stop  = ! empty( $GLOBALS['mh_track_limited'] );
$mh_bad   = $mh_stop || mh_track_sent();

$mh_form = function () use ( $mh_id, $mh_email, $mh_stop, $mh_bad ) {
	?>
	<form action="<?php echo esc_url( mh_track_url() ); ?>" method="post" class="mh-trk__form" data-mh-check>
		<?php do_action( 'woocommerce_order_tracking_form_start' ); ?>
		<?php if ( $mh_bad ) : ?>
		<div class="mh-alert" role="alert">
			<?php if ( $mh_stop ) : ?>
				<?php esc_html_e( 'Too many attempts. Please try again in 15 minutes.', 'mediheal' ); ?>
			<?php else : ?>
			<b><?php esc_html_e( 'Order not found', 'mediheal' ); ?></b> <?php esc_html_e( 'Check the number and the email again. The email must be the one used at checkout.', 'mediheal' ); ?>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<p class="form-row"><label for="orderid"><?php esc_html_e( 'Order number', 'mediheal' ); ?></label><input class="input-text" type="text" inputmode="numeric" autocomplete="off" name="orderid" id="orderid" required pattern=".*[0-9].*" data-mh-err="<?php esc_attr_e( 'Enter the order number, for example 256.', 'mediheal' ); ?>" aria-describedby="orderid_note" value="<?php echo esc_attr( $mh_id ); ?>" placeholder="<?php esc_attr_e( 'Example: 256', 'mediheal' ); ?>"><small id="orderid_note"><?php esc_html_e( 'Shown after checkout and in your order email.', 'mediheal' ); ?></small></p>
		<p class="form-row"><label for="order_email"><?php esc_html_e( 'Email', 'mediheal' ); ?></label><input class="input-text" type="email" name="order_email" id="order_email" required autocomplete="email" data-mh-err="<?php esc_attr_e( 'Enter a complete email address, for example nama@email.com.', 'mediheal' ); ?>" aria-describedby="order_email_note" value="<?php echo esc_attr( $mh_email ); ?>" placeholder="nama@email.com"><small id="order_email_note"><?php esc_html_e( 'The one you used at checkout.', 'mediheal' ); ?></small></p>
		<?php do_action( 'woocommerce_order_tracking_form' ); ?>
		<button type="submit" class="mh-btn mh-btn--green" name="track" value="1"><?php esc_html_e( 'Track order', 'mediheal' ); ?></button>
		<?php
		wp_nonce_field( 'woocommerce-order_tracking', 'woocommerce-order-tracking-nonce' );
		do_action( 'woocommerce_order_tracking_form_end' );
		?>
	</form>
	<?php
};

// Yang sudah dikirim paling dicari, lalu yang disiapkan, lalu yang belum dibayar.
$mh_run = array();
if ( $mh_in ) {
	$mh_rank = array_flip( array( 'shipped', 'processing', 'on-hold', 'pending', 'failed' ) );
	$mh_run  = wc_get_orders( array( 'customer' => get_current_user_id(), 'status' => array_keys( $mh_rank ), 'limit' => 20, 'orderby' => 'date', 'order' => 'DESC' ) );
	usort( $mh_run, fn( $a, $b ) => $mh_rank[ $a->get_status() ] <=> $mh_rank[ $b->get_status() ] );
	$mh_all  = mh_order_counts()[''];
	$mh_top  = array_shift( $mh_run );
	$mh_more = $mh_top ? array_slice( $mh_run, 0, 4 ) : wc_get_orders( array( 'customer' => get_current_user_id(), 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
}
?>
<div class="mh-up mh-trk">
	<?php if ( $mh_in ) : ?>
	<div class="mh-trk__main mh-od">
		<?php if ( $mh_top ) : ?>
			<?php mh_order_panel( $mh_top ); ?>
		<?php else : ?>
		<section class="mh-od__card mh-od__status">
			<div class="mh-od__head">
				<div><h2 class="mh-od__msg"><?php $mh_all ? esc_html_e( 'No orders are on their way right now.', 'mediheal' ) : esc_html_e( 'You have no orders yet.', 'mediheal' ); ?></h2><p class="mh-od__date"><?php esc_html_e( 'After you order, its status appears here.', 'mediheal' ); ?></p></div>
				<div class="mh-od__act"><a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop now', 'mediheal' ); ?></a></div>
			</div>
		</section>
		<?php endif; ?>

		<?php if ( $mh_more || $mh_all > 1 ) : ?>
		<section>
			<div class="mh-dash__top"><h2><?php $mh_top ? esc_html_e( 'Other orders in progress', 'mediheal' ) : esc_html_e( 'Recent orders', 'mediheal' ); ?></h2><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php /* translators: %d: number of orders */ echo esc_html( sprintf( __( 'View all (%d)', 'mediheal' ), $mh_all ) ); ?></a></div>
			<?php if ( $mh_more ) : ?>
			<ul class="mh-ords"><?php array_map( 'mh_order_card', $mh_more ); ?></ul>
			<?php else : ?>
			<p><?php esc_html_e( 'No other orders are in progress.', 'mediheal' ); ?></p>
			<?php endif; ?>
		</section>
		<?php endif; ?>

		<details class="mh-od__card mh-trk__more"<?php echo $mh_bad || '' !== $mh_id ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Looking for an order that is not in this account?', 'mediheal' ); ?><?php echo mh_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<p><?php esc_html_e( 'Orders made without an account can be tracked with their number and email.', 'mediheal' ); ?></p>
			<?php $mh_form(); ?>
		</details>
	</div>
	<?php else : ?>
	<div class="mh-trk__main">
		<section class="mh-trk__in">
			<?php echo mh_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div><h2><?php esc_html_e( 'Ordered with an account?', 'mediheal' ); ?></h2><p><?php esc_html_e( 'Log in to see all your orders at once, no order number needed.', 'mediheal' ); ?></p></div>
			<a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'Log in', 'mediheal' ); ?></a>
		</section>
		<section class="mh-trk__card">
			<h2><?php esc_html_e( 'Track with an order number', 'mediheal' ); ?></h2>
			<?php $mh_form(); ?>
		</section>
	</div>
	<?php endif; ?>
	<?php mh_track_side(); ?>
</div>
