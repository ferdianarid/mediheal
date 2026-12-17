<?php
/** Mengatur Midtrans ke mode Sandbox dengan teks Indonesia. Kunci yang sudah diisi tidak diubah. */
require __DIR__ . '/boot.php';
$s = array_filter( (array) get_option( 'woocommerce_midtrans_settings', array() ), fn( $v ) => '' !== $v ) + array( 'merchant_id' => '', 'client_key_v2_sandbox' => '', 'server_key_v2_sandbox' => '', 'client_key_v2_production' => '', 'server_key_v2_production' => '', 'select_midtrans_environment' => 'sandbox', 'enable_3d_secure' => 'yes' );
$s['enabled'] = 'yes';
$s['title'] = 'Pembayaran online';
$s['description'] = 'QRIS, transfer bank, e-wallet, atau kartu. Cara bayar dipilih di langkah berikutnya, diproses oleh Midtrans.';
$s['sub_payment_method_image_file_names_str'] = 'qris.png,gopay.png,bca_va.png,credit_card.png';
update_option( 'woocommerce_midtrans_settings', $s );
update_option( 'woocommerce_gateway_order', array( 'mh_demo' => 0, 'midtrans' => 1, 'cod' => 2 ) + array_map( fn( $n ) => (int) $n + 3, (array) get_option( 'woocommerce_gateway_order', array() ) ) );
echo 'Mode: ', $s['select_midtrans_environment'], '; kunci: ', mh_midtrans_ready() ? 'lengkap' : 'belum diisi', '; demo lokal: ', mh_demo_payment_allowed() ? 'aktif' : 'mati', "\n";
