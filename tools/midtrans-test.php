<?php
/** Menguji integrasi Midtrans tanpa akun: jawaban server ditiru lewat kait uji milik pustaka Midtrans. Tidak menyimpan kunci apa pun. */
namespace Midtrans { class VT_Tests { public static $stubHttp = false, $stubHttpResponse, $stubHttpStatus = array( 'http_code' => 201 ), $lastHttpRequest; } }
namespace {
require __DIR__ . '/boot.php';
foreach ( wc_get_orders( array( 'limit' => 3, 'billing_email' => 'buyer@example.test' ) ) as $o ) { echo '#', $o->get_id(), ' ', $o->get_status(), ' ', $o->get_transaction_id(), ': ', implode( ' | ', array_map( fn( $n ) => $n->content, wc_get_order_notes( array( 'order_id' => $o->get_id() ) ) ) ), "\n"; }
$ids = fn() => array_keys( WC()->payment_gateways()->get_available_payment_gateways() );
set_current_screen( 'front' ); wc_load_cart();
echo 'checkout tanpa kunci: ', implode( ',', $ids() ), "\n";
add_filter( 'option_woocommerce_midtrans_settings', fn( $s ) => array( 'server_key_v2_sandbox' => 'SB-Mid-server-UJI', 'client_key_v2_sandbox' => 'SB-Mid-client-UJI' ) + $s );
echo 'checkout dengan kunci: ', implode( ',', $ids() ), ' | demo: ', mh_demo_payment_allowed() ? 'aktif' : 'mati', "\n";
try { WC_Midtrans_API::createSnapTransaction( array( 'transaction_details' => array( 'order_id' => 'uji-' . time(), 'gross_amount' => 10000 ) ) ); echo "?\n"; } catch ( \Exception $e ) { echo 'server Sandbox asli menjawab: ', substr( preg_replace( '/\s+/', ' ', $e->getMessage() ), 0, 190 ), "\n"; }
$p = wc_get_product( wc_get_product_id_by_sku( 'MH-307' ) );
$new = function () use ( $p ) { $o = wc_create_order(); $o->add_product( $p, 2 ); $o->set_billing_email( 'buyer@example.test' ); $o->set_billing_first_name( 'Test' ); $o->set_payment_method( 'midtrans' ); $o->calculate_totals(); $o->save(); return $o; };
\Midtrans\VT_Tests::$stubHttp = true;
$o = $new(); $g = new WC_Gateway_Midtrans();
$d = $g->getPaymentRequestData( $o->get_id() ); echo 'data ke Midtrans: ', $d['transaction_details']['gross_amount'], ' = total pesanan ', $o->get_total(), "\n";
foreach ( array(
	array( 'pending', 330000 ), array( 'settlement', 330000 ), array( 'settlement', 1000 ), array( 'capture', 330000, 'accept' ), array( 'capture', 330000, 'challenge' ), array( 'expire', 330000 ), array( 'deny', 330000 ),
) as $c ) {
	$o = $new();
	\Midtrans\VT_Tests::$stubHttpResponse = wp_json_encode( array( 'status_code' => '200', 'transaction_status' => $c[0], 'fraud_status' => $c[2] ?? 'accept', 'gross_amount' => $c[1] . '.00', 'currency' => 'IDR', 'payment_type' => 'bank_transfer', 'transaction_id' => 'uji-trx', 'order_id' => (string) $o->get_id() ) );
	\Midtrans\VT_Tests::$stubHttpStatus = array( 'http_code' => 200 );
	mh_midtrans_sync( $o ); echo str_pad( implode( ' ', $c ), 26 ), ' -> ', wc_get_order( $o->get_id() )->get_status(), "\n";
}
$_GET['snap_token'] = 'uji'; $o = $new(); ob_start(); do_action( 'woocommerce_receipt_midtrans', $o->get_id() ); $h = ob_get_clean(); $o->update_meta_data( '_mt_payment_url', 'https://example.test/' ); $o->save();
echo 'halaman bayar: ', trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( preg_replace( '#<script.*?</script>#s', '', $h ) ) ) ), ' | snap sandbox: ', strpos( $h, 'app.sandbox.midtrans.com/snap/snap.js' ) ? 'ya' : 'tidak', "\n";
}
