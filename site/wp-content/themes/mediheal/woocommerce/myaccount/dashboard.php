<?php
/**
 * Ringkasan akun: pesanan yang perlu perhatian, pesanan terakhir, alamat, profil, dan jalan pintas.
 * Menggantikan templat WooCommerce myaccount/dashboard.php.
 *
 * @version 4.4.0
 */
defined( 'ABSPATH' ) || exit;

$mh_n   = mh_order_counts();
$mh_get = fn( $st, $n ) => wc_get_orders( array_filter( array( 'customer' => get_current_user_id(), 'limit' => $n, 'orderby' => 'date', 'order' => 'DESC', 'status' => $st ) ) );
// Yang belum dibayar lebih dulu, lalu yang masih berjalan.
$mh_o    = $mh_n[''] ? ( $mh_get( mh_order_groups()['belum-dibayar'][1], 1 )[0] ?? $mh_get( array( 'shipped', 'processing', 'on-hold' ), 1 )[0] ?? null ) : null;
$mh_list = $mh_n[''] ? array_slice( array_filter( $mh_get( null, 4 ), fn( $x ) => ! $mh_o || $x->get_id() !== $mh_o->get_id() ), 0, 3 ) : array();
$mh_c    = new WC_Customer( get_current_user_id() );
$mh_addr = mh_saved_address( 'billing' );
?>
<div class="mh-od mh-dash">
	<?php if ( $mh_o ) : ?>
		<?php mh_order_panel( $mh_o ); ?>
	<?php elseif ( ! $mh_n[''] ) : ?>
	<section class="mh-od__card mh-od__status">
		<div class="mh-od__head">
			<div><h2 class="mh-od__msg"><?php esc_html_e( 'You have no orders yet.', 'mediheal' ); ?></h2><p class="mh-od__date"><?php esc_html_e( 'After you order, its status appears here.', 'mediheal' ); ?></p></div>
			<div class="mh-od__act"><a class="mh-btn mh-btn--green" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop now', 'mediheal' ); ?></a></div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $mh_list ) : ?>
	<section class="mh-dash__sec">
		<div class="mh-dash__top"><h2><?php $mh_o ? esc_html_e( 'Other orders', 'mediheal' ) : esc_html_e( 'Recent orders', 'mediheal' ); ?></h2><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php /* translators: %d: number of orders */ echo esc_html( sprintf( __( 'View all (%d)', 'mediheal' ), $mh_n[''] ) ); ?></a></div>
		<ul class="mh-ords"><?php array_map( 'mh_order_card', $mh_list ); ?></ul>
	</section>
	<?php endif; ?>

	<div class="mh-dash__two">
		<section class="mh-od__card">
			<div class="mh-dash__top"><h2><?php esc_html_e( 'Main address', 'mediheal' ); ?></h2><?php if ( $mh_addr ) : ?><a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', 'billing' ) ); ?>"><?php esc_html_e( 'Change', 'mediheal' ); ?><span class="screen-reader-text"> <?php esc_html_e( 'main address', 'mediheal' ); ?></span></a><?php endif; ?></div>
			<?php if ( $mh_addr ) : ?>
				<?php echo $mh_addr; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
			<p><?php esc_html_e( 'Not filled in yet. Add it now so checkout is faster.', 'mediheal' ); ?></p>
			<a class="mh-btn mh-btn--line" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', 'billing' ) ); ?>"><?php esc_html_e( 'Add address', 'mediheal' ); ?></a>
			<?php endif; ?>
		</section>
		<section class="mh-od__card">
			<div class="mh-dash__top"><h2><?php esc_html_e( 'Profile', 'mediheal' ); ?></h2><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'Change', 'mediheal' ); ?><span class="screen-reader-text"> <?php esc_html_e( 'profile', 'mediheal' ); ?></span></a></div>
			<address><b><?php echo esc_html( trim( "$current_user->first_name $current_user->last_name" ) ?: $current_user->display_name ); ?></b><span><?php echo esc_html( $current_user->user_email ); ?></span><?php if ( $mh_c->get_billing_phone() ) : ?><span><?php echo esc_html( $mh_c->get_billing_phone() ); ?></span><?php endif; ?></address>
		</section>
	</div>

	<ul class="mh-dash__tiles">
		<?php
		foreach ( array(
			array( mh_page_url( 'wishlist' ), 'heart', __( 'Wishlist', 'mediheal' ), __( 'Products you saved', 'mediheal' ) ),
			array( mh_promo_url(), 'tag', __( 'Promos and coupons', 'mediheal' ), __( 'Coupons you can use', 'mediheal' ) ),
			array( mh_page_url( 'bantuan' ), 'help', __( 'Help', 'mediheal' ), __( 'Orders, payment, and delivery', 'mediheal' ) ),
		) as $mh_t ) :
			?>
		<li><a href="<?php echo esc_url( $mh_t[0] ); ?>"><?php echo mh_icon( $mh_t[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><b><?php echo esc_html( $mh_t[2] ); ?></b><span><?php echo esc_html( $mh_t[3] ); ?></span></a></li>
		<?php endforeach; ?>
	</ul>
	<?php
	do_action( 'woocommerce_account_dashboard' );
	do_action( 'woocommerce_before_my_account' );
	do_action( 'woocommerce_after_my_account' );
	?>
</div>
