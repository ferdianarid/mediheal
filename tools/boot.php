<?php
// Memuat WordPress untuk skrip CLI, sebagai admin.
$_SERVER['HTTP_HOST'] = 'localhost:8090';
$_SERVER += ['SERVER_NAME' => 'localhost', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'REMOTE_ADDR' => '127.0.0.1'];
$_SERVER['SERVER_PORT'] = '8090';
define('WP_ADMIN', true);
require dirname(__DIR__) . '/site/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user(1);
