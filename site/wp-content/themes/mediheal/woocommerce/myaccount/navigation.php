<?php
/**
 * Menu akun: pemilik akun di atas, ikon di tiap menu, dan jumlah pesanan yang belum dibayar. Menggantikan myaccount/navigation.php.
 *
 * @version 9.3.0
 */
defined( 'ABSPATH' ) || exit;

$mh_u     = wp_get_current_user();
$mh_name  = trim( "$mh_u->first_name $mh_u->last_name" ) ?: $mh_u->display_name;
$mh_init  = implode( '', array_map( fn( $w ) => mb_substr( $w, 0, 1 ), array_slice( preg_split( '/\s+/u', trim( $mh_name ) ) ?: array(), 0, 2 ) ) );
$mh_icons = array( 'dashboard' => 'user', 'orders' => 'basket', 'edit-address' => 'pin', 'edit-account' => 'lock', 'customer-logout' => 'logout' );
$mh_due   = mh_order_counts()['belum-dibayar'] ?? 0;

do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e( 'Account pages', 'woocommerce' ); ?>">
	<div class="mh-me"><i aria-hidden="true"><?php echo esc_html( mb_strtoupper( $mh_init ) ); ?></i><div><b><?php echo esc_html( $mh_name ); ?></b><span><?php echo esc_html( $mh_u->user_email ); ?></span></div></div>
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $mh_k => $mh_l ) : ?>
		<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $mh_k ) ); ?>">
			<a href="<?php echo esc_url( wc_get_account_endpoint_url( $mh_k ) ); ?>"<?php echo wc_is_current_account_menu_item( $mh_k ) ? ' aria-current="page"' : ''; ?>>
				<?php echo isset( $mh_icons[ $mh_k ] ) ? mh_icon( $mh_icons[ $mh_k ] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( $mh_l ); ?>
				<?php if ( 'orders' === $mh_k && $mh_due ) : ?><em><?php echo (int) $mh_due; ?><span class="screen-reader-text"> <?php esc_html_e( 'unpaid', 'mediheal' ); ?></span></em><?php endif; ?>
			</a>
		</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
