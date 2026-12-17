<?php
/**
 * Profil dan kata sandi. Nama depan dan belakang jadi satu kolom, dipecah di mediheal-core/includes/account-pages.php.
 * Menggantikan myaccount/form-edit-account.php.
 *
 * @version 11.0.0
 */
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$mh_sent = isset( $_POST['save_account_details'] );
$mh_name = $mh_sent ? trim( wc_get_post_data_by_key( 'account_first_name' ) . ' ' . wc_get_post_data_by_key( 'account_last_name' ) ) : ( trim( "$user->first_name $user->last_name" ) ?: $user->display_name );
$mh_open = $mh_sent && ( ! empty( $_POST['password_current'] ) || ! empty( $_POST['password_1'] ) || ! empty( $_POST['password_2'] ) );
// phpcs:enable
$mh_req  = '&nbsp;<span class="required" aria-hidden="true">*</span>';

do_action( 'woocommerce_before_edit_account_form' );
?>
<form class="woocommerce-EditAccountForm edit-account mh-form" action="" method="post" novalidate <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>
	<p class="form-row"><label for="account_first_name"><?php esc_html_e( 'Full name', 'mediheal' ); ?><?php echo $mh_req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label><input type="text" class="input-text" name="account_first_name" id="account_first_name" autocomplete="name" value="<?php echo esc_attr( $mh_name ); ?>" aria-required="true"></p>
	<p class="form-row"><label for="mh_tel"><?php esc_html_e( 'Phone or WhatsApp', 'mediheal' ); ?></label><input type="tel" class="input-text" name="mh_tel" id="mh_tel" autocomplete="tel" inputmode="tel" placeholder="081234567890" value="<?php echo esc_attr( wc_get_post_data_by_key( 'mh_tel', ( new WC_Customer( $user->ID ) )->get_billing_phone() ) ); ?>"></p>
	<p class="form-row"><label for="account_email"><?php esc_html_e( 'Email', 'mediheal' ); ?><?php echo $mh_req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label><input type="email" class="input-text" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( wc_get_post_data_by_key( 'account_email', $user->user_email ) ); ?>" aria-required="true" aria-describedby="mh-email-note"><small id="mh-email-note"><?php esc_html_e( 'For logging in and order updates.', 'mediheal' ); ?></small></p>
	<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>

	<details class="mh-form__pass"<?php echo $mh_open ? ' open' : ''; ?>>
		<summary><span><b><?php esc_html_e( 'Change password', 'mediheal' ); ?></b><small><?php esc_html_e( 'Open only if you want a new password.', 'mediheal' ); ?></small></span><?php echo mh_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
		<div>
			<p class="form-row"><label for="password_current"><?php esc_html_e( 'Current password', 'mediheal' ); ?></label><input type="password" class="woocommerce-Input input-text" name="password_current" id="password_current" autocomplete="current-password"></p>
			<p class="form-row"><label for="password_1"><?php esc_html_e( 'New password', 'mediheal' ); ?></label><input type="password" class="woocommerce-Input input-text" name="password_1" id="password_1" autocomplete="new-password" placeholder="<?php esc_attr_e( 'At least 8 characters', 'mediheal' ); ?>"></p>
			<p class="form-row"><label for="password_2"><?php esc_html_e( 'Repeat the new password', 'mediheal' ); ?></label><input type="password" class="woocommerce-Input input-text" name="password_2" id="password_2" autocomplete="new-password"></p>
			<p class="mh-form__lost"><a href="<?php echo esc_url( wc_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot your current password?', 'mediheal' ); ?></a></p>
		</div>
	</details>

	<?php do_action( 'woocommerce_edit_account_form' ); ?>
	<div class="mh-form__end">
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<button type="submit" class="woocommerce-Button button" name="save_account_details" value="1"><?php esc_html_e( 'Save changes', 'woocommerce' ); ?></button>
		<input type="hidden" name="action" value="save_account_details">
	</div>
	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>
<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
