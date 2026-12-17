<?php /** Menampilkan teks di theme dan plugin yang belum ada di translations-id.php. */
$t = require __DIR__ . '/translations-id.php'; $n = 0;
foreach ( array( 'plugins/mediheal-core', 'themes/mediheal' ) as $d ) { foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . "/../site/wp-content/$d" ) ) as $f ) { if ( 'php' !== $f->getExtension() ) { continue; }
	preg_match_all( '/\b(?:__|_e|esc_(?:html|attr)_[_e]|esc_(?:html|attr)__)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")\s*,/', file_get_contents( $f ), $m );
	foreach ( $m[1] as $s ) { $n++; $s = eval( "return $s;" ); if ( ! isset( $t[ $s ] ) ) { echo basename( $f ), ": $s\n"; } } } }
echo "$n teks diperiksa\n";
