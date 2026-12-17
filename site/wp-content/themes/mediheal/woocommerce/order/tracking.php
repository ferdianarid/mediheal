<?php
/**
 * Hasil lacak pesanan. Menggantikan templat WooCommerce order/tracking.php.
 * Siapa pun yang tahu nomor pesanan dan email bisa membukanya, jadi nama obat, alamat, dan telepon sengaja tidak ditampilkan.
 *
 * @version 10.6.0
 */
defined( 'ABSPATH' ) || exit;
$order = wc_get_order( $order->get_id() ); // Muat ulang: status bisa baru saja berubah setelah dicek ke Midtrans.
$mh_n  = $order->get_item_count();
?>
<div class="mh-up mh-trk">
	<div class="mh-trk__main mh-od">
		<section class="mh-od__card mh-od__status">
			<?php echo mh_order_pill( $order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h2 class="mh-od__msg"><?php echo esc_html( mh_order_message( $order ) ); ?></h2>
			<p class="mh-od__date"><?php /* translators: 1: order number, 2: date */ echo esc_html( sprintf( __( 'Order #%1$s, placed on %2$s', 'mediheal' ), $order->get_order_number(), wc_format_datetime( $order->get_date_created() ) ) ); ?></p>
			<?php
			if ( 'bad' !== mh_order_tone( $order ) ) {
				mh_track_timeline( $order );
			}
			?>
		</section>
		<section class="mh-od__card mh-od__sum mh-trk__sum">
			<h2><?php esc_html_e( 'Summary', 'mediheal' ); ?></h2>
			<dl>
				<div><dt><?php esc_html_e( 'Contents', 'mediheal' ); ?></dt><dd><?php /* translators: %d: number of items */ echo esc_html( sprintf( __( '%d items', 'mediheal' ), $mh_n ) ); ?></dd></div>
				<?php if ( $order->get_payment_method_title() ) : ?><div><dt><?php esc_html_e( 'Payment', 'mediheal' ); ?></dt><dd><?php echo esc_html( $order->get_payment_method_title() ); ?></dd></div><?php endif; ?>
				<div class="is-order_total"><dt><?php esc_html_e( 'Total', 'mediheal' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></dd></div>
			</dl>
			<p class="mh-trk__note"><?php echo mh_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'To protect your privacy, product names and the address are not shown here.', 'mediheal' ); ?></span></p>
		</section>
		<a class="mh-trk__again" href="<?php echo esc_url( mh_track_url() ); ?>"><?php esc_html_e( 'Track another order', 'mediheal' ); ?></a>
	</div>
	<?php mh_track_side(); ?>
</div>
