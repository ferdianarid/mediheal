<?php
/** Menghapus data contoh (produk MH-*, gambar contoh, homepage) supaya seed.php bisa mengisi ulang. Jangan dijalankan setelah isi asli dibuat. */
require __DIR__ . '/boot.php';
if ( ! in_array( '--yes', $argv, true ) ) { exit( "Menghapus SEMUA data contoh. Tambahkan --yes untuk lanjut.\n" ); }
foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_mh_seed', 'numberposts' => -1, 'fields' => 'ids' ) ) as $i ) { wp_delete_attachment( $i, true ); }
foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $i ) { if ( 0 === strpos( (string) get_post_meta( $i, '_sku', true ), 'MH-' ) ) { wp_delete_post( $i, true ); } }
if ( $p = get_page_by_path( 'home' ) ) { wp_delete_post( $p->ID, true ); }
