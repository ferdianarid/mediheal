<?php require __DIR__ . '/boot.php';
// Kuki admin sementara (1 jam) untuk uji halaman Chat di tools/assets/chat-uji.mjs. Hapus tokennya: tools/php.sh tools/admin-kuki.php hapus
$m = WP_Session_Tokens::get_instance( 1 );
if ( 'hapus' === ( $argv[1] ?? '' ) ) { $k = json_decode( file_get_contents( 'D:/pharamacy/.local/uji-admin.json' ), true ); $m->destroy( $k['tok'] ); unlink( 'D:/pharamacy/.local/uji-admin.json' ); echo "token admin uji dihapus\n"; exit; }
$exp = time() + 3600; $tok = $m->create( $exp );
file_put_contents( 'D:/pharamacy/.local/uji-admin.json', wp_json_encode( array( 'tok' => $tok, 'c' => array(
	array( 'name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie( 1, $exp, 'auth', $tok ), 'path' => '/wp-admin' ),
	array( 'name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie( 1, $exp, 'logged_in', $tok ), 'path' => '/' ),
) ) ) );
echo "kuki admin uji dibuat\n";
