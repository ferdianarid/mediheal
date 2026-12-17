<?php
// Memasang WordPress + WooCommerce + Elementor untuk situs lokal ini. Aman dijalankan ulang.
$root = dirname(__DIR__);
$cfg  = "$root/site/wp-config.php";
$rand = fn($n) => substr(strtr(base64_encode(random_bytes($n * 2)), '+/=', 'xyz'), 0, $n);
if (!file_exists($cfg)) {
	$pass = $rand(24);
	$db = new mysqli('127.0.0.1', 'root', '', '', 3311);
	$db->query("CREATE DATABASE IF NOT EXISTS mediheal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
	foreach (['127.0.0.1', 'localhost'] as $h) {
		$db->query("CREATE OR REPLACE USER 'mediheal'@'$h' IDENTIFIED BY '$pass'");
		$db->query("GRANT ALL ON mediheal.* TO 'mediheal'@'$h'");
	}
	$salts = '';
	foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $k) $salts .= "define( '$k', '" . $rand(64) . "' );\n";
	file_put_contents($cfg, "<?php\ndefine( 'DB_NAME', 'mediheal' );\ndefine( 'DB_USER', 'mediheal' );\ndefine( 'DB_PASSWORD', '$pass' );\ndefine( 'DB_HOST', '127.0.0.1:3311' );\ndefine( 'DB_CHARSET', 'utf8mb4' );\ndefine( 'DB_COLLATE', '' );\n$salts\$table_prefix = 'mh_';\ndefine( 'WP_DEBUG', true );\ndefine( 'WP_DEBUG_LOG', 'D:/pharamacy/.local/logs/wp.log' );\ndefine( 'WP_DEBUG_DISPLAY', false );\ndefine( 'WP_ENVIRONMENT_TYPE', 'local' );\ndefine( 'WP_POST_REVISIONS', 10 );\nif ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\nrequire_once ABSPATH . 'wp-settings.php';\n");
}
$_SERVER += ['HTTP_HOST' => 'localhost:8090', 'SERVER_NAME' => 'localhost', 'SERVER_PORT' => '8090', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'SERVER_PROTOCOL' => 'HTTP/1.1'];
$_SERVER['HTTP_HOST'] = 'localhost:8090';
define('WP_INSTALLING', true);
require "$root/site/wp-load.php";
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) {
	$p = $rand(20);
	add_filter('wp_mail', fn($a) => ['to' => ''] + $a);
	wp_install('MediHeal', 'mediheal-admin', 'admin@example.test', false, '', $p);
	file_put_contents("$root/.local/admin-login.txt", "URL: http://localhost:8090/wp-admin\nUser: mediheal-admin\nPassword: $p\n");
}
update_option('siteurl', 'http://localhost:8090');
update_option('home', 'http://localhost:8090');
echo 'WP ', get_bloginfo('version'), " terpasang\n";
