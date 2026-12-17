<?php
/**
 * Mengisi data contoh: gambar, kategori, produk, halaman, pengaturan toko, dan homepage Elementor.
 * Aman dijalankan ulang. Homepage yang sudah ada tidak ditimpa kecuali dengan --reset-home.
 */
require __DIR__ . '/boot.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$reset = in_array( '--reset-home', $argv, true );

if ( ! function_exists( 'mh_query_products' ) ) { exit( "Jalankan tools/setup.php dulu.\n" ); }

/* ---------- Gambar ---------- */
function mh_seed_image( $file, $title ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_mh_seed', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $found ) { return $found[0]; }
	$src = __DIR__ . "/assets/final/$file.webp";
	$up  = wp_upload_bits( "mediheal-$file.webp", null, file_get_contents( $src ) );
	if ( $up['error'] ) { exit( $up['error'] . "\n" ); }
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $title, 'post_status' => 'inherit' ), $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_mh_seed', $file );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}
function mh_media( $file, $title ) {
	$id = mh_seed_image( $file, $title );
	return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ), 'source' => 'library' );
}

/* ---------- Kategori ---------- */
$cats = array(
	'personal-care' => array( 'Personal Care', 'cat-personal' ), 'diabetic-care' => array( 'Diabetic Care', 'cat-diabetic' ), 'supplement' => array( 'Supplement', 'cat-supplement' ),
	'devices' => array( 'Devices', 'cat-devices' ), 'baby-care' => array( 'Baby Care', 'cat-baby' ), 'hair-care' => array( 'Hair Care', 'cat-hair' ),
);
$cid = array(); $n = 0;
foreach ( $cats as $slug => $c ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	$cid[ $slug ] = $t ? $t->term_id : wp_insert_term( $c[0], 'product_cat', array( 'slug' => $slug ) )['term_id'];
	update_term_meta( $cid[ $slug ], 'thumbnail_id', mh_seed_image( $c[1], $c[0] ) );
	update_term_meta( $cid[ $slug ], 'order', $n++ );
}

/* ---------- Produk: sku, nama, harga jual, hemat, isi, kategori, gambar, deskripsi, unggulan ---------- */
$products = array(
	// Dibuat dari yang paling lama ke paling baru supaya urutan "Recent products" sesuai desain.
	array( 'MH-101', 'Hydrating Aloe Cleanse Body Wash 500 ml', 9, 0, '1 bottle', 'personal-care', 'cat-personal', 'A gentle daily wash with aloe and green tea. pH balanced for sensitive skin.', 0 ),
	array( 'MH-102', 'Glytrim Blood Sugar Support Capsules', 21, 0, '120 capsules', 'diabetic-care', 'cat-diabetic', 'Cinnamon and chromium capsules that support normal blood sugar as part of a balanced diet.', 0 ),
	array( 'MH-103', 'Calcium D-Glucarate 500 mg Veg Capsules', 18, 0, '90 capsules', 'supplement', 'cat-supplement', 'Plant-based calcium D-glucarate capsules for everyday wellness.', 0 ),
	array( 'MH-104', 'GlucoLeader Digital Glucose Meter', 34, 0, '1 piece', 'devices', 'cat-devices', 'A compact meter with a bright, easy-to-read display and fast results.', 0 ),
	array( 'MH-105', 'Babynest Soft Talc Free Powder 400 g', 8, 0, '1 bottle', 'baby-care', 'cat-baby', 'A soft, talc free powder that keeps delicate skin dry and comfortable.', 0 ),
	array( 'MH-106', 'Black Castor Oil Strengthening Treatment', 15, 0, '355 ml', 'hair-care', 'cat-hair', 'Rich castor oil that nourishes the scalp and helps reduce breakage.', 0 ),
	array( 'MH-107', 'Quantra Hyaluronic Acid Capsules', 24, 0, '30 capsules', 'supplement', 'p-hyaluronic', 'Daily hyaluronic acid capsules for skin hydration and joint comfort.', 0 ),
	array( 'MH-108', 'Collagen Type 1 Marine Peptides 300 g', 29, 0, '300 g', 'supplement', 'p-collagen', 'Hydrolysed marine collagen that mixes easily into hot or cold drinks.', 0 ),
	array( 'MH-204', 'Prenatal & Nursing Complete Lactation Support', 17, 5, '1 piece', 'baby-care', 'p-lactation', 'A nursing supplement with fenugreek and vitamins for mothers.', 1 ),
	array( 'MH-203', 'Advanced Fertility Support Supplement', 16, 0, '1 piece', 'supplement', 'p-fertility', 'Folate, CoQ10 and zinc for people planning a pregnancy.', 1 ),
	array( 'MH-202', 'Auréa Vitamin E Shea Body Lotion 250 ml', 15, 5, '1 piece', 'personal-care', 'p-lotion', 'A light lotion with vitamin E and shea butter that absorbs quickly.', 1 ),
	array( 'MH-201', 'SuperYou® Daily Mood Bottle tablets 500 mg', 13, 0, '25 pieces', 'supplement', 'p-super', 'Ashwagandha and vitamin B12 tablets for everyday energy.', 1 ),
	array( 'MH-308', 'Fertility Supplement Bottle tablets 300 mg', 12, 0, '25 pieces', 'supplement', 'p-fertility', 'A lower-strength folate and zinc tablet for daily use.', 0 ),
	array( 'MH-307', 'Curalet Loratadine Allergy Relief tablets 10 mg', 13, 5, '25 pieces', 'supplement', 'p-allergy', 'Non-drowsy allergy relief that lasts for 24 hours. Read the label before use.', 0 ),
	array( 'MH-306', 'Emoral Oral Rehydration Solution 500 ml', 11, 0, '25 pieces', 'supplement', 'p-saline', 'A ready-to-drink electrolyte solution that replaces lost fluids.', 0 ),
	array( 'MH-305', 'Alatra Allergy Relief Cetirizine Syrup 60 ml', 34, 5, '25 pieces', 'baby-care', 'p-syrup', 'A cetirizine syrup for allergy symptoms. Ask a pharmacist about the right dose.', 0 ),
	array( 'MH-304', 'Innsol Aqua Sun Cream SPF 50+ 50 ml', 16, 0, '25 pieces', 'personal-care', 'p-sun', 'A light daily sunscreen with SPF 50+ and no white cast.', 0 ),
	array( 'MH-303', 'Omega-3 Fish Oil 1000 mg', 17, 0, '25 pieces', 'supplement', 'p-omega', 'Purified fish oil softgels for heart, brain and joint health.', 0 ),
	array( 'MH-302', 'CeraLux Moisturizing Cream 177 ml', 15, 0, '25 pieces', 'personal-care', 'p-moist', 'A rich cream with three essential ceramides for dry skin.', 0 ),
	array( 'MH-301', 'Decafé Renewal Caffeine Body Cream 100 ml', 14, 5, '25 pieces', 'personal-care', 'p-sunscreen', 'A firming cream with caffeine and niacinamide for face and body.', 0 ),
);
$pid = array(); $t0 = time() - 40 * DAY_IN_SECONDS;
foreach ( $products as $i => $p ) {
	[ $sku, $name, $price, $save, $pack, $cat, $img, $desc, $feat ] = $p;
	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) {
		$o = new WC_Product_Simple();
		$o->set_sku( $sku ); $o->set_name( $name ); $o->set_status( 'publish' );
		$o->set_regular_price( $price + $save ); if ( $save ) { $o->set_sale_price( $price ); }
		$o->set_short_description( $desc ); $o->set_description( $desc . ' Store in a cool, dry place and keep out of reach of children.' );
		$o->set_category_ids( array( $cid[ $cat ] ) ); $o->set_image_id( mh_seed_image( $img, $name ) );
		$o->set_manage_stock( true ); $o->set_stock_quantity( 50 ); $o->set_featured( (bool) $feat );
		$o->set_date_created( $t0 + $i * DAY_IN_SECONDS ); $o->update_meta_data( '_mh_pack', $pack );
		$id = $o->save();
	}
	$pid[ $sku ] = $id;
}

/* ---------- Halaman ---------- */
WC_Install::create_pages();
function mh_seed_page( $slug, $title, $content ) {
	$p = get_page_by_path( $slug );
	return $p ? $p->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content ) );
}
// Keranjang dan checkout klasik: didukung hampir semua plugin pembayaran dan kurir.
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $k => $sc ) {
	$id = wc_get_page_id( $k );
	if ( $id > 0 && false === strpos( get_post_field( 'post_content', $id ), $sc ) ) { wp_update_post( array( 'ID' => $id, 'post_content' => "<!-- wp:shortcode -->$sc<!-- /wp:shortcode -->" ) ); }
}
$rx   = mh_seed_page( 'upload-prescription', 'Upload your prescription', '[mh_prescription_form]' );
$wish = mh_seed_page( 'wishlist', 'Wishlist', '[mh_wishlist]' );
foreach ( array( 'sample-page' ) as $s ) { if ( $p = get_page_by_path( $s ) ) { wp_trash_post( $p->ID ); } }

/* ---------- Menu footer ---------- */
$shop = wc_get_page_permalink( 'shop' );
$menus = array(
	'footer_shop' => array( 'Footer Shop', array_merge( array( array( 'All products', $shop ) ), array_map( fn( $s, $c ) => array( $c[0], get_term_link( $cid[ $s ], 'product_cat' ) ), array_keys( $cats ), $cats ) ) ),
	'footer_help' => array( 'Footer Help', array( array( 'Upload prescription', get_permalink( $rx ) ), array( 'My account', wc_get_page_permalink( 'myaccount' ) ), array( 'Wishlist', get_permalink( $wish ) ), array( 'Cart', wc_get_cart_url() ) ) ),
);
$loc = get_theme_mod( 'nav_menu_locations', array() );
foreach ( $menus as $l => $m ) {
	if ( ! wp_get_nav_menu_object( $m[0] ) ) {
		$mid = wp_create_nav_menu( $m[0] );
		foreach ( $m[1] as $it ) { wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish' ) ); }
		$loc[ $l ] = $mid;
	}
}
set_theme_mod( 'nav_menu_locations', $loc );

/* ---------- Ongkir dan pembayaran uji ---------- */
$zone = new WC_Shipping_Zone( 0 );
if ( ! $zone->get_shipping_methods() ) {
	$i = $zone->add_shipping_method( 'flat_rate' );
	update_option( "woocommerce_flat_rate_{$i}_settings", array( 'title' => 'Standard delivery', 'tax_status' => 'none', 'cost' => '3' ) );
	$i = $zone->add_shipping_method( 'free_shipping' );
	update_option( "woocommerce_free_shipping_{$i}_settings", array( 'title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '50' ) );
}
update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => 'Cash on delivery', 'description' => 'Pay the courier when your order arrives.', 'instructions' => 'Pay the courier when your order arrives.' ) + (array) get_option( 'woocommerce_cod_settings', array() ) );

/* ---------- Warna dan font global Elementor ---------- */
$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
if ( ! $kit->get_id() ) {
	$kid = \Elementor\Plugin::$instance->kits_manager->create_default();
	update_option( 'elementor_active_kit', $kid );
	$kit = \Elementor\Plugin::$instance->documents->get( $kid );
}
$ks = (array) $kit->get_meta( '_elementor_page_settings' );
$ks['system_colors'] = array(
	array( '_id' => 'primary', 'title' => 'Primary', 'color' => '#006953' ), array( '_id' => 'secondary', 'title' => 'Secondary', 'color' => '#14180C' ),
	array( '_id' => 'text', 'title' => 'Text', 'color' => '#3C423A' ), array( '_id' => 'accent', 'title' => 'Accent', 'color' => '#E4FF3D' ),
);
$ks['system_typography'] = array_map( fn( $i, $w ) => array( '_id' => $i, 'title' => ucfirst( $i ), 'typography_typography' => 'custom', 'typography_font_family' => 'Inter', 'typography_font_weight' => $w ), array( 'primary', 'secondary', 'text', 'accent' ), array( '600', '500', '400', '600' ) );
$ks['container_width'] = array( 'unit' => 'px', 'size' => 1344 );
$kit->update_meta( '_elementor_page_settings', $ks );

/* ---------- Homepage Elementor ---------- */
$home = get_page_by_path( 'home' );
$new  = ! $home;
$hid  = $home ? $home->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'home', 'post_title' => 'Home' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $hid );
if ( $new || $reset ) {
	$url  = fn( $u ) => array( 'url' => $u, 'is_external' => '', 'nofollow' => '' );
	$uid  = fn() => substr( md5( wp_rand() . microtime() ), 0, 7 );
	$row  = fn( $type, $settings ) => array(
		'id' => $uid(), 'elType' => 'container', 'isInner' => false,
		'settings' => array( 'content_width' => 'full', 'flex_gap' => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ), 'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ) ),
		'elements' => array( array( 'id' => $uid(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => array() ) ),
	);
	$av = array( mh_media( 'av1', 'Customer' ), mh_media( 'av2', 'Customer' ), mh_media( 'av3', 'Customer' ) );
	$rev = fn( $a ) => array( '_id' => $uid(), 'badge' => 'Verified Purchase', 'score' => '4.8', 'count' => '4506', 'source' => 'Trustpilot' ) + $a;
	$data = array(
		$row( 'mh-hero', array(
			'btn1_link' => $url( $shop ), 'btn2_link' => $url( '#categories' ), 'image' => mh_media( 'doctor', 'Smiling pharmacist holding a medicine bottle' ),
			'avatars' => array_map( fn( $a ) => array( 'id' => $a['id'], 'url' => $a['url'] ), $av ),
			'card_image' => mh_media( 'p-hyaluronic', 'Quantra hyaluronic acid' ), 'card_link' => $url( get_permalink( $pid['MH-107'] ) ),
		) ),
		$row( 'mh-categories', array( '_element_id' => 'categories', 'link' => $url( $shop ), 'cats' => array_keys( $cats ) ) ),
		$row( 'mh-products', array( 'title' => 'Todays best deals', 'link_text' => 'View all', 'link' => $url( $shop ), 'source' => 'featured', 'limit' => 4 ) ),
		$row( 'mh-promos', array( 'items' => array(
			array( '_id' => $uid(), 'title' => "Maternal wellness\n& care", 'button' => 'Shop Now', 'link' => $url( get_term_link( $cid['baby-care'], 'product_cat' ) ), 'value' => '15%', 'label' => 'Cashback', 'image' => mh_media( 'maternal', 'Pregnant woman holding a small heart' ) ),
			array( '_id' => $uid(), 'title' => "Migraine & head\npain relief", 'button' => 'Shop Now', 'link' => $url( get_term_link( $cid['supplement'], 'product_cat' ) ), 'value' => '20%', 'label' => 'Cashback', 'image' => mh_media( 'migraine', 'Man holding his head in pain' ) ),
		) ) ),
		$row( 'mh-products', array( 'title' => 'Recent products', 'link_text' => 'View all products', 'link' => $url( $shop ), 'source' => 'recent', 'limit' => 8 ) ),
		$row( 'mh-testimonials', array( 'items' => array(
			$rev( array( 'layout' => 'wide', 'title' => 'Highly Recommend!', 'text' => 'The consultation was seamless and the support team was super helpful. My prescription was approved.', 'name' => 'Neha P.', 'image' => mh_media( 'p-collagen', 'Collagen Type 1' ), 'avatar' => $av[1] ) ),
			$rev( array( 'layout' => 'tall', 'title' => 'Fantastic Experience!', 'text' => 'Fast delivery and top-quality product. The packaging was neat, and the results exceeded my expectations.', 'name' => 'Rahul D.', 'image' => mh_media( 'pharmacist', 'Pharmacist helping a customer' ), 'avatar' => $av[0] ) ),
			$rev( array( 'layout' => 'wide', 'title' => 'So easy to reorder', 'text' => 'I uploaded my prescription in the morning and my medicine was at the door the next day.', 'name' => 'Arif H.', 'image' => mh_media( 'p-omega', 'Omega 3' ), 'avatar' => $av[2] ) ),
		) ) ),
	);
	update_post_meta( $hid, '_elementor_edit_mode', 'builder' );
	update_post_meta( $hid, '_elementor_template_type', 'wp-page' );
	$doc = \Elementor\Plugin::$instance->documents->get( $hid, false );
	$ok  = $doc->save( array( 'elements' => $data, 'settings' => array( 'hide_title' => 'yes' ) ) );
	echo 'Homepage Elementor: ', $ok ? "tersimpan\n" : "GAGAL\n";
}
\Elementor\Plugin::$instance->files_manager->clear_cache();
wc_delete_product_transients();
flush_rewrite_rules();
if ( ! file_exists( ABSPATH . '.htaccess' ) || false === strpos( file_get_contents( ABSPATH . '.htaccess' ), 'RewriteRule . /index.php' ) ) {
	file_put_contents( ABSPATH . '.htaccess', "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteBase /\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . /index.php [L]\n</IfModule>\n# END WordPress\n" );
}
echo count( $pid ), ' produk, ', count( $cid ), " kategori siap\n";
