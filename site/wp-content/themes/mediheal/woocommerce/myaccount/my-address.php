<?php
/**
 * Alamat tersimpan. Menggantikan myaccount/my-address.php.
 *
 * @version 9.3.0
 */
defined( 'ABSPATH' ) || exit;

$mh_types = array( 'billing' => array( __( 'Filled in automatically at checkout.', 'mediheal' ), __( 'Not filled in yet. Add it now so checkout is faster.', 'mediheal' ) ) );
if ( ! wc_ship_to_billing_address_only() && wc_shipping_enabled() ) {
	$mh_types['shipping'] = array( __( 'Used when you choose “Send to another person or address” at checkout.', 'mediheal' ), __( 'Optional. Useful if you often send medicine to your parents or other family.', 'mediheal' ) );
}
?>
<div class="mh-od"><div class="mh-dash__two">
	<?php foreach ( $mh_types as $mh_t => $mh_d ) : ?>
		<?php $mh_a = mh_saved_address( $mh_t ); ?>
	<section class="mh-od__card mh-adr">
		<h2><?php echo esc_html( mh_address_titles()[ $mh_t ] ); ?></h2>
		<p><?php echo esc_html( $mh_d[ $mh_a ? 0 : 1 ] ); ?></p>
		<?php echo $mh_a; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php do_action( 'woocommerce_my_account_after_my_address', $mh_t ); ?>
		<a class="mh-btn <?php echo $mh_a || 'shipping' === $mh_t ? 'mh-btn--line' : 'mh-btn--green'; ?>" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', $mh_t ) ); ?>"><?php $mh_a ? esc_html_e( 'Change address', 'mediheal' ) : esc_html_e( 'Add address', 'mediheal' ); ?><span class="screen-reader-text">: <?php echo esc_html( mh_address_titles()[ $mh_t ] ); ?></span></a>
	</section>
	<?php endforeach; ?>
</div></div>
