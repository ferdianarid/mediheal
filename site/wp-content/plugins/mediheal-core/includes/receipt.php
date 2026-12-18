<?php
/**
 * Nota pesanan di /nota/{id}/: halaman siap cetak yang bisa disimpan sebagai PDF lewat tombol Cetak browser.
 * Pesanan yang sudah dibayar menjadi "Nota pembayaran" dengan cap LUNAS; yang belum dibayar menjadi "Tagihan".
 * Bisa dibuka oleh pemilik pesanan, pengelola toko, atau siapa pun yang memegang tautan berkunci pesanan tanpa akun.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	add_rewrite_rule( '^nota/([0-9]+)/?$', 'index.php?mh_nota=$matches[1]', 'top' );
	if ( '1' !== get_option( 'mh_nota_rw' ) ) {
		flush_rewrite_rules( false );
		update_option( 'mh_nota_rw', '1', true );
	}
} );
add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'mh_nota' ) ) );

function mh_receipt_url( $order ) {
	$url = home_url( '/nota/' . $order->get_id() . '/' );
	return $order->get_customer_id() ? $url : add_query_arg( 'key', $order->get_order_key(), $url );
}

/** Sudah dibayar? Bayar di tempat (COD) baru lunas setelah barang diterima dan pesanan selesai. */
function mh_order_is_paid( $order ) {
	if ( $order->get_date_paid() ) {
		return true;
	}
	if ( 'cod' === $order->get_payment_method() ) {
		return $order->has_status( 'completed' );
	}
	return $order->has_status( array_merge( wc_get_is_paid_statuses(), array( 'shipped' ) ) );
}

function mh_receipt_can_view( $order ) {
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return true;
	}
	if ( $order->get_customer_id() ) {
		return get_current_user_id() === $order->get_customer_id();
	}
	$key = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return $key && hash_equals( $order->get_order_key(), $key );
}

/** Nomor nota: INV-tanggal pesanan-nomor pesanan. */
function mh_receipt_number( $order ) {
	return 'INV-' . $order->get_date_created()->date_i18n( 'Ymd' ) . '-' . $order->get_order_number();
}

/* ---------- Tombol untuk pembeli ---------- */
add_filter( 'woocommerce_my_account_my_orders_actions', function ( $actions, $order ) {
	if ( mh_order_is_paid( $order ) ) {
		$actions['nota'] = array( 'url' => mh_receipt_url( $order ), 'name' => __( 'Receipt', 'mediheal' ) );
	}
	return $actions;
}, 10, 2 );

/* ---------- Tombol untuk admin di halaman pesanan ---------- */
add_action( 'woocommerce_admin_order_data_after_order_details', function ( $order ) {
	echo '<p class="form-field form-field-wide"><a class="button" target="_blank" rel="noopener" href="' . esc_url( mh_receipt_url( $order ) ) . '">' . esc_html( mh_order_is_paid( $order ) ? __( 'Print receipt', 'mediheal' ) : __( 'Print invoice', 'mediheal' ) ) . '</a></p>';
} );

/* ---------- Halaman nota ---------- */
add_action( 'template_redirect', function () {
	$id = absint( get_query_var( 'mh_nota' ) );
	if ( ! $id ) {
		return;
	}
	$order = wc_get_order( $id );
	if ( ! $order || $order instanceof WC_Order_Refund ) {
		wp_die( esc_html__( 'Receipt not found.', 'mediheal' ), '', array( 'response' => 404 ) );
	}
	if ( ! mh_receipt_can_view( $order ) ) {
		if ( ! is_user_logged_in() && $order->get_customer_id() ) {
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( mh_receipt_url( $order ) ), wc_get_page_permalink( 'myaccount' ) ) );
			exit;
		}
		wp_die( esc_html__( 'This receipt belongs to another account.', 'mediheal' ), '', array( 'response' => 403 ) );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	mh_receipt_render( $order );
	exit;
} );

function mh_receipt_render( $order ) {
	$v     = fn( $k ) => trim( (string) get_theme_mod( $k ) );
	$paid  = mh_order_is_paid( $order );
	$st    = $order->get_status();
	$stamp = $order->has_status( array( 'cancelled', 'failed' ) ) ? array( 'bad', __( 'Cancelled', 'mediheal' ) )
		: ( $order->has_status( 'refunded' ) ? array( 'bad', __( 'Refunded', 'mediheal' ) )
		: ( $paid ? array( 'ok', __( 'Paid', 'mediheal' ) ) : array( 'wait', 'cod' === $order->get_payment_method() ? __( 'Pay on delivery', 'mediheal' ) : __( 'Awaiting payment', 'mediheal' ) ) ) );
	$title = $paid ? __( 'Payment receipt', 'mediheal' ) : __( 'Invoice', 'mediheal' );
	$no    = mh_receipt_number( $order );
	$date  = fn( $d ) => $d ? $d->date_i18n( get_option( 'date_format' ) . ', H:i' ) : '';
	$store = $v( 'mh_legal' ) ? $v( 'mh_legal' ) : get_bloginfo( 'name' );
	$bill  = trim( $order->get_formatted_billing_full_name() );
	$ship  = $order->has_shipping_address() ? WC()->countries->get_formatted_address( array_merge( $order->get_address( 'shipping' ), array( 'first_name' => '', 'last_name' => '', 'company' => '' ) ), ', ' ) : '';
	$who   = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
	$tot   = $order->get_order_item_totals();
	unset( $tot['payment_method'] );
	$cash  = function_exists( 'mh_order_cashback' ) ? mh_order_cashback( $order ) : null;
	$back  = current_user_can( 'manage_woocommerce' ) && get_current_user_id() !== $order->get_customer_id() ? $order->get_edit_order_url() : ( $order->get_customer_id() ? $order->get_view_order_url() : home_url( '/' ) );
	$font  = get_stylesheet_directory_uri() . '/assets/fonts/';
	$i     = 0;
	// phpcs:disable WordPress.Security.EscapeOutput
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $title . ' ' . $no . ' · ' . get_bloginfo( 'name' ) ); ?></title>
<style>
@font-face { font-family: Inter; src: url(<?php echo esc_url( $font . 'inter-latin-wght-normal.woff2' ); ?>) format("woff2"); font-weight: 100 900; font-display: swap; }
@font-face { font-family: Inter; src: url(<?php echo esc_url( $font . 'inter-latin-ext-wght-normal.woff2' ); ?>) format("woff2"); font-weight: 100 900; font-display: swap; unicode-range: U+0100-02BA, U+1E00-1EFF; }
:root { --g: #006953; --ink: #14180c; --mu: #6f756d; --ln: #e4e7e3; --lime: #e4ff3d; }
* { box-sizing: border-box; }
body { margin: 0; background: #eef2ec; color: var(--ink); font: 400 15px/1.5 Inter, Arial, sans-serif; -webkit-font-smoothing: antialiased; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.bar { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; justify-content: space-between; gap: 12px; max-width: 860px; margin: 0 auto; padding: 14px 20px; background: #eef2ec; }
.bar a { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; color: var(--ink); font-weight: 600; text-decoration: none; }
.bar a svg { width: 18px; height: 18px; transform: scaleX(-1); }
.bar button { display: inline-flex; align-items: center; gap: 10px; min-height: 48px; padding: 0 22px; border: 0; border-radius: 99px; background: var(--g); color: #fff; font: 600 15.5px/1 Inter, Arial, sans-serif; cursor: pointer; }
.bar button:focus-visible, .bar a:focus-visible { outline: 3px solid var(--g); outline-offset: 3px; }
.bar button svg { width: 20px; height: 20px; }
.bar .sm { display: none; }
.sheet { position: relative; max-width: 820px; margin: 0 auto 48px; padding: 48px 52px 40px; border-radius: 22px; background: #fff; box-shadow: 0 20px 50px -24px rgba(0, 40, 30, .35); overflow: hidden; }
.sheet::before { content: ""; position: absolute; inset: 0 0 auto; height: 8px; background: linear-gradient(90deg, var(--g) 0 70%, var(--lime) 70%); }
.top { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; padding-bottom: 26px; border-bottom: 1px solid var(--ln); }
.brand { display: flex; align-items: center; gap: 14px; font-size: 34px; font-weight: 650; letter-spacing: -.02em; line-height: 1; }
.brand svg { width: 62px; height: 62px; flex: none; }
.doc { text-align: right; }
.doc h1 { margin: 0 0 6px; font-size: 26px; line-height: 1.2; letter-spacing: -.015em; }
.doc p { margin: 0; color: var(--mu); }
.doc b { color: var(--ink); font-weight: 600; }
.stamp { display: inline-block; margin-top: 12px; padding: 6px 16px; border: 2.5px solid; border-radius: 10px; font-size: 15px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; transform: rotate(-4deg); }
.stamp.ok { border-color: var(--g); color: var(--g); background: #eaf4ee; }
.stamp.wait { border-color: #b07a00; color: #8a5d00; background: #fff6dc; }
.stamp.bad { border-color: #b42318; color: #b42318; background: #fdecea; }
.parties { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; padding: 26px 0; border-bottom: 1px solid var(--ln); }
.parties h2, .meta dt { margin: 0 0 6px; color: var(--mu); font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
.parties p { margin: 0; overflow-wrap: break-word; }
.parties strong { display: block; margin-bottom: 2px; font-weight: 600; }
.meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 24px; margin: 0; padding: 22px 0; border-bottom: 1px solid var(--ln); }
.meta dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
table { width: 100%; border-collapse: collapse; }
.items { margin-top: 22px; }
.items th { padding: 10px 12px; background: #f3f6f1; color: var(--mu); font-size: 12px; font-weight: 600; letter-spacing: .06em; text-align: left; text-transform: uppercase; }
.items th:first-child { border-radius: 10px 0 0 10px; } .items th:last-child { border-radius: 0 10px 10px 0; }
.items td { padding: 14px 12px; border-bottom: 1px solid var(--ln); vertical-align: top; }
.items .n { width: 34px; color: var(--mu); }
.items .q, .items .p, .items .t { white-space: nowrap; text-align: right; }
.items th.q, .items th.p, .items th.t { text-align: right; }
.items .t { font-weight: 600; }
.items .pq { display: none; }
.items small { display: block; color: var(--mu); font-size: 13px; }
.sum { display: flex; justify-content: flex-end; margin-top: 18px; }
.sum table { width: min(100%, 360px); }
.sum th, .sum td { padding: 7px 0; font-weight: 400; text-align: left; }
.sum td { text-align: right; }
.sum th { color: var(--mu); }
.sum tr:last-child th, .sum tr:last-child td { padding-top: 14px; border-top: 2px solid var(--ink); color: var(--ink); font-size: 19px; font-weight: 700; }
.sum small { display: block; color: var(--mu); font-size: 12.5px; font-weight: 400; }
.cb { margin: 22px 0 0; padding: 12px 16px; border-radius: 12px; background: #ecf8c5; color: #3a4800; font-weight: 500; }
.note { margin: 18px 0 0; padding: 12px 16px; border-radius: 12px; background: #f5f7f3; }
.foot { display: flex; justify-content: space-between; gap: 20px; margin-top: 36px; padding-top: 20px; border-top: 1px dashed #cfd6cc; color: var(--mu); font-size: 13px; }
.foot p { margin: 0; }
.foot strong { color: var(--g); }
.todo { max-width: 820px; margin: -32px auto 40px; padding: 0 20px; color: #8a5d00; font-size: 14px; }
@media (max-width: 640px) {
	.bar { padding: 10px 14px; }
	.bar .lg { display: none; }
	.bar .sm { display: inline; }
	.sheet { margin: 0 0 24px; padding: 30px 20px 26px; border-radius: 0; }
	.top { flex-direction: column; gap: 14px; }
	.doc { text-align: left; }
	.brand { gap: 12px; font-size: 29px; }
	.brand svg { width: 52px; height: 52px; }
	.parties { grid-template-columns: 1fr; gap: 16px; }
	.meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.items thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
	.items tr { display: grid; grid-template-columns: 1fr auto; gap: 2px 12px; padding: 14px 0; border-bottom: 1px solid var(--ln); }
	.items td { padding: 0; border: 0; }
	.items .n, .items .p { display: none; }
	.items .nm { grid-column: 1 / -1; }
	.items .q { text-align: left; color: var(--mu); }
	.items .pq { display: inline; }
	.foot { flex-direction: column; gap: 6px; }
}
@media print {
	@page { size: A4; margin: 12mm; }
	body { background: #fff; font-size: 12.5px; }
	.bar, .todo { display: none !important; }
	.sheet { max-width: none; margin: 0; padding: 18px 4px 0; border-radius: 0; box-shadow: none; }
	.sheet::before { height: 5px; }
	.items tr { break-inside: avoid; }
}
</style>
</head>
<body>
<nav class="bar" aria-label="<?php esc_attr_e( 'Receipt actions', 'mediheal' ); ?>">
	<a href="<?php echo esc_url( $back ); ?>"><?php echo mh_icon( 'arrow' ); ?><span class="lg"><?php esc_html_e( 'Back to order', 'mediheal' ); ?></span><span class="sm"><?php esc_html_e( 'Back', 'mediheal' ); ?></span></a>
	<button type="button" onclick="window.print()"><?php echo mh_icon( 'print' ); ?><span class="lg"><?php esc_html_e( 'Print or save PDF', 'mediheal' ); ?></span><span class="sm"><?php esc_html_e( 'Print / PDF', 'mediheal' ); ?></span></button>
</nav>
<main class="sheet">
	<header class="top">
		<div class="brand"><?php echo mh_logo_mark(); ?><span><?php bloginfo( 'name' ); ?></span></div>
		<div class="doc">
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php esc_html_e( 'No.', 'mediheal' ); ?> <b><?php echo esc_html( $no ); ?></b></p>
			<span class="stamp <?php echo esc_attr( $stamp[0] ); ?>"><?php echo esc_html( $stamp[1] ); ?></span>
		</div>
	</header>
	<section class="parties">
		<div>
			<h2><?php esc_html_e( 'From', 'mediheal' ); ?></h2>
			<p><strong><?php echo esc_html( $store ); ?></strong>
			<?php foreach ( array_filter( array( $v( 'mh_address' ), $v( 'mh_phone' ), $v( 'mh_email' ), $v( 'mh_license' ) ? sprintf( /* translators: %s: licence number */ __( 'Pharmacy licence %s', 'mediheal' ), $v( 'mh_license' ) ) : '' ) ) as $l ) { echo nl2br( esc_html( $l ) ) . '<br>'; } ?></p>
		</div>
		<div>
			<h2><?php esc_html_e( 'Billed to', 'mediheal' ); ?></h2>
			<p><strong><?php echo esc_html( $bill ); ?></strong><?php echo esc_html( $order->get_billing_phone() ); ?><br><?php echo str_replace( '@', '<wbr>@', esc_html( $order->get_billing_email() ) ); ?></p>
		</div>
		<?php if ( $ship ) : ?>
		<div>
			<h2><?php esc_html_e( 'Ship to', 'mediheal' ); ?></h2>
			<p><strong><?php echo esc_html( $who ? $who : $bill ); ?></strong><?php echo wp_kses_post( $ship ); ?></p>
		</div>
		<?php endif; ?>
	</section>
	<dl class="meta">
		<div><dt><?php esc_html_e( 'Order number', 'mediheal' ); ?></dt><dd>#<?php echo esc_html( $order->get_order_number() ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Order date', 'mediheal' ); ?></dt><dd><?php echo esc_html( $date( $order->get_date_created() ) ); ?></dd></div>
		<div><dt><?php echo esc_html( $order->get_date_paid() ? __( 'Paid on', 'mediheal' ) : __( 'Status', 'mediheal' ) ); ?></dt><dd><?php echo esc_html( $order->get_date_paid() ? $date( $order->get_date_paid() ) : wc_get_order_status_name( $st ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Payment method', 'mediheal' ); ?></dt><dd><?php echo esc_html( $order->get_payment_method_title() ? $order->get_payment_method_title() : '–' ); ?></dd></div>
		<?php if ( $order->get_meta( '_mh_resi' ) ) : ?>
		<div><dt><?php esc_html_e( 'Courier', 'mediheal' ); ?></dt><dd><?php echo esc_html( strtoupper( (string) $order->get_meta( '_mh_courier' ) ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Tracking number', 'mediheal' ); ?></dt><dd><?php echo esc_html( $order->get_meta( '_mh_resi' ) ); ?></dd></div>
		<?php endif; ?>
	</dl>
	<table class="items">
		<thead><tr><th class="n">#</th><th><?php esc_html_e( 'Product', 'mediheal' ); ?></th><th class="q"><?php esc_html_e( 'Qty', 'mediheal' ); ?></th><th class="p"><?php esc_html_e( 'Price', 'mediheal' ); ?></th><th class="t"><?php esc_html_e( 'Subtotal', 'mediheal' ); ?></th></tr></thead>
		<tbody>
		<?php
		foreach ( $order->get_items() as $item ) :
			$q    = max( 1, $item->get_quantity() );
			$p    = $item->get_product();
			$meta = wp_strip_all_tags( wc_display_item_meta( $item, array( 'echo' => false, 'before' => '', 'after' => '', 'separator' => ', ', 'autop' => false ) ) );
			?>
			<tr>
				<td class="n"><?php echo (int) ++$i; ?></td>
				<td class="nm"><?php echo esc_html( $item->get_name() ); ?><?php echo $meta ? '<small>' . esc_html( $meta ) . '</small>' : ''; ?><?php echo $p && $p->get_sku() ? '<small>SKU ' . esc_html( $p->get_sku() ) . '</small>' : ''; ?></td>
				<td class="q"><?php echo (int) $q; ?><span class="pq"> × <?php echo wp_strip_all_tags( wc_price( $order->get_item_subtotal( $item, false, true ), array( 'currency' => $order->get_currency() ) ) ); ?></span></td>
				<td class="p"><?php echo wp_strip_all_tags( wc_price( $order->get_item_subtotal( $item, false, true ), array( 'currency' => $order->get_currency() ) ) ); ?></td>
				<td class="t"><?php echo wp_strip_all_tags( wc_price( $order->get_line_subtotal( $item, false, true ), array( 'currency' => $order->get_currency() ) ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<div class="sum"><table>
		<?php foreach ( $tot as $row ) : ?>
		<tr><th scope="row"><?php echo esc_html( rtrim( wp_strip_all_tags( $row['label'] ), ':' ) ); ?></th><td><?php echo wp_kses_post( $row['value'] ); ?></td></tr>
		<?php endforeach; ?>
	</table></div>
	<?php if ( $cash ) : ?><p class="cb"><?php echo esc_html( $cash[0] ); ?></p><?php endif; ?>
	<?php if ( $order->get_customer_note() ) : ?><p class="note"><strong><?php esc_html_e( 'Note', 'mediheal' ); ?>:</strong> <?php echo esc_html( $order->get_customer_note() ); ?></p><?php endif; ?>
	<footer class="foot">
		<p><strong><?php esc_html_e( 'Thank you for shopping at MediHeal.', 'mediheal' ); ?></strong><br><?php esc_html_e( 'This document was generated automatically and is valid without a signature.', 'mediheal' ); ?></p>
		<p><?php echo esc_html( preg_replace( '#^https?://#', '', home_url() ) ); ?><br><?php /* translators: %s: date */ echo esc_html( sprintf( __( 'Printed %s', 'mediheal' ), wp_date( get_option( 'date_format' ) . ', H:i' ) ) ); ?></p>
	</footer>
</main>
<?php if ( current_user_can( 'customize' ) && ! $v( 'mh_address' ) ) : ?>
<p class="todo"><?php esc_html_e( 'The pharmacy address, phone and licence are empty, so the receipt only shows the shop name. Fill them in under Appearance > Customize > Pharmacy details. Only you can see this note.', 'mediheal' ); ?></p>
<?php endif; ?>
<script>
/* Ukuran kertas mengikuti tinggi nota: tata letak cetak diukur di bingkai tersembunyi selebar kertas A4, lalu @page diatur sebelum dicetak. */
(function () {
	if (window.frameElement) return;
	var fit = function () {
		var f = document.createElement('iframe');
		f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1;
		f.style.cssText = 'position:fixed;left:-9999px;top:0;width:186mm;height:200px;border:0;visibility:hidden';
		document.body.appendChild(f);
		var d = f.contentDocument, html = document.documentElement.cloneNode(true);
		html.querySelectorAll('script').forEach(function (s) { s.remove(); });
		d.open(); d.write('<!DOCTYPE html>' + html.outerHTML); d.close();
		var css = '';
		[].forEach.call(document.styleSheets, function (sh) { [].forEach.call(sh.cssRules, function (r) {
			if (r.media && /print/.test(r.media.mediaText)) [].forEach.call(r.cssRules, function (x) { if (!/^@page/.test(x.cssText)) css += x.cssText + '\n'; });
		}); });
		var st = d.createElement('style'); st.textContent = css; d.head.appendChild(st);
		(d.fonts ? d.fonts.ready : Promise.resolve()).then(function () {
			var sheet = d.querySelector('.sheet');
			if (!sheet) return;
			var mm = Math.ceil(sheet.getBoundingClientRect().height * 25.4 / 96) + 24 + 2;
			var out = document.getElementById('mh-fit') || document.head.appendChild(document.createElement('style'));
			out.id = 'mh-fit';
			out.textContent = '@media print { @page { size: 210mm ' + mm + 'mm; margin: 12mm; } }';
			document.documentElement.dataset.fit = mm;
			f.remove();
		});
	};
	if (document.readyState === 'complete') fit(); else addEventListener('load', fit);
})();
</script>
</body>
</html>
	<?php
	// phpcs:enable
}
