<?php
/**
 * Mengubah toko contoh ke Rupiah dan bahasa Indonesia. Jalankan setelah language-id.php.
 * Aman diulang: hanya mengganti teks yang masih sama dengan data contoh, dan harga hanya diubah saat mata uang masih USD.
 */
require __DIR__ . '/boot.php';
$tr = require __DIR__ . '/translations-id.php';

/* ---------- Berkas bahasa theme dan plugin ---------- */
require_once ABSPATH . WPINC . '/pomo/mo.php';
$mo = new MO();
$mo->set_header( 'Language', 'id_ID' );
$mo->set_header( 'Plural-Forms', 'nplurals=2; plural=n > 1;' );
foreach ( $tr as $en => $id ) {
	// Teks dengan _n(): terjemahannya ditulis sebagai array( satu, banyak ). Label jumlah di daftar pesanan admin juga jamak.
	$plural = is_array( $id ) || str_contains( $en, 'class="count"' ) ? array( 'plural' => $en ) : array();
	$mo->add_entry( new Translation_Entry( $plural + array( 'singular' => $en, 'translations' => is_array( $id ) ? $id : ( $plural ? array( $id, $id ) : array( $id ) ) ) ) );
}
$dir = WP_PLUGIN_DIR . '/mediheal-core/languages';
wp_mkdir_p( $dir );
echo $mo->export_to_file( "$dir/mediheal-id_ID.mo" ) ? count( $tr ) . " teks diterjemahkan\n" : "Berkas bahasa GAGAL ditulis\n";

/* ---------- Pengaturan toko ---------- */
$usd = 'USD' === get_option( 'woocommerce_currency' );
foreach ( array(
	'woocommerce_currency' => 'IDR', 'woocommerce_currency_pos' => 'left', 'woocommerce_price_thousand_sep' => '.', 'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_num_decimals' => '0',
	'woocommerce_default_country' => 'ID:JK', 'woocommerce_store_city' => 'Jakarta', 'woocommerce_allowed_countries' => 'specific', 'woocommerce_specific_allowed_countries' => array( 'ID' ), 'woocommerce_ship_to_countries' => '',
	'blogdescription' => 'Apotek online tepercaya', 'date_format' => 'j F Y', 'time_format' => 'H.i', 'start_of_week' => 1,
) as $k => $v ) { update_option( $k, $v ); }

/* ---------- Produk: nama lama, nama baru, harga jual, hemat, isi, deskripsi ---------- */
$products = array(
	'MH-101' => array( 'Hydrating Aloe Cleanse Body Wash 500 ml', 'Aloe Cleanse Sabun Mandi Cair 500 ml', 55000, 0, '1 botol', 'Sabun mandi harian yang lembut dengan aloe vera dan teh hijau. pH seimbang untuk kulit sensitif.' ),
	'MH-102' => array( 'Glytrim Blood Sugar Support Capsules', 'Glytrim Kapsul Suplemen Gula Darah', 165000, 0, '120 kapsul', 'Kapsul kayu manis dan kromium, pendamping pola makan seimbang.' ),
	'MH-103' => array( 'Calcium D-Glucarate 500 mg Veg Capsules', 'Calcium D-Glucarate Kapsul Nabati 500 mg', 145000, 0, '90 kapsul', 'Kapsul kalsium D-glukarat nabati untuk konsumsi harian.' ),
	'MH-104' => array( 'GlucoLeader Digital Glucose Meter', 'GlucoLeader Alat Cek Gula Darah Digital', 285000, 0, '1 unit', 'Alat ukur ringkas dengan layar terang yang mudah dibaca dan hasil yang cepat.' ),
	'MH-105' => array( 'Babynest Soft Talc Free Powder 400 g', 'Babynest Bedak Bayi Tanpa Talc 400 g', 38000, 0, '1 botol', 'Bedak lembut tanpa talc yang menjaga kulit bayi tetap kering dan nyaman.' ),
	'MH-106' => array( 'Black Castor Oil Strengthening Treatment', 'Black Castor Oil Perawatan Penguat Rambut', 95000, 0, '355 ml', 'Minyak jarak pekat yang menutrisi kulit kepala dan membantu mengurangi rambut patah.' ),
	'MH-107' => array( 'Quantra Hyaluronic Acid Capsules', 'Quantra Kapsul Hyaluronic Acid', 189000, 0, '30 kapsul', 'Kapsul asam hialuronat harian untuk kelembapan kulit dan kenyamanan sendi.' ),
	'MH-108' => array( 'Collagen Type 1 Marine Peptides 300 g', 'Collagen Type 1 Peptida Laut 300 g', 235000, 0, '300 g', 'Kolagen laut terhidrolisis yang mudah larut di minuman panas maupun dingin.' ),
	'MH-201' => array( 'SuperYou® Daily Mood Bottle tablets 500 mg', 'SuperYou® Daily Mood Tablet 500 mg', 99000, 0, '60 tablet', 'Tablet ashwagandha dan vitamin B12 untuk energi sehari-hari.' ),
	'MH-202' => array( 'Auréa Vitamin E Shea Body Lotion 250 ml', 'Auréa Losion Tubuh Vitamin E & Shea 250 ml', 89000, 30000, '1 botol', 'Losion ringan dengan vitamin E dan shea butter yang cepat meresap.' ),
	'MH-203' => array( 'Advanced Fertility Support Supplement', 'Nuva Advanced Fertility Suplemen Kesuburan', 135000, 0, '60 kapsul', 'Folat, CoQ10, dan zinc untuk Anda yang merencanakan kehamilan.' ),
	'MH-204' => array( 'Prenatal & Nursing Complete Lactation Support', 'Suplemen Lengkap Ibu Hamil & Menyusui', 149000, 40000, '78 kapsul', 'Suplemen menyusui dengan fenugreek dan vitamin untuk ibu.' ),
	'MH-301' => array( 'Decafé Renewal Caffeine Body Cream 100 ml', 'Decafé Renewal Krim Tubuh Kafein 100 ml', 115000, 25000, '1 tube', 'Krim pengencang dengan kafein dan niacinamide untuk wajah dan tubuh.' ),
	'MH-302' => array( 'CeraLux Moisturizing Cream 177 ml', 'CeraLux Krim Pelembap 177 ml', 138000, 0, '1 tube', 'Krim kaya dengan tiga ceramide esensial untuk kulit kering.' ),
	'MH-303' => array( 'Omega-3 Fish Oil 1000 mg', 'Omega-3 Minyak Ikan 1000 mg', 129000, 0, '90 softgel', 'Softgel minyak ikan murni untuk jantung, otak, dan sendi.' ),
	'MH-304' => array( 'Innsol Aqua Sun Cream SPF 50+ 50 ml', 'Innsol Aqua Tabir Surya SPF 50+ 50 ml', 119000, 0, '1 tube', 'Tabir surya harian yang ringan dengan SPF 50+ tanpa bekas putih.' ),
	'MH-305' => array( 'Alatra Allergy Relief Cetirizine Syrup 60 ml', 'Alatra Sirup Alergi Cetirizine 60 ml', 48000, 12000, '1 botol', 'Sirup cetirizine untuk gejala alergi. Tanyakan dosis yang tepat kepada apoteker.' ),
	'MH-306' => array( 'Emoral Oral Rehydration Solution 500 ml', 'Emoral Larutan Rehidrasi Oral 500 ml', 25000, 0, '1 botol', 'Larutan elektrolit siap minum untuk menggantikan cairan tubuh yang hilang.' ),
	'MH-307' => array( 'Curalet Loratadine Allergy Relief tablets 10 mg', 'Curalet Loratadine Tablet Alergi 10 mg', 165000, 35000, '365 tablet', 'Pereda alergi 24 jam yang tidak menyebabkan kantuk. Baca label sebelum digunakan.' ),
	'MH-308' => array( 'Fertility Supplement Bottle tablets 300 mg', 'Nuva Suplemen Kesuburan Tablet 300 mg', 89000, 0, '60 tablet', 'Tablet folat dan zinc dosis ringan untuk konsumsi harian.' ),
);
$names = array(); $n = 0;
foreach ( $products as $sku => $p ) {
	[ $old, $name, $price, $save, $pack, $desc ] = $p;
	$names[ $old ] = $name;
	$o = wc_get_product( wc_get_product_id_by_sku( $sku ) );
	if ( ! $o ) { continue; }
	if ( $o->get_name() === $old ) {
		$o->set_name( $name ); $o->set_short_description( $desc ); $o->update_meta_data( '_mh_pack', $pack );
		$o->set_description( $desc . ' Simpan di tempat sejuk dan kering, jauhkan dari jangkauan anak-anak.' );
		$n++;
	}
	if ( $usd ) { $o->set_regular_price( $price + $save ); $o->set_sale_price( $save ? $price : '' ); }
	$o->save();
}
echo "$n produk diterjemahkan", $usd ? ', harga diubah ke Rupiah' : '', "\n";

/* ---------- Kategori, halaman, menu, teks alternatif gambar ---------- */
$swap = $names + array(
	'Personal Care' => 'Perawatan Tubuh', 'Diabetic Care' => 'Perawatan Diabetes', 'Supplement' => 'Suplemen', 'Devices' => 'Alat Kesehatan', 'Baby Care' => 'Perawatan Bayi', 'Hair Care' => 'Perawatan Rambut',
	'Home' => 'Beranda', 'Upload your prescription' => 'Unggah resep Anda', 'Checkout' => 'Checkout', 'Upload prescription' => 'Unggah resep', 'All products' => 'Semua produk', 'Uncategorized' => 'Tanpa kategori',
	'Refund and Returns Policy' => 'Kebijakan Pengembalian Dana dan Barang', 'Privacy Policy' => 'Kebijakan Privasi',
	'Customer' => 'Pelanggan', 'Quantra hyaluronic acid' => 'Quantra hyaluronic acid', 'Smiling pharmacist holding a medicine bottle' => 'Apoteker tersenyum memegang botol obat', 'Pharmacist helping a customer' => 'Apoteker melayani pelanggan',
	'Pregnant woman holding a small heart' => 'Ibu hamil memegang hati kecil', 'Man holding his head in pain' => 'Pria memegang kepala karena sakit',
	/* Isi homepage */
	'Quantra nutrition acid' => "Quantra asam hialuronat", 'Todays best deals' => 'Promo terbaik hari ini', 'View all' => 'Lihat semua',
	"Maternal wellness\n& care" => "Perawatan ibu\n& kehamilan", "Migraine & head\npain relief" => "Pereda migrain\n& sakit kepala", 'Verified Purchase' => 'Pembelian Terverifikasi', '4.8' => '4,8', '4.9/5' => '4,9/5',
	'Highly Recommend!' => 'Sangat Direkomendasikan!', 'The consultation was seamless and the support team was super helpful. My prescription was approved.' => 'Konsultasinya lancar dan timnya sangat membantu. Resep saya langsung disetujui.', 'Neha P.' => 'Nisa P.',
	'Fantastic Experience!' => 'Pengalaman Luar Biasa!', 'Fast delivery and top-quality product. The packaging was neat, and the results exceeded my expectations.' => 'Pengiriman cepat dan produknya berkualitas. Kemasannya rapi dan hasilnya melebihi harapan saya.', 'Rahul D.' => 'Rahmat D.',
	'So easy to reorder' => 'Pesan ulang jadi mudah', 'I uploaded my prescription in the morning and my medicine was at the door the next day.' => 'Saya mengunggah resep pagi hari, dan besoknya obat sudah sampai di rumah.',
) + $tr;
foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) { if ( isset( $swap[ $t->name ] ) ) { wp_update_term( $t->term_id, 'product_cat', array( 'name' => $swap[ $t->name ], 'slug' => $t->slug ) ); } }
foreach ( get_posts( array( 'post_type' => array( 'page', 'nav_menu_item', 'attachment' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
	$k = html_entity_decode( $p->post_title );
	if ( isset( $swap[ $k ] ) && $swap[ $k ] !== $k ) { wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_title' => $swap[ $k ], 'post_name' => $p->post_name ) ) ); }
	$alt = get_post_meta( $p->ID, '_wp_attachment_image_alt', true );
	if ( isset( $swap[ $alt ] ) ) { update_post_meta( $p->ID, '_wp_attachment_image_alt', wp_slash( $swap[ $alt ] ) ); }
}

/* ---------- Ongkir dan COD ---------- */
$ship = array( 'flat_rate' => array( 'title' => array( 'Standard delivery', 'Pengiriman standar' ), 'cost' => array( '3', '15000' ) ), 'free_shipping' => array( 'title' => array( 'Free delivery', 'Gratis ongkir' ), 'min_amount' => array( '50', '300000' ) ) );
foreach ( ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods() as $m ) {
	$key = "woocommerce_{$m->id}_{$m->instance_id}_settings"; $s = (array) get_option( $key, array() );
	foreach ( $ship[ $m->id ] ?? array() as $f => $v ) { if ( ( $s[ $f ] ?? '' ) === $v[0] ) { $s[ $f ] = $v[1]; } }
	update_option( $key, $s );
}
$cod = (array) get_option( 'woocommerce_cod_settings', array() );
foreach ( array( 'title' => array( 'Cash on delivery', 'Bayar di tempat (COD)' ), 'description' => array( 'Pay the courier when your order arrives.', 'Bayar ke kurir saat pesanan tiba.' ), 'instructions' => array( 'Pay the courier when your order arrives.', 'Bayar ke kurir saat pesanan tiba.' ) ) as $f => $v ) { if ( ( $cod[ $f ] ?? '' ) === $v[0] ) { $cod[ $f ] = $v[1]; } }
update_option( 'woocommerce_cod_settings', $cod );

/* Teks privasi disimpan WooCommerce di database saat pemasangan, jadi tidak ikut berubah bersama bahasa. */
foreach ( array(
	"woocommerce_checkout_privacy_policy_text" => "Data pribadi Anda digunakan untuk memproses pesanan, mendukung pengalaman Anda di situs ini, dan keperluan lain yang dijelaskan dalam [privacy_policy] kami.",
	"woocommerce_registration_privacy_policy_text" => "Data pribadi Anda digunakan untuk mendukung pengalaman Anda di situs ini, mengelola akses ke akun Anda, dan keperluan lain yang dijelaskan dalam [privacy_policy] kami.",
) as $k => $v ) { if ( 0 === strpos( (string) get_option( $k ), "Your personal data" ) ) { update_option( $k, $v ); } }

/* ---------- Homepage Elementor ---------- */
$doc = \Elementor\Plugin::$instance->documents->get( (int) get_option( 'page_on_front' ), false );
$data = $doc->get_elements_data();
$fix = function ( $v, $k = '' ) use ( &$fix, $swap ) {
	if ( is_array( $v ) ) { foreach ( $v as $i => $x ) { $v[ $i ] = $fix( $x, $i ); } return $v; }
	return is_string( $v ) && isset( $swap[ $v ] ) && ! in_array( $k, array( '_id', 'id', 'url', 'layout', 'source_type' ), true ) ? $swap[ $v ] : $v;
};
$data = $fix( $data );
// Teks hero yang tadinya memakai nilai bawaan ditulis tetap, supaya tidak ikut berubah kalau bahasa situs diganti.
$hero = array( 'title' => "Your Trusted\nOnline Pharmacy\nfor Every Need", 'text' => 'Order medicines, consult doctors online, and get doorstep delivery within 24 hours.', 'btn1' => 'Shop Now', 'btn2' => 'Explore More', 'watermark' => 'PHARMACY', 'rating' => '4.9/5', 'rating_text' => 'Rated by 2,400+ families', 'card_title' => 'Quantra nutrition acid' );
$dflt = array( 'mh-hero' => $hero, 'mh-categories' => array( 'title' => 'Shop by Category', 'link_text' => 'View Category' ), 'mh-testimonials' => array( 'title' => 'What our Customers say', 'link_text' => 'Next' ) );
foreach ( $data as &$c ) { foreach ( $c['elements'] as &$e ) { foreach ( $dflt[ $e['widgetType'] ?? '' ] ?? array() as $k => $v ) { $e['settings'] += array( $k => $swap[ $v ] ); } } unset( $e ); }
unset( $c );
echo 'Homepage: ', $doc->save( array( 'elements' => $data ) ) ? "tersimpan\n" : "GAGAL\n";

\Elementor\Plugin::$instance->files_manager->clear_cache();
WC_Cache_Helper::get_transient_version( 'shipping', true );
wc_delete_product_transients();
flush_rewrite_rules();
echo 'Contoh harga: ', html_entity_decode( wp_strip_all_tags( wc_price( 1250000 ) ) ), "\n";
