<?php
/**
 * Formulir masuk di checkout. Tombol pembukanya (.showlogin) ada di bagian Kontak, lihat form-billing.php.
 *
 * @version 10.0.0
 */
defined( 'ABSPATH' ) || exit;
if ( is_user_logged_in() || 'yes' !== get_option( 'woocommerce_enable_checkout_login_reminder' ) ) {
	return;
}
woocommerce_login_form( array(
	'message'  => esc_html__( 'Log in and your address is filled in automatically. Your cart stays the same.', 'mediheal' ),
	'redirect' => wc_get_checkout_url(),
	'hidden'   => ! isset( $_POST['login'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
) );
