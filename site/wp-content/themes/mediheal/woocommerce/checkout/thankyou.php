<?php
/**
 * Halaman setelah pesanan dibuat. Menggantikan templat WooCommerce checkout/thankyou.php.
 *
 * @var WC_Order|false $order
 * @version 11.2.0
 */
defined( 'ABSPATH' ) || exit;

if ( ! $order ) :
	?>
<div class="mh-od">
	<section class="mh-od__card mh-od__status">
		<p class="mh-od__msg"><?php esc_html_e( 'The link may be incomplete. Check the order in your account or with your order number.', 'mediheal' ); ?></p>
		<div class="mh-od__act mh-ty__act">
			<a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'My orders', 'mediheal' ); ?></a>
			<a class="mh-btn mh-btn--line" href="<?php echo esc_url( mh_track_url() ); ?>"><?php esc_html_e( 'Track order', 'mediheal' ); ?></a>
		</div>
	</section>
</div>
	<?php
	return;
endif;

$mh_ctx = 'thanks';
do_action( 'woocommerce_before_thankyou', $order->get_id() );
list( $mh_tone, $mh_title, $mh_text ) = mh_thanks_head( $order );

$mh_own  = $order->get_customer_id() && get_current_user_id() === $order->get_customer_id();
$mh_view = $mh_own ? $order->get_view_order_url() : mh_track_url( $order );
$mh_user = $mh_own ? wp_get_current_user() : null;
// Akun yang dibuat bersamaan dengan pesanan ini.
$mh_new  = $mh_user && abs( strtotime( $mh_user->user_registered . ' UTC' ) - $order->get_date_created()->getTimestamp() ) < 5 * MINUTE_IN_SECONDS;
$mh_note = wp_kses_post( apply_filters( 'woocommerce_thankyou_order_received_text', '', $order ) );
?>
<div class="mh-od mh-ty woocommerce-order">
	<section class="mh-ty__hero is-<?php echo esc_attr( $mh_tone ); ?>">
		<i aria-hidden="true"><?php echo mh_icon( array( 'ok' => 'check', 'wait' => 'clock' )[ $mh_tone ] ?? 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i>
		<div class="mh-ty__text">
			<p class="mh-ty__lead"><?php echo esc_html( $mh_text ); ?></p>
			<?php if ( $mh_note ) : ?><p><?php echo $mh_note; // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
			<?php if ( $mh_new ) : ?><p><?php /* translators: %s: email */ echo esc_html( sprintf( __( 'Your account is ready. Log in with %s to see this order again.', 'mediheal' ), $mh_user->user_email ) ); ?></p><?php endif; ?>
			<div class="mh-ty__act">
				<?php if ( $order->needs_payment() ) : ?>
				<a class="mh-btn mh-btn--lime pay" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Pay now', 'mediheal' ); ?></a>
				<a class="mh-btn mh-ty__ghost" href="<?php echo esc_url( $mh_view ); ?>"><?php esc_html_e( 'View order', 'mediheal' ); ?></a>
				<?php elseif ( 'bad' === $mh_tone ) : ?>
				<a class="mh-btn mh-btn--lime" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'mediheal' ); ?></a>
				<?php else : ?>
				<a class="mh-btn mh-btn--lime mh-ty__track" href="<?php echo esc_url( $mh_view ); ?>"><?php esc_html_e( 'Track this order', 'mediheal' ); ?></a>
				<?php if ( function_exists( 'mh_order_is_paid' ) && mh_order_is_paid( $order ) && mh_receipt_can_view( $order ) ) : ?>
				<a class="mh-btn mh-ty__ghost" href="<?php echo esc_url( mh_receipt_url( $order ) ); ?>"><?php esc_html_e( 'View receipt', 'mediheal' ); ?></a>
				<?php else : ?>
				<a class="mh-btn mh-ty__ghost" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'mediheal' ); ?></a>
				<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<dl class="mh-ty__no">
			<div><dt><?php esc_html_e( 'Order number', 'mediheal' ); ?></dt><dd>#<?php echo esc_html( $order->get_order_number() ); ?> <button type="button" data-mh-copy="<?php echo esc_attr( $order->get_order_number() ); ?>"><?php esc_html_e( 'Copy', 'mediheal' ); ?></button></dd></div>
			<div><dt><?php esc_html_e( 'Total', 'mediheal' ); ?></dt><dd><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd></div>
		</dl>
	</section>

	<?php if ( 'bad' !== $mh_tone ) : ?>
	<section class="mh-od__card mh-od__status">
		<h2><?php esc_html_e( 'What happens next', 'mediheal' ); ?></h2>
		<?php mh_track_timeline( $order ); ?>
		<?php if ( ! $mh_own ) : ?><p class="mh-ty__keep"><?php esc_html_e( 'Keep your order number and email to check it again later.', 'mediheal' ); ?></p><?php endif; ?>
	</section>
	<?php endif; ?>

	<?php include get_stylesheet_directory() . '/woocommerce/order/mh-order-body.php'; ?>
</div>
