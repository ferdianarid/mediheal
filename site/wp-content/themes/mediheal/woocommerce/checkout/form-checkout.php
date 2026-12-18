<?php
/**
 * Checkout: ringkasan di samping (di HP: lipatan di atas), lalu kontak, alamat, dan pembayaran.
 *
 * @version 9.4.0
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}
$mh_n = WC()->cart->get_cart_contents_count();
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout mh-co" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Checkout', 'woocommerce' ); ?>">
	<details class="mh-co__sum">
		<summary>
			<span><?php esc_html_e( 'Order summary', 'mediheal' ); ?> <small>(<?php echo esc_html( $mh_n ); ?>)</small></span>
			<b class="mh-co__total"><?php echo esc_html( mh_checkout_total() ); ?></b>
		</summary>
		<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
		<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
		<div id="order_review" class="woocommerce-checkout-review-order"><?php do_action( 'woocommerce_checkout_order_review' ); ?></div>
		<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
		<?php if ( wc_coupons_enabled() ) : ?>
		<div class="mh-co__coupon">
			<label for="mh_coupon"><?php esc_html_e( 'Coupon code', 'mediheal' ); ?></label>
			<div><input type="text" class="input-text" id="mh_coupon" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="mh-coupon-msg"><button type="button" class="button" data-mh-coupon><?php esc_html_e( 'Apply', 'mediheal' ); ?></button></div>
			<p id="mh-coupon-msg" role="status" hidden></p>
			<a href="<?php echo esc_url( mh_voucher_url() ); ?>"><?php esc_html_e( 'See available coupons', 'mediheal' ); ?></a>
		</div>
		<?php endif; ?>
		<a class="mh-co__edit" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Change cart', 'mediheal' ); ?></a>
	</details>
	<script>if(matchMedia("(min-width:961px)").matches)document.querySelector(".mh-co__sum").open=true</script>

	<div class="mh-co__main">
		<?php if ( $checkout->get_checkout_fields() ) : ?>
			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
			<div id="customer_details">
				<?php do_action( 'woocommerce_checkout_billing' ); ?>
				<?php do_action( 'woocommerce_checkout_shipping' ); ?>
			</div>
			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
		<?php endif; ?>
		<section class="mh-co__sec">
			<h2><?php esc_html_e( 'Payment', 'mediheal' ); ?></h2>
			<?php woocommerce_checkout_payment(); ?>
		</section>
	</div>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
