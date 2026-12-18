<?php
/**
 * Isi pesanan yang dipakai bersama oleh halaman detail pesanan dan halaman pesanan diterima:
 * barang, alamat, ringkasan bayar, dan bantuan. Memakai $order; $mh_ctx = 'thanks' di halaman pesanan diterima.
 */
defined( 'ABSPATH' ) || exit;

$mh_items   = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
$mh_tax     = 'incl' === get_option( 'woocommerce_tax_display_cart' );
$mh_memo    = $order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', array( 'completed', 'processing', 'shipped' ) ) );

// Alamat dalam bentuk ringkas: nama, satu baris alamat, kontak.
$mh_address = function ( $type ) use ( $order ) {
	$a    = apply_filters( "woocommerce_order_formatted_{$type}_address", $order->get_address( $type ), $order );
	$name = trim( ( $a['first_name'] ?? '' ) . ' ' . ( $a['last_name'] ?? '' ) );
	$co   = trim( $a['company'] ?? '' );
	$line = WC()->countries->get_formatted_address( array_merge( $a, array( 'first_name' => '', 'last_name' => '', 'company' => '' ) ), ', ' );
	return array( 'name' => $name, 'company' => $co === $name ? '' : $co, 'line' => $line, 'phone' => 'shipping' === $type ? $order->get_shipping_phone() : $order->get_billing_phone() );
};
$mh_bill = $mh_address( 'billing' );
$mh_ship = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() ? $mh_address( 'shipping' ) : null;
$mh_same = $mh_ship && array_diff_key( $mh_ship, array( 'phone' => 1 ) ) === array_diff_key( $mh_bill, array( 'phone' => 1 ) ) && in_array( $mh_ship['phone'], array( '', $mh_bill['phone'] ), true );

$mh_card = function ( $title, $a, $type, $email = '' ) use ( $order ) {
	?>
	<div class="mh-od__addr">
		<h2><?php echo esc_html( $title ); ?></h2>
		<address>
			<?php if ( $a['name'] ) : ?><b><?php echo esc_html( $a['name'] ); ?></b><?php endif; ?>
			<?php if ( $a['company'] ) : ?><span><?php echo esc_html( $a['company'] ); ?></span><?php endif; ?>
			<span><?php echo wp_kses_post( $a['line'] ); ?></span>
			<?php if ( $a['phone'] ) : ?><span><?php echo esc_html( $a['phone'] ); ?></span><?php endif; ?>
			<?php if ( $email ) : ?><span><?php echo esc_html( $email ); ?></span><?php endif; ?>
			<?php do_action( 'woocommerce_order_details_after_customer_address', $type, $order ); ?>
		</address>
	</div>
	<?php
};
?>
	<div class="mh-od__cols">
		<div class="mh-od__main">
			<section class="mh-od__card woocommerce-order-details">
				<?php do_action( 'woocommerce_order_details_before_order_table', $order ); ?>
				<h2><?php esc_html_e( 'Products ordered', 'mediheal' ); ?></h2>
				<ul class="mh-od__items">
					<?php
					foreach ( $mh_items as $mh_id => $mh_i ) :
						if ( ! apply_filters( 'woocommerce_order_item_visible', true, $mh_i ) ) {
							continue;
						}
						$mh_p    = $mh_i->get_product();
						$mh_vis  = $mh_p && $mh_p->is_visible();
						$mh_url  = apply_filters( 'woocommerce_order_item_permalink', $mh_vis ? $mh_p->get_permalink( $mh_i ) : '', $mh_i, $order );
						$mh_back = abs( $order->get_qty_refunded_for_item( $mh_id ) );
						$mh_qty  = $mh_back ? '<del>' . esc_html( $mh_i->get_quantity() ) . '</del> <ins>' . esc_html( $mh_i->get_quantity() - $mh_back ) . '</ins>' : esc_html( $mh_i->get_quantity() );
						?>
					<li class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'order_item', $mh_i, $order ) ); ?>">
						<span class="mh-od__img"><?php echo $mh_p ? $mh_p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : wc_placeholder_img(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div>
							<b><?php echo wp_kses_post( apply_filters( 'woocommerce_order_item_name', $mh_url ? sprintf( '<a href="%s">%s</a>', esc_url( $mh_url ), $mh_i->get_name() ) : $mh_i->get_name(), $mh_i, $mh_vis ) ); ?></b>
							<span class="mh-od__qty"><?php echo apply_filters( 'woocommerce_order_item_quantity_html', $mh_qty . ' &times; ' . wc_price( $order->get_item_subtotal( $mh_i, $mh_tax ), array( 'currency' => $order->get_currency() ) ), $mh_i ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<?php
							do_action( 'woocommerce_order_item_meta_start', $mh_id, $mh_i, $order, false );
							wc_display_item_meta( $mh_i );
							do_action( 'woocommerce_order_item_meta_end', $mh_id, $mh_i, $order, false );
							if ( $mh_memo && $mh_p && $mh_p->get_purchase_note() ) {
								echo '<div class="mh-od__memo">' . wpautop( do_shortcode( wp_kses_post( $mh_p->get_purchase_note() ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</div>
						<strong><?php echo $order->get_formatted_line_subtotal( $mh_i ); // phpcs:ignore WordPress.Security.EscapeOutput ?></strong>
					</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $order->get_customer_note() ) : ?>
				<div class="mh-od__own"><b><?php esc_html_e( 'Your note', 'mediheal' ); ?></b><p><?php echo wp_kses( nl2br( wc_wptexturize_order_note( $order->get_customer_note() ) ), array( 'br' => array() ) ); ?></p></div>
				<?php endif; ?>
			</section>

			<?php if ( $order->get_user_id() === get_current_user_id() ) : ?>
			<section class="mh-od__card mh-od__addrs woocommerce-customer-details">
				<?php
				if ( $mh_ship ) {
					$mh_card( __( 'Delivery address', 'mediheal' ), $mh_same ? array( 'phone' => $mh_bill['phone'] ) + $mh_ship : $mh_ship, 'shipping', $mh_same ? $order->get_billing_email() : '' );
				}
				if ( $mh_same ) {
					echo '<p class="mh-od__same">' . mh_icon( 'check' ) . esc_html__( 'The billing address is the same.', 'mediheal' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					$mh_card( __( 'Billing address', 'mediheal' ), $mh_bill, 'billing', $order->get_billing_email() );
				}
				do_action( 'woocommerce_order_details_after_customer_details', $order );
				?>
			</section>
			<?php endif; ?>
			<?php
			if ( 'thanks' === ( $mh_ctx ?? '' ) && $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) :
				?>
			<section class="mh-od__card mh-od__help mh-ty__rx">
				<div><h2><?php esc_html_e( 'Does your medicine need a prescription?', 'mediheal' ); ?></h2>
				<p><?php esc_html_e( 'Upload it now so the pharmacist can check it before sending your order.', 'mediheal' ); ?></p></div>
				<a href="<?php echo esc_url( add_query_arg( 'pesanan', $order->get_id(), mh_page_url( 'upload-prescription' ) ) ); ?>"><?php echo mh_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Upload prescription', 'mediheal' ); ?></a>
			</section>
			<?php endif; ?>
		</div>

		<aside class="mh-od__side">
			<section class="mh-od__card mh-od__sum">
				<h2><?php esc_html_e( 'Payment summary', 'mediheal' ); ?></h2>
				<dl>
					<?php foreach ( $order->get_order_item_totals() as $mh_k => $mh_t ) : ?>
					<div class="is-<?php echo esc_attr( sanitize_html_class( $mh_k ) ); ?>"><dt><?php echo esc_html( rtrim( $mh_t['label'], ': ' ) ); ?></dt><dd><?php echo wp_kses_post( str_replace( '&nbsp;<small', ' <small', $mh_t['value'] ) ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
				<?php do_action( 'woocommerce_order_details_after_order_table', $order ); ?>
			</section>
			<?php
			// Keluaran plugin lain di halaman ini (misalnya info pembayaran Midtrans). Tabel bawaan sudah diganti di atas.
			ob_start();
			if ( 'thanks' === ( $mh_ctx ?? '' ) ) {
				remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
				if ( 'cod' !== $order->get_payment_method() ) {
					do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
				}
				do_action( 'woocommerce_thankyou', $order->get_id() );
			} else {
				remove_action( 'woocommerce_view_order', 'woocommerce_order_details_table', 10 );
				remove_action( 'woocommerce_view_order', 'mh_track_view_order', 1 );
				do_action( 'woocommerce_view_order', $order->get_id() );
			}
			do_action( 'woocommerce_after_order_details', $order );
			$mh_more = trim( ob_get_clean() );
			if ( $mh_more ) {
				echo '<section class="mh-od__card mh-od__more">' . $mh_more . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<section class="mh-od__card mh-od__help">
				<h2><?php esc_html_e( 'Need help?', 'mediheal' ); ?></h2>
				<p><?php /* translators: %s: order number */ echo esc_html( sprintf( __( 'Contact the pharmacy and mention order number #%s.', 'mediheal' ), $order->get_order_number() ) ); ?></p>
				<?php echo function_exists( 'mh_chat_order_button' ) ? mh_chat_order_button( $order ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<a href="<?php echo esc_url( mh_page_url( 'kontak' ) ); ?>"><?php echo mh_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Contact us', 'mediheal' ); ?></a>
			</section>
		</aside>
	</div>
