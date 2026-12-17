<?php
defined( 'ABSPATH' ) || exit;

/**
 * Pembayaran online tiruan untuk demo di komputer sendiri, tanpa akun Midtrans.
 * Mati sendiri begitu kunci Midtrans diisi, atau bila situs tidak berjalan di alamat lokal.
 */
function mh_demo_payment_allowed() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return 'local' === wp_get_environment_type() && preg_match( '/^(localhost|127\.0\.0\.1|.+\.(localhost|test))$/', $host ) && ! mh_midtrans_ready();
}

class MH_Demo_Payment extends WC_Payment_Gateway {
	public function __construct() {
		$this->id                 = 'mh_demo';
		$this->method_title       = __( 'Online payment (local demo)', 'mediheal' );
		$this->method_description = __( 'Simulates QRIS, bank transfer, e-wallet and card payments. Works only on a local address and turns off once the Midtrans keys are filled in.', 'mediheal' );
		$this->has_fields         = false;
		$this->form_fields        = array( 'enabled' => array( 'title' => __( 'Status', 'mediheal' ), 'type' => 'checkbox', 'label' => __( 'Enable the demo payment', 'mediheal' ), 'default' => 'yes' ) );
		$this->init_settings();
		$this->enabled     = $this->get_option( 'enabled' );
		$this->title       = __( 'Online payment (demo)', 'mediheal' );
		$this->description = __( 'QRIS, bank transfer, e-wallet or card. This is a simulation: no real money is charged.', 'mediheal' );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt' ) );
	}

	public function is_available() {
		return parent::is_available() && mh_demo_payment_allowed();
	}

	public function process_payment( $order_id ) {
		return array( 'result' => 'success', 'redirect' => wc_get_order( $order_id )->get_checkout_payment_url( true ) );
	}

	public static function methods() {
		return array(
			'qris'   => array( 'QRIS', __( 'All e-wallet and mobile banking apps', 'mediheal' ) ),
			'va'     => array( __( 'Virtual account', 'mediheal' ), __( 'Transfer from any bank', 'mediheal' ) ),
			'wallet' => array( __( 'E-wallet', 'mediheal' ), __( 'Continue in the app on your phone', 'mediheal' ) ),
			'card'   => array( __( 'Credit or debit card', 'mediheal' ), __( 'Visa, Mastercard, JCB', 'mediheal' ) ),
		);
	}

	public function receipt( $order_id ) {
		$order = wc_get_order( $order_id );
		$how   = array(
			'qris'   => '<img src="' . esc_url( MH_CORE_URL . 'assets/demo-qr.svg' ) . '" width="190" height="190" alt="' . esc_attr__( 'Demo QR code', 'mediheal' ) . '"><p>' . esc_html__( 'With a real payment, the customer scans this code. This demo code cannot be paid.', 'mediheal' ) . '</p>',
			'va'     => '<p>' . esc_html__( 'Virtual account number', 'mediheal' ) . '</p><strong class="mh-pay__va">0000 0000 ' . esc_html( trim( chunk_split( str_pad( $order_id, 8, '0', STR_PAD_LEFT ), 4, ' ' ) ) ) . '</strong><p>' . esc_html__( 'With a real payment, the customer transfers to this number. This demo number is not valid.', 'mediheal' ) . '</p>',
			'wallet' => '<p>' . esc_html__( 'With a real payment, the customer is taken to the e-wallet app to confirm.', 'mediheal' ) . '</p>',
			'card'   => '<p>' . esc_html__( 'With a real payment, the card form appears here. The demo never asks for a card number.', 'mediheal' ) . '</p>',
		);
		echo '<form method="post" class="mh-pay"><p class="mh-pay__note">' . esc_html__( 'Demo mode. No real money is charged.', 'mediheal' ) . '</p><fieldset><legend>' . esc_html__( 'Choose how to pay', 'mediheal' ) . '</legend>';
		foreach ( self::methods() as $k => $m ) {
			echo '<div class="mh-pay__opt"><label><input type="radio" name="mh_demo_method" value="' . esc_attr( $k ) . '"' . checked( 'qris', $k, false ) . '><span><b>' . esc_html( $m[0] ) . '</b>' . esc_html( $m[1] ) . '</span></label><div class="mh-pay__how">' . $how[ $k ] . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</fieldset><input type="hidden" name="mh_demo_order" value="' . esc_attr( $order_id ) . '">';
		wp_nonce_field( 'mh_demo_' . $order_id, 'mh_demo_nonce' );
		/* translators: %s: order total */
		echo '<div class="mh-pay__act"><button class="mh-btn mh-btn--green" name="mh_demo_result" value="paid">' . esc_html( sprintf( __( 'Simulate paying %s', 'mediheal' ), html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total() ) ) ) ) ) . '</button><button class="mh-btn mh-btn--line" name="mh_demo_result" value="failed">' . esc_html__( 'Simulate a failed payment', 'mediheal' ) . '</button></div></form>';
	}
}

add_filter( 'woocommerce_payment_gateways', function ( $g ) {
	$g[] = 'MH_Demo_Payment';
	return $g;
} );

add_action( 'template_redirect', function () {
	if ( ! isset( $_POST['mh_demo_order'] ) || ! is_wc_endpoint_url( 'order-pay' ) || ! mh_demo_payment_allowed() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
	$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
	$nonce = sanitize_text_field( wp_unslash( $_POST['mh_demo_nonce'] ?? '' ) );
	if ( ! $order || 'mh_demo' !== $order->get_payment_method() || ! hash_equals( $order->get_order_key(), $key ) || ! wp_verify_nonce( $nonce, 'mh_demo_' . $order->get_id() ) || ! $order->needs_payment() ) {
		return;
	}
	$all    = MH_Demo_Payment::methods();
	$method = $all[ sanitize_key( $_POST['mh_demo_method'] ?? '' ) ][0] ?? 'QRIS';
	if ( 'paid' === sanitize_key( $_POST['mh_demo_result'] ?? '' ) ) {
		/* translators: %s: payment method */
		$order->add_order_note( sprintf( __( 'DEMO payment with %s. No real money was received.', 'mediheal' ), $method ) );
		$order->payment_complete( 'DEMO-' . $order->get_id() );
		WC()->cart->empty_cart();
		wp_safe_redirect( $order->get_checkout_order_received_url() );
	} else {
		/* translators: %s: payment method */
		$order->update_status( 'failed', sprintf( __( 'DEMO payment with %s was set to fail.', 'mediheal' ), $method ) );
		wc_add_notice( __( 'The payment failed. Please try again or choose another method.', 'mediheal' ), 'error' );
		wp_safe_redirect( $order->get_checkout_payment_url( true ) );
	}
	exit;
} );
