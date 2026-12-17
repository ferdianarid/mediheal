<?php
/**
 * Formulir alamat. Isiannya diatur di mediheal-core/includes/account-pages.php. Menggantikan myaccount/form-edit-address.php.
 *
 * @version 9.3.0
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_edit_account_address_form' );

if ( ! $load_address ) {
	wc_get_template( 'myaccount/my-address.php' );
} else {
	$mh_all = wc_get_account_endpoint_url( 'edit-address' );
	// Setelah gagal disimpan, nama sudah terpecah dua di kiriman; satukan lagi.
	$mh_val = function ( $k, $f ) use ( $load_address ) {
		$v = wc_get_post_data_by_key( $k, $f['value'] ?? '' );
		return "{$load_address}_first_name" === $k && isset( $_POST[ $k ] ) ? trim( $v . ' ' . wc_get_post_data_by_key( "{$load_address}_last_name" ) ) : $v; // phpcs:ignore WordPress.Security.NonceVerification
	};
	?>
	<form method="post" novalidate class="mh-form">
		<a class="mh-od__back" href="<?php echo esc_url( $mh_all ); ?>"><?php echo mh_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'All addresses', 'mediheal' ); ?></a>
		<div class="woocommerce-address-fields">
			<?php do_action( "woocommerce_before_edit_address_form_{$load_address}" ); ?>
			<div class="woocommerce-address-fields__field-wrapper">
				<?php
				foreach ( $address as $mh_k => $mh_f ) {
					woocommerce_form_field( $mh_k, $mh_f, $mh_val( $mh_k, $mh_f ) );
				}
				?>
			</div>
			<?php do_action( "woocommerce_after_edit_address_form_{$load_address}" ); ?>
			<div class="mh-form__end">
				<button type="submit" class="button" name="save_address" value="1"><?php esc_html_e( 'Save address', 'woocommerce' ); ?></button>
				<a class="mh-btn mh-btn--line" href="<?php echo esc_url( $mh_all ); ?>"><?php esc_html_e( 'Cancel', 'mediheal' ); ?></a>
				<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
				<input type="hidden" name="action" value="edit_address">
			</div>
		</div>
	</form>
	<?php
}
do_action( 'woocommerce_after_edit_account_address_form' );
