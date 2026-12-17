<?php
/**
 * Kontak (dan kata sandi untuk pembeli baru), lalu alamat pengiriman.
 *
 * @version 3.6.0
 */
defined( 'ABSPATH' ) || exit;
$mh_f       = $checkout->get_checkout_fields( 'billing' );
$mh_contact = array_intersect_key( $mh_f, array( 'billing_email' => 1, 'billing_phone' => 1 ) );
$mh_show    = function ( $fields ) use ( $checkout ) {
	foreach ( $fields as $k => $f ) {
		woocommerce_form_field( $k, $f, $checkout->get_value( $k ) );
	}
};
?>
<section class="mh-co__sec">
	<div class="mh-co__h">
		<h2><?php esc_html_e( 'Contact', 'mediheal' ); ?></h2>
		<?php if ( is_user_logged_in() ) : ?>
		<span><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Logged in as %s', 'mediheal' ), mh_user_name() ) ); ?></span>
		<?php elseif ( 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' ) ) : ?>
		<span><?php esc_html_e( 'Already have an account?', 'mediheal' ); ?> <a href="#" class="showlogin"><?php esc_html_e( 'Log in', 'mediheal' ); ?></a></span>
		<?php endif; ?>
	</div>
	<div class="mh-co__contact"><?php $mh_show( $mh_contact ); ?></div>

	<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
	<div class="woocommerce-account-fields">
		<?php if ( ! $checkout->is_registration_required() ) : ?>
		<p class="form-row form-row-wide create-account"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( true === $checkout->get_value( 'createaccount' ) || true === apply_filters( 'woocommerce_create_account_default_checked', false ) ); ?> type="checkbox" name="createaccount" value="1"> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span></label></p>
		<?php endif; ?>
		<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>
		<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>
		<div class="create-account">
			<?php $mh_show( $checkout->get_checkout_fields( 'account' ) ); ?>
			<p class="mh-co__hint"><?php esc_html_e( 'Your account is created with this email. Use it to track this order.', 'mediheal' ); ?></p>
		</div>
		<?php endif; ?>
		<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
	</div>
	<?php endif; ?>
</section>

<section class="mh-co__sec woocommerce-billing-fields">
	<h2><span class="mh-co__a1"><?php esc_html_e( 'Delivery address', 'mediheal' ); ?></span><span class="mh-co__a2"><?php esc_html_e( 'Your address', 'mediheal' ); ?></span></h2>
	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>
	<div class="woocommerce-billing-fields__field-wrapper"><?php $mh_show( array_diff_key( $mh_f, $mh_contact ) ); ?></div>
	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</section>
