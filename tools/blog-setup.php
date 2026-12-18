<?php
/**
 * Halaman Blog dan 3 artikel awal. Aman dijalankan ulang: artikel dicari dari slug-nya.
 * Jalankan node tools/assets/blog-covers.mjs dulu untuk gambar sampulnya.
 * tools/php.sh tools/blog-setup.php
 */
require __DIR__ . '/boot.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

wp_set_current_user( 1 );

// Halaman daftar blog.
$blog = get_page_by_path( 'blog' );
$blog = $blog ? $blog->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Blog', 'post_name' => 'blog' ) );
update_option( 'page_for_posts', $blog );
update_option( 'posts_per_page', 9 );

// Artikel bawaan WordPress tidak dipakai.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello && 'publish' === $hello->post_status ) {
	wp_trash_post( $hello->ID );
}

// Kategori.
$cats = array(
	'tips-obat'       => array( 'Tips obat', 'Cara menyimpan, membaca label, dan memakai obat dengan aman.' ),
	'perawatan-kulit' => array( 'Perawatan kulit', 'Panduan sederhana merawat kulit sehari-hari.' ),
);
$cat_id = array();
foreach ( $cats as $slug => $c ) {
	$t = get_term_by( 'slug', $slug, 'category' );
	$cat_id[ $slug ] = $t ? $t->term_id : wp_insert_term( $c[0], 'category', array( 'slug' => $slug, 'description' => $c[1] ) )['term_id'];
}

$p  = fn( $s ) => "<!-- wp:paragraph -->\n<p>$s</p>\n<!-- /wp:paragraph -->\n\n";
$h2 = fn( $s ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$s</h2>\n<!-- /wp:heading -->\n\n";
$h3 = fn( $s ) => "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$s</h3>\n<!-- /wp:heading -->\n\n";
$ul = fn( $items ) => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->\n\n";
$ol = fn( $items ) => "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->", $items ) ) . "</ol>\n<!-- /wp:list -->\n\n";
$tip = fn( $s ) => "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>$s</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->\n\n";
$shop = esc_url( wc_get_page_permalink( 'shop' ) );

$posts = array(
	array(
		'slug'    => 'cara-menyimpan-obat-di-rumah',
		'title'   => 'Cara menyimpan obat di rumah agar tetap aman dan ampuh',
		'excerpt' => 'Panas, lembap, dan wadah yang salah bisa membuat obat cepat rusak. Begini cara menyimpannya, kapan harus dibuang, dan cara membuangnya.',
		'cat'     => 'tips-obat',
		'date'    => '2026-12-10 09:00:00',
		'cover'   => 'simpan-obat',
		'prod'    => '218,216,214',
		'body'    =>
			$p( 'Obat yang disimpan dengan cara yang salah bisa kehilangan khasiatnya sebelum tanggal kedaluwarsa. Kabar baiknya, cara menyimpan yang benar itu sederhana dan tidak butuh alat khusus.' )
			. $h2( 'Tempat yang sejuk, kering, dan terlindung dari cahaya' )
			. $p( 'Sebagian besar tablet, kapsul, dan sirup cukup disimpan pada suhu ruang, jauh dari sinar matahari langsung. Batas suhunya tertulis di kemasan, misalnya "simpan di bawah 30°C".' )
			. $ul( array(
				'<strong>Hindari kamar mandi.</strong> Uap air panas membuat tablet dan kapsul lembap.',
				'<strong>Jangan di dekat kompor atau di atas kulkas.</strong> Bagian itu sering hangat.',
				'<strong>Jangan tinggalkan obat di mobil.</strong> Suhu di dalam mobil yang terparkir bisa jauh lebih panas dari udara luar.',
			) )
			. $h2( 'Biarkan obat di kemasan aslinya' )
			. $p( 'Kemasan asli melindungi obat dari udara dan cahaya, dan labelnya memuat nama zat aktif, aturan pakai, nomor izin edar, dan tanggal kedaluwarsa. Memindahkan obat ke wadah lain membuat semua informasi itu hilang dan obat mudah tertukar.' )
			. $tip( 'Simpan juga kertas petunjuk di dalam kotak. Isinya berguna saat Anda lupa aturan pakai atau ingin mengecek efek samping.' )
			. $h2( 'Obat yang perlu kulkas' )
			. $p( 'Beberapa obat harus disimpan dingin, misalnya insulin yang belum dibuka dan sebagian sirup antibiotik setelah dicampur air. Simpan di bagian dalam kulkas bersuhu 2 sampai 8°C, bukan di pintu kulkas yang suhunya naik turun, dan jangan sampai membeku.' )
			. $p( 'Ikuti petunjuk di label atau dari apoteker, karena tidak semua sirup perlu kulkas. Beberapa justru bisa mengental atau mengkristal bila terlalu dingin.' )
			. $h2( 'Jauhkan dari jangkauan anak' )
			. $p( 'Simpan obat di lemari tinggi atau kotak yang bisa dikunci, termasuk vitamin dan suplemen yang rasanya manis. Tutup kembali botol dengan rapat setiap kali selesai dipakai.' )
			. $h2( 'Kapan obat harus dibuang' )
			. $p( 'Selain tanggal kedaluwarsa di kemasan, beberapa obat punya batas pakai setelah dibuka. Tetes mata misalnya umumnya hanya dipakai sekitar 4 minggu setelah dibuka. Periksa labelnya.' )
			. $p( 'Buang obat bila bentuknya berubah, walaupun belum kedaluwarsa:' )
			. $ul( array(
				'Tablet retak, lembek, atau berubah warna.',
				'Kapsul lengket atau mengembang.',
				'Sirup keruh, berbau aneh, atau endapannya tidak larut lagi setelah dikocok.',
				'Salep atau krim terpisah dan berbau tengik.',
			) )
			. $h3( 'Cara membuang obat dengan aman' )
			. $ol( array(
				'Keluarkan obat dari kemasannya.',
				'Campur dengan tanah, ampas kopi, atau sampah dapur supaya tidak menarik dipakai orang lain.',
				'Masukkan ke kantong plastik tertutup, lalu buang ke tempat sampah.',
				'Rusak atau coret label pada kemasan sebelum kemasannya dibuang.',
			) )
			. $p( 'Jangan membuang obat ke saluran air kecuali petunjuknya memang meminta begitu. Bila ragu, tanyakan ke apoteker atau puskesmas terdekat.' ),
	),
	array(
		'slug'    => 'cara-membaca-label-obat',
		'title'   => 'Cara membaca label dan aturan pakai obat dengan benar',
		'excerpt' => 'Arti lingkaran hijau, biru, dan merah di kemasan, maksud "3 kali sehari", dan kenapa zat aktif perlu dicek supaya tidak minum obat yang sama dua kali.',
		'cat'     => 'tips-obat',
		'date'    => '2026-12-14 09:00:00',
		'cover'   => 'label-obat',
		'prod'    => '214,218',
		'body'    =>
			$p( 'Label obat memuat semua yang perlu Anda tahu sebelum meminumnya. Sayangnya, banyak orang hanya membaca nama mereknya. Luangkan satu menit untuk membaca bagian-bagian berikut.' )
			. $h2( 'Arti lingkaran berwarna di kemasan' )
			. $p( 'Di Indonesia, golongan obat ditandai dengan lingkaran di kemasan:' )
			. $ul( array(
				'<strong>Lingkaran hijau: obat bebas.</strong> Boleh dibeli tanpa resep, misalnya sebagian obat pereda demam.',
				'<strong>Lingkaran biru: obat bebas terbatas.</strong> Boleh dibeli tanpa resep, tetapi ada peringatan khusus di kotak hitam pada kemasan. Baca peringatan itu.',
				'<strong>Lingkaran merah dengan huruf K: obat keras.</strong> Hanya boleh dibeli dengan resep dokter, misalnya antibiotik.',
			) )
			. $h2( 'Cek nama zat aktif, bukan hanya merek' )
			. $p( 'Satu zat aktif bisa dijual dengan banyak merek. Paracetamol misalnya ada di obat pereda nyeri dan juga di banyak obat flu. Bila Anda minum keduanya bersamaan, jumlah paracetamol yang masuk bisa melewati batas aman tanpa disadari.' )
			. $tip( 'Sebelum minum dua obat sekaligus, bandingkan daftar zat aktifnya. Bila ada yang sama, tanyakan dulu ke apoteker.' )
			. $h2( 'Memahami aturan pakai' )
			. $ul( array(
				'<strong>"3 kali sehari"</strong> artinya kira-kira setiap 8 jam, bukan tiga kali saat makan pagi, siang, dan malam yang jaraknya berdekatan.',
				'<strong>"Sebelum makan"</strong> biasanya berarti sekitar 30 menit sampai 1 jam sebelum makan, saat perut masih kosong.',
				'<strong>"Sesudah makan"</strong> berarti diminum segera setelah makan, biasanya supaya lambung tidak perih.',
				'<strong>"Bila perlu"</strong> berarti diminum hanya saat keluhan muncul, dengan jarak minimal yang tertulis di label.',
			) )
			. $h2( 'Gunakan takaran yang benar' )
			. $p( 'Untuk sirup, pakai sendok takar atau gelas takar yang ada di dalam kemasan. Sendok makan dan sendok teh di dapur ukurannya berbeda-beda, jadi dosisnya bisa terlalu sedikit atau terlalu banyak. Ini sangat penting untuk obat anak.' )
			. $h2( 'Baca peringatannya' )
			. $p( 'Perhatikan tulisan seperti "dapat menyebabkan kantuk". Bila ada, jangan mengemudi atau menjalankan mesin setelah meminumnya. Perhatikan juga larangan untuk ibu hamil, ibu menyusui, anak di bawah usia tertentu, atau orang dengan penyakit tertentu.' )
			. $h2( 'Nomor izin edar dan tanggal kedaluwarsa' )
			. $p( 'Obat yang beredar resmi punya nomor izin edar dari BPOM. Cek juga tanggal kedaluwarsa, biasanya ditulis "ED" atau "Exp", dan jangan minum obat yang sudah lewat tanggalnya.' )
			. $h2( 'Kapan sebaiknya bertanya ke apoteker' )
			. $ul( array(
				'Anda minum lebih dari satu obat atau suplemen setiap hari.',
				'Anda punya penyakit jangka panjang seperti diabetes, darah tinggi, atau gangguan ginjal.',
				'Obatnya untuk anak, lansia, ibu hamil, atau ibu menyusui.',
				'Anda lupa minum satu dosis dan tidak yakin harus berbuat apa.',
			) )
			. $p( 'Untuk obat yang diresepkan dokter, termasuk antibiotik, minum sesuai lama yang diresepkan dan jangan berhenti sendiri tanpa bertanya.' ),
	),
	array(
		'slug'    => 'memilih-tabir-surya-sehari-hari',
		'title'   => 'Memilih tabir surya untuk pemakaian sehari-hari',
		'excerpt' => 'Arti SPF dan PA, berapa banyak yang perlu dioles, kapan harus diulang, dan jenis tabir surya yang cocok untuk kulit berminyak, kering, atau sensitif.',
		'cat'     => 'perawatan-kulit',
		'date'    => '2026-12-17 09:00:00',
		'cover'   => 'tabir-surya',
		'prod'    => '220,224,194,209',
		'body'    =>
			$p( 'Sinar matahari di Indonesia kuat sepanjang tahun, bahkan saat mendung. Tabir surya membantu mencegah kulit terbakar, flek hitam, dan penuaan dini. Agar manfaatnya terasa, pilih yang tepat dan pakai dengan benar.' )
			. $h2( 'Arti SPF dan PA' )
			. $ul( array(
				'<strong>SPF</strong> menunjukkan perlindungan dari sinar UVB, penyebab utama kulit terbakar. Untuk sehari-hari, pilih minimal SPF 30.',
				'<strong>PA</strong> (PA+ sampai PA++++) menunjukkan perlindungan dari sinar UVA, yang berperan dalam flek dan penuaan kulit. Makin banyak tanda plus, makin tinggi perlindungannya.',
				'Tulisan <strong>"broad spectrum"</strong> berarti tabir surya melindungi dari UVA dan UVB sekaligus.',
			) )
			. $h2( 'Berapa banyak yang perlu dioles' )
			. $p( 'Kebanyakan orang memakai terlalu sedikit. Untuk wajah dan leher, cara mudahnya adalah aturan dua ruas jari: oleskan tabir surya sepanjang jari telunjuk dan jari tengah, lalu ratakan.' )
			. $ol( array(
				'Oleskan sekitar 15 menit sebelum keluar rumah.',
				'Jangan lupa telinga, leher, dan punggung tangan.',
				'Ulangi setiap 2 jam saat di luar ruangan, dan setelah berenang atau berkeringat banyak.',
			) )
			. $tip( 'Tetap pakai tabir surya walau seharian di dalam ruangan dekat jendela. Sinar UVA bisa menembus kaca.' )
			. $h2( 'Pilih sesuai jenis kulit' )
			. $ul( array(
				'<strong>Berminyak atau mudah berjerawat:</strong> tekstur gel atau cair yang ringan, berlabel non-comedogenic.',
				'<strong>Kering:</strong> tekstur krim yang melembapkan, atau pakai pelembap dulu sebelum tabir surya.',
				'<strong>Sensitif:</strong> tabir surya mineral dengan zinc oxide atau titanium dioxide, tanpa pewangi.',
			) )
			. $p( 'Coba dulu di sedikit area kulit, misalnya di bawah rahang, selama beberapa hari sebelum memakainya di seluruh wajah.' )
			. $h2( 'Bukan satu-satunya perlindungan' )
			. $p( 'Tabir surya bekerja paling baik bila dipadukan dengan topi, payung, kacamata hitam, dan menghindari terik matahari sekitar pukul 10 sampai 15.' )
			. $h2( 'Untuk bayi dan anak' )
			. $p( 'Bayi di bawah 6 bulan sebaiknya dijauhkan dari sinar matahari langsung. Lindungi dengan pakaian dan tempat teduh, dan tanyakan ke dokter sebelum memakaikan tabir surya. Untuk anak yang lebih besar, pilih produk khusus anak.' )
			. $p( 'Lihat pilihan tabir surya dan perawatan kulit di <a href="' . $shop . '">toko kami</a>, atau tanyakan ke apoteker lewat chat bila bingung memilih.' ),
	),
);

foreach ( $posts as $a ) {
	$old = get_page_by_path( $a['slug'], OBJECT, 'post' );
	$id  = wp_insert_post( array(
		'ID'            => $old ? $old->ID : 0,
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_name'     => $a['slug'],
		'post_title'    => $a['title'],
		'post_excerpt'  => $a['excerpt'],
		'post_content'  => $a['body'],
		'post_date'     => $a['date'],
		'post_category' => array( $cat_id[ $a['cat'] ] ),
		'comment_status' => 'closed',
	), true );
	if ( is_wp_error( $id ) ) {
		echo $a['slug'], ': ', $id->get_error_message(), "\n";
		continue;
	}
	update_post_meta( $id, '_mh_products', $a['prod'] );
	$file = __DIR__ . '/assets/out/blog-' . $a['cover'] . '.jpg';
	if ( ! has_post_thumbnail( $id ) && is_file( $file ) ) {
		$tmp = wp_tempnam( 'mh-cover' );
		copy( $file, $tmp );
		$att = media_handle_sideload( array( 'name' => 'mediheal-blog-' . $a['cover'] . '.jpg', 'tmp_name' => $tmp ), $id, $a['title'] );
		if ( ! is_wp_error( $att ) ) {
			update_post_meta( $att, '_wp_attachment_image_alt', '' );
			set_post_thumbnail( $id, $att );
		}
	}
	echo ( $old ? 'diperbarui' : 'dibuat' ), ": {$a['slug']} (#$id)", has_post_thumbnail( $id ) ? ' dengan sampul' : ' tanpa sampul', "\n";
}

// Menu footer Informasi: tambah Blog bila belum ada.
$menu = wp_get_nav_menu_object( 'Footer Informasi' );
if ( $menu && ! array_filter( wp_get_nav_menu_items( $menu ), fn( $i ) => (int) $i->object_id === (int) $blog ) ) {
	wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => 'Blog', 'menu-item-object' => 'page', 'menu-item-object-id' => $blog, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => 1 ) );
	echo "menu footer: Blog ditambahkan\n";
}
flush_rewrite_rules( false );
echo 'Blog: ', get_permalink( $blog ), "\n";
