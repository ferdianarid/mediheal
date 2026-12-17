<?php
/* Dijalankan sebelum WordPress, hanya di server tautan uji coba (port 8091).
   WordPress tetap mengira alamatnya localhost, jadi tidak ada alamat sementara yang tersimpan di database. */
( function () {
	$host = strtolower( $_SERVER['HTTP_HOST'] ?? '' );
	$file = strtolower( str_replace( '\\', '/', (string) realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) ) );
	$root = strtolower( str_replace( '\\', '/', (string) realpath( $_SERVER['DOCUMENT_ROOT'] ) ) );
	$open = array( '/index.php', '/wp-comments-post.php', '/wp-admin/admin-ajax.php', '/wp-admin/admin-post.php' );
	if ( ! preg_match( '/^[a-z0-9-]+\.trycloudflare\.com$/', $host ) || ! in_array( substr( $file, strlen( $root ) ), $open, true ) || isset( $_GET['author'] ) ) {
		http_response_code( 403 );
		exit( 'Halaman ini tidak dibuka di tautan uji coba.' );
	}
	$here = 'localhost:8090';
	$out  = array( 'http://' . $here => 'https://' . $host, 'http:\/\/' . $here => 'https:\/\/' . $host, 'http%3A%2F%2Flocalhost%3A8090' => 'https%3A%2F%2F' . $host, '//' . $here => '//' . $host );
	$in   = array( 'https://' . $host => 'http://' . $here, 'https%3A%2F%2F' . $host => 'http%3A%2F%2Flocalhost%3A8090' );
	$fix = function ( &$v ) use ( $in ) { $v = is_string( $v ) ? strtr( $v, $in ) : $v; };
	array_walk_recursive( $_GET, $fix );
	array_walk_recursive( $_POST, $fix );
	array_walk_recursive( $_REQUEST, $fix );
	foreach ( array( 'HTTP_REFERER', 'HTTP_ORIGIN', 'QUERY_STRING', 'REQUEST_URI' ) as $k ) {
		if ( isset( $_SERVER[ $k ] ) ) {
			$_SERVER[ $k ] = strtr( $_SERVER[ $k ], $in );
		}
	}
	$_SERVER['HTTP_HOST']   = $here;
	$_SERVER['SERVER_NAME'] = 'localhost';
	$_SERVER['SERVER_PORT'] = '8090';
	unset( $_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_X_FORWARDED_HOST'], $_SERVER['HTTP_CF_VISITOR'] );
	header_register_callback( function () use ( $out ) {
		foreach ( headers_list() as $h ) {
			if ( preg_match( '/^(Location|Link|Refresh|Access-Control-Allow-Origin):/i', $h ) ) {
				header( strtr( $h, $out ), 0 !== stripos( $h, 'Link:' ) );
			}
		}
	} );
	ob_start( fn( $b ) => strtr( $b, $out ) );
} )();

// Akun pengelola tidak bisa dipakai dari luar, termasuk lewat halaman Masuk pembeli.
$wp_filter['wp_authenticate_user'][1][] = array( 'accepted_args' => 1, 'function' => fn( $u ) => $u instanceof WP_User && user_can( $u, 'edit_posts' ) ? new WP_Error( 'mh_online', 'Akun ini tidak bisa dipakai di tautan uji coba.' ) : $u );
$wp_filter['determine_current_user'][99][] = array( 'accepted_args' => 1, 'function' => fn( $id ) => $id && user_can( $id, 'edit_posts' ) ? false : $id );
$wp_filter['allow_password_reset'][99][] = array( 'accepted_args' => 2, 'function' => fn( $ok, $id ) => user_can( $id, 'edit_posts' ) ? false : $ok );
$wp_filter['wp_is_application_passwords_available'][99][] = array( 'accepted_args' => 0, 'function' => fn() => false );
$wp_filter['rest_endpoints'][99][] = array( 'accepted_args' => 1, 'function' => fn( $e ) => array_filter( $e, fn( $k ) => 0 !== strpos( $k, '/wp/v2/users' ), ARRAY_FILTER_USE_KEY ) );

// Paling banyak 10 kali salah kata sandi per 15 menit dari satu alamat IP.
$wp_filter['wp_login_failed'][10][] = array( 'accepted_args' => 0, 'function' => function () {
	$k = 'mh_online_' . md5( $_SERVER['REMOTE_ADDR'] );
	set_transient( $k, 1 + (int) get_transient( $k ), 15 * MINUTE_IN_SECONDS );
} );
$wp_filter['wp_authenticate_user'][2][] = array( 'accepted_args' => 1, 'function' => fn( $u ) => (int) get_transient( 'mh_online_' . md5( $_SERVER['REMOTE_ADDR'] ) ) >= 10 ? new WP_Error( 'mh_online', 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.' ) : $u );
// Nama login pengelola tidak ikut di RSS.
$wp_filter['the_author'][99][] = array( 'accepted_args' => 0, 'function' => fn() => 'MediHeal' );
