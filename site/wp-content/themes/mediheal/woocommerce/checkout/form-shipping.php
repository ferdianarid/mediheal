<?php
/**
 * Penerima lain dan catatan pesanan.
 *
 * @version 11.2.0
 */
defined( 'ABSPATH' ) || exit;
$mh_show = function ( $fields ) use ( $checkout ) {
	foreach ( $fields as $k => $f ) {
		woocommerce_form_field( $k, $f, $checkout->get_value( $k ) );
	}
};
?>
<div class="woocommerce-shipping-fields">
	<?php if ( true === WC()->cart->needs_shipping_address() ) : ?>
	<h3 id="ship-to-different-address"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input id="ship-to-different-address-checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" <?php checked( apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 ), 1 ); ?> type="checkbox" name="ship_to_different_address" value="1"> <span><?php esc_html_e( 'Send to another person or address', 'mediheal' ); ?></span></label></h3>
	<div class="shipping_address">
		<h2><?php esc_html_e( 'Recipient address', 'mediheal' ); ?></h2>
		<?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>
		<div class="woocommerce-shipping-fields__field-wrapper"><?php $mh_show( $checkout->get_checkout_fields( 'shipping' ) ); ?></div>
		<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>
	</div>
	<?php endif; ?>
</div>
<div class="woocommerce-additional-fields">
	<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>
	<div class="woocommerce-additional-fields__field-wrapper"><?php $mh_show( $checkout->get_checkout_fields( 'order' ) ); ?></div>
	<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>
</div>
