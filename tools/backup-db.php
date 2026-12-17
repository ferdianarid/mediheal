<?php
/** Mencadangkan database toko ke .local/backup. */
preg_match_all( "/define\( '(DB_\w+)', '(.*?)' \)/", file_get_contents( __DIR__ . '/../site/wp-config.php' ), $m );
$c = array_combine( $m[1], $m[2] );
[ $h, $p ] = explode( ':', $c['DB_HOST'] );
$out = realpath( __DIR__ . '/../.local/backup' ) . '/mediheal-' . date( 'Ymd-His' ) . '.sql';
putenv( 'MYSQL_PWD=' . $c['DB_PASSWORD'] );
passthru( "C:\\xampp\\mysql\\bin\\mysqldump.exe --no-defaults -h $h -P $p -u {$c['DB_USER']} --single-transaction --default-character-set=utf8mb4 --result-file=\"$out\" {$c['DB_NAME']}", $r );
echo $r ? "GAGAL\n" : "$out " . filesize( $out ) . " byte\n";
exit( $r );
