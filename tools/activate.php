<?php
require __DIR__ . '/boot.php';
foreach (array_slice($argv, 1) as $pl) { $r = activate_plugin($pl); echo $pl, ': ', is_wp_error($r) ? $r->get_error_message() : 'aktif', "\n"; }
