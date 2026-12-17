<?php
/**
 * Masuk dan daftar dalam satu kartu dengan dua tab. Menggantikan templat WooCommerce myaccount/form-login.php.
 *
 * @version 9.9.0
 */
defined( 'ABSPATH' ) || exit;

$mh_can = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
$mh_reg = $mh_can && mh_is_register();
// phpcs:disable WordPress.Security.NonceVerification.Missing
$mh_old = fn( $k ) => isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
// phpcs:enable
do_action( 'woocommerce_before_customer_login_form' );
?>
<div class="mh-auth" id="customer_login">
	<div class="mh-auth__box">
		<?php if ( $mh_can ) : ?>
		<nav class="mh-auth__tabs" aria-label="<?php esc_attr_e( 'Log in or sign up', 'mediheal' ); ?>">
			<a href="<?php echo esc_url( mh_login_url() ); ?>"<?php echo $mh_reg ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Log in', 'mediheal' ); ?></a>
			<a href="<?php echo esc_url( mh_register_url() ); ?>"<?php echo $mh_reg ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Sign up', 'mediheal' ); ?></a>
		</nav>
		<?php endif; ?>

		<?php if ( ! $mh_reg ) : ?>
		<form class="woocommerce-form woocommerce-form-login login" method="post">
			<?php do_action( 'woocommerce_login_form_start' ); ?>
			<p class="form-row"><label for="username"><?php esc_html_e( 'Email or username', 'mediheal' ); ?></label><input type="text" class="input-text" name="username" id="username" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?php echo esc_attr( $mh_old( 'username' ) ); ?>"></p>
			<p class="form-row"><label for="password"><?php esc_html_e( 'Password', 'mediheal' ); ?></label><input type="password" class="woocommerce-Input input-text" name="password" id="password" autocomplete="current-password" required></p>
			<?php do_action( 'woocommerce_login_form' ); ?>
			<div class="mh-auth__row">
				<label class="woocommerce-form__label-for-checkbox"><input name="rememberme" type="checkbox" id="rememberme" value="forever"> <span><?php esc_html_e( 'Keep me logged in', 'mediheal' ); ?></span></label>
				<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot password?', 'mediheal' ); ?></a>
			</div>
			<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
			<button type="submit" class="button woocommerce-form-login__submit" name="login" value="1"><?php esc_html_e( 'Log in', 'mediheal' ); ?></button>
			<?php do_action( 'woocommerce_login_form_end' ); ?>
		</form>
		<?php else : ?>
		<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?>>
			<?php do_action( 'woocommerce_register_form_start' ); ?>
			<p class="form-row"><label for="mh_name"><?php esc_html_e( 'Full name', 'mediheal' ); ?></label><input type="text" class="input-text" name="mh_name" id="mh_name" autocomplete="name" required value="<?php echo esc_attr( $mh_old( 'mh_name' ) ); ?>"></p>
			<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
			<p class="form-row"><label for="reg_username"><?php esc_html_e( 'Username', 'mediheal' ); ?></label><input type="text" class="input-text" name="username" id="reg_username" autocomplete="username" required value="<?php echo esc_attr( $mh_old( 'username' ) ); ?>"></p>
			<?php endif; ?>
			<p class="form-row"><label for="reg_email"><?php esc_html_e( 'Email', 'mediheal' ); ?></label><input type="email" class="input-text" name="email" id="reg_email" autocomplete="email" required value="<?php echo esc_attr( $mh_old( 'email' ) ); ?>"></p>
			<p class="form-row"><label for="mh_tel"><?php esc_html_e( 'Phone or WhatsApp', 'mediheal' ); ?> <span class="optional">(<?php esc_html_e( 'optional', 'mediheal' ); ?>)</span></label><input type="tel" class="input-text" name="mh_tel" id="mh_tel" autocomplete="tel" value="<?php echo esc_attr( $mh_old( 'mh_tel' ) ); ?>"></p>
			<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
			<p class="form-row"><label for="reg_password"><?php esc_html_e( 'Password', 'mediheal' ); ?></label><input type="password" class="woocommerce-Input input-text" name="password" id="reg_password" autocomplete="new-password" minlength="8" required aria-describedby="mh-pass-hint"><small id="mh-pass-hint"><?php esc_html_e( 'At least 8 characters. Mix letters and numbers.', 'mediheal' ); ?></small></p>
			<?php else : ?>
			<p><?php esc_html_e( 'A link to set your password will be sent to your email.', 'mediheal' ); ?></p>
			<?php endif; ?>
			<?php
			do_action( 'woocommerce_register_form' );
			wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' );
			?>
			<button type="submit" class="button woocommerce-form-register__submit" name="register" value="1"><?php esc_html_e( 'Create account', 'mediheal' ); ?></button>
			<?php do_action( 'woocommerce_register_form_end' ); ?>
		</form>
		<?php endif; ?>
	</div>

	<aside class="mh-auth__side">
		<h2><?php esc_html_e( 'One account for all your orders', 'mediheal' ); ?></h2>
		<ul>
			<?php foreach ( array( array( 'truck', __( 'See order status and tracking numbers without typing the order number.', 'mediheal' ) ), array( 'pin', __( 'Your address is saved, so checkout is faster.', 'mediheal' ) ), array( 'basket', __( 'Reorder the same products with one click.', 'mediheal' ) ) ) as $mh_b ) : ?>
			<li><i><?php echo mh_icon( $mh_b[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i><span><?php echo esc_html( $mh_b[1] ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( 'yes' === get_option( 'woocommerce_enable_guest_checkout' ) ) : ?>
		<p><?php esc_html_e( 'Ordered without an account?', 'mediheal' ); ?> <a href="<?php echo esc_url( mh_track_url() ); ?>"><?php esc_html_e( 'Track your order here', 'mediheal' ); ?></a></p>
		<?php endif; ?>
	</aside>
</div>
<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
