<?php
/* Produk uji untuk prd2.mjs. Pakai: tools/php.sh tools/product-fixtures.php buat|hapus */
require __DIR__ . '/boot.php';
foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any', 'type' => array( 'simple', 'variable', 'grouped' ) ) ) as $p ) {
	if ( 0 === strpos( $p->get_slug(), 'uji-prd-' ) ) { foreach ( $p->get_children() as $c ) { if ( $p->is_type( 'variable' ) ) wc_get_product( $c )->delete( true ); } $p->delete( true ); echo 'hapus ', $p->get_slug(), "\n"; }
}
if ( 'buat' !== ( $argv[1] ?? '' ) ) { exit; }
$img = wc_get_product( 218 )->get_image_id();
$new = function ( $slug, $set, $cls = 'WC_Product_Simple' ) use ( $img ) { $p = new $cls(); $p->set_props( array( 'name' => "Uji $slug", 'slug' => "uji-prd-$slug", 'status' => 'publish', 'catalog_visibility' => 'hidden', 'image_id' => $img ) + $set ); $p->save(); echo 'buat ', $p->get_slug(), ' ', $p->get_id(), "\n"; return $p; };
$b = array( 'regular_price' => '20000', 'short_description' => 'Produk uji.' );
$new( 'tipis', $b + array( 'manage_stock' => true, 'stock_quantity' => 3 ) );
$new( 'habis', $b + array( 'manage_stock' => true, 'stock_quantity' => 0 ) );
$new( 'satu', $b + array( 'sold_individually' => true ) );
$a = new WC_Product_Attribute(); $a->set_name( 'Ukuran' ); $a->set_options( array( 'Kecil', 'Besar' ) ); $a->set_visible( true ); $a->set_variation( true );
$v = $new( 'variasi', array( 'short_description' => 'Produk uji.', 'attributes' => array( $a ) ), 'WC_Product_Variable' );
foreach ( array( 'Kecil' => 10000, 'Besar' => 15000 ) as $n => $h ) { $x = new WC_Product_Variation(); $x->set_parent_id( $v->get_id() ); $x->set_attributes( array( 'ukuran' => $n ) ); $x->set_regular_price( $h ); $x->save(); }
WC_Product_Variable::sync( $v->get_id() );
$new( 'grup', array( 'children' => array( 218, 209 ) ), 'WC_Product_Grouped' );
