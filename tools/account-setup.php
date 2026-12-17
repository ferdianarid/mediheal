<?php
/** Pesan wajib dengan akun. Pembeli memilih kata sandinya sendiri saat mendaftar, dan bisa masuk dari checkout. Aman diulang. */
require __DIR__ . '/boot.php';
foreach ( array( 'woocommerce_enable_guest_checkout' => 'no', 'woocommerce_registration_generate_password' => 'no', 'woocommerce_registration_generate_username' => 'yes', 'woocommerce_enable_myaccount_registration' => 'yes', 'woocommerce_enable_checkout_login_reminder' => 'yes', 'woocommerce_enable_signup_and_login_from_checkout' => 'yes' ) as $k => $v ) { update_option( $k, $v ); echo "$k = ", get_option( $k ), "\n"; }
