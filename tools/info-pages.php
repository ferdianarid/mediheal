<?php
/**
 * Membuat halaman Kontak, Bantuan, Syarat dan Ketentuan, serta Pengembalian; memasangnya di footer dan checkout.
 * Jalankan setelah privacy-page.php. Aman diulang: isi yang sudah diubah lewat admin tidak ditimpa.
 */
require __DIR__ . '/boot.php';
require __DIR__ . '/page-lib.php';
$u   = fn( $path, $t ) => '<a href="' . esc_url( home_url( $path ) ) . "\">$t</a>";
$kon = $u( '/kontak/', 'hubungi kami' );
$ord = '<a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">Pesanan saya</a>';
$rx  = $u( '/upload-prescription/', 'Unggah Resep' );
$trk = $u( '/lacak-pesanan/', 'Lacak Pesanan' );
$ret = $u( '/pengembalian/', 'Pengembalian Barang dan Dana' );

/* ---------- Kontak ---------- */
$kontak = page_save( 0, 'kontak', 'Hubungi kami', b_p( 'Ada pertanyaan soal obat, resep, atau pesanan? Siapkan nomor pesanan Anda supaya kami bisa membantu lebih cepat.' ) . b_sc( '[mh_contact_page]' ), 'contact' );

/* ---------- Bantuan ---------- */
$guest = 'yes' === get_option( 'woocommerce_enable_guest_checkout' );
$faq   = b_h( 'Pemesanan' )
	. b_qa( 'Bagaimana cara memesan?', 'Masukkan produk ke keranjang, buka checkout, isi alamat, lalu pilih cara bayar. Setelah pesanan dibuat, statusnya bisa dilihat di ' . $ord . '.' )
	. b_qa( 'Apakah harus punya akun?', $guest ? 'Tidak. Tetapi dengan akun, alamat tersimpan dan semua pesanan terkumpul di satu tempat.' : 'Ya. Akun bisa dibuat langsung di checkout, cukup dengan menambahkan kata sandi.' )
	. b_qa( 'Bisakah pesanan diubah atau dibatalkan?', 'Pesanan yang belum dibayar bisa Anda batalkan sendiri di ' . $ord . '. Jika sudah dibayar atau memakai COD, ' . $kon . ' sebelum pesanan dikirim.' )
	. b_qa( 'Bagaimana cara memakai kupon?', 'Pilih kupon di halaman ' . $u( '/promo/', 'Promo' ) . ', atau ketik kodenya di keranjang. Syarat tiap kupon tertulis di halaman itu.' )
	. b_h( 'Pembayaran' )
	. b_qa( 'Apa saja cara bayarnya?', 'Pembayaran online lewat QRIS, transfer bank, e-wallet, atau kartu, dan bayar di tempat (COD). Pilihan yang tersedia tampil di checkout.' )
	. b_qa( 'Berapa lama batas waktu membayar?', '[mh_pay_limit]' )
	. b_qa( 'Pembayaran saya gagal. Apa yang harus dilakukan?', 'Buka ' . $ord . ', lalu pilih Bayar pada pesanan itu. Jika saldo sudah terpotong tetapi pesanan belum lunas, ' . $kon . ' dan sertakan bukti bayarnya.' )
	. b_h( 'Pengiriman' )
	. b_qa( 'Berapa ongkirnya?', '[mh_shipping]' )
	. b_qa( 'Ke mana saja pesanan bisa dikirim?', 'Ke alamat di seluruh Indonesia.' )
	. b_qa( 'Kapan pesanan sampai?', 'Tergantung kota tujuan dan kurirnya. Setelah pesanan dikirim, nama kurir dan nomor resi muncul di halaman ' . $trk . '.' )
	. b_h( 'Resep dan obat' )
	. b_qa( 'Bagaimana cara mengirim resep?', 'Buka ' . $rx . ', lampirkan foto atau PDF resep, lalu isi nama dan nomor HP. Apoteker akan memeriksanya dan menghubungi Anda lewat telepon.' )
	. b_qa( 'Obat apa yang butuh resep?', 'Obat keras, yaitu obat dengan tanda lingkaran merah berhuruf K pada kemasannya, pada umumnya harus dengan resep dokter. Jika ragu, ' . $kon . ' sebelum memesan.' )
	. b_qa( 'Siapa yang bisa melihat resep saya?', 'Hanya apoteker dan pengelola toko. Selengkapnya ada di ' . $u( '/kebijakan-privasi/', 'Kebijakan Privasi' ) . '.' )
	. b_h( 'Akun' )
	. b_qa( 'Saya lupa kata sandi.', 'Di halaman masuk, pilih <a href="' . esc_url( wp_lostpassword_url() ) . '">Lupa kata sandi</a>. Tautan untuk membuat kata sandi baru dikirim ke email Anda.' )
	. b_qa( 'Bagaimana cara mengubah alamat?', 'Masuk ke akun, lalu buka <a href="' . esc_url( wc_get_account_endpoint_url( 'edit-address' ) ) . '">Alamat</a>. Perubahan berlaku untuk pesanan berikutnya, bukan pesanan yang sudah dibuat.' )
	. b_h( 'Barang bermasalah' )
	. b_qa( 'Barang yang datang salah, rusak, atau kurang.', 'Foto barang dan kemasannya, lalu ' . $kon . '. Langkah lengkapnya ada di ' . $ret . '.' );
$bantuan = page_save( 0, 'bantuan', 'Bantuan', $faq, 'faq' );

/* ---------- Pengembalian ---------- */
$kembali = b_p( 'Jika barang yang Anda terima salah, rusak, atau kurang, kami ganti atau kembalikan dananya. Halaman ini menjelaskan syarat dan caranya.' )
	. b_h( 'Yang bisa dikembalikan' )
	. b_list( array(
		'Barang atau jumlahnya tidak sesuai pesanan.',
		'Barang rusak, bocor, atau segelnya sudah terbuka saat diterima.',
		'Barang sudah kedaluwarsa saat diterima.',
		'Produk ditarik dari peredaran oleh produsen atau BPOM.',
	) )
	. b_h( 'Jika Anda berubah pikiran' )
	. b_p( 'Obat yang sudah diterima tidak bisa kami jual lagi, karena kami tidak dapat memastikan cara penyimpanannya. Jadi pastikan nama, dosis, dan jumlahnya sudah benar sebelum memesan. Jika ragu, tanyakan dulu kepada apoteker kami.' )
	. b_p( 'Untuk produk selain obat yang segelnya masih utuh, ' . $kon . '. Kami akan memeriksa apakah produknya masih bisa diterima kembali.' )
	. b_h( 'Cara melapor' )
	. b_list( array(
		'Foto barang, kemasan, dan label pengirimannya. Jangan buang barangnya dulu.',
		'Laporkan kepada kami [mh_days for="report"], lewat ' . $u( '/kontak/', 'halaman kontak' ) . '. Sertakan nomor pesanan dan fotonya.',
		'Kami memeriksa laporan Anda dan memberi tahu hasilnya, termasuk apakah barangnya perlu dikirim kembali.',
		'Jika disetujui, pilih barang pengganti atau pengembalian dana.',
	), true )
	. b_p( 'Jika kesalahannya dari kami atau kurir, ongkos kirim baliknya kami tanggung.' )
	. b_h( 'Pengembalian dana' )
	. b_list( array(
		'Dana dikirim [mh_days for="refund"].',
		'<strong>Pembayaran online:</strong> dana kembali ke cara bayar yang Anda pakai. Jika tidak memungkinkan, kami transfer ke rekening Anda.',
		'<strong>COD:</strong> dana ditransfer ke rekening Anda.',
		'Bank atau e-wallet mungkin perlu waktu tambahan sampai dananya terlihat.',
	) )
	. b_p( 'Kami tidak pernah meminta PIN, kode OTP, atau kata sandi Anda untuk mengembalikan dana.' )
	. b_h( 'Jika obat telanjur diminum' )
	. b_p( 'Jika Anda meminum obat yang salah atau rusak, hentikan pemakaiannya dan hubungi dokter atau apoteker. Dalam keadaan darurat, telepon 119 atau datangi IGD terdekat.' )
	. b_h( 'Membatalkan pesanan' )
	. b_p( 'Pesanan yang belum dibayar bisa dibatalkan di ' . $ord . '. Jika sudah dibayar tetapi belum dikirim, ' . $kon . ' secepatnya. Dananya kami kembalikan penuh.' );
$old  = (int) get_option( 'woocommerce_refund_returns_page_id' );
$pengembalian = page_save( $old, 'pengembalian', 'Pengembalian Barang dan Dana', $kembali, 'policy' );
update_option( 'woocommerce_refund_returns_page_id', $pengembalian );

/* ---------- Syarat dan Ketentuan ---------- */
$syarat = b_p( 'Syarat ini berlaku saat Anda memakai situs dan memesan dari kami. Dengan membuat pesanan, Anda menyetujuinya.' )
	. b_h( 'Akun' )
	. b_list( array(
		'Isi nama, nomor HP, dan alamat dengan benar supaya pesanan bisa diantar.',
		'Jaga kata sandi Anda. Beri tahu kami jika akun Anda dipakai orang lain.',
	) )
	. b_h( 'Harga dan ketersediaan' )
	. b_list( array(
		'Harga ditulis dalam Rupiah. Harga yang berlaku adalah yang tampil saat Anda membuat pesanan.',
		'Ongkir dan potongan kupon ditampilkan di checkout sebelum Anda membayar.',
		'Jika barang ternyata habis atau harganya salah tulis, kami menghubungi Anda lebih dulu. Anda boleh memilih barang lain atau membatalkan dengan pengembalian dana penuh.',
	) )
	. b_h( 'Pembayaran' )
	. b_p( 'Anda bisa membayar dengan cara yang tersedia di checkout. [mh_pay_limit]' )
	. b_h( 'Obat dan resep' )
	. b_list( array(
		'Obat yang menurut peraturan wajib dengan resep hanya kami serahkan setelah resepnya diperiksa apoteker.',
		'Resep harus asli, masih berlaku, dan atas nama orang yang akan memakai obatnya.',
		'Apoteker boleh menghubungi Anda atau dokter penulis resep untuk memastikan isinya.',
		'Jika resep tidak ada atau tidak sesuai, obat itu tidak kami kirim dan dananya kami kembalikan.',
	) )
	. b_h( 'Pengiriman' )
	. b_list( array(
		'Kami mengirim ke alamat yang Anda isi di checkout. [mh_shipping]',
		'Status dan nomor resi bisa dilihat di ' . $trk . '.',
		'Periksa paket saat diterima. Jika ada masalah, ikuti langkah di ' . $ret . '.',
	) )
	. b_h( 'Pembatalan dan pengembalian' )
	. b_p( 'Pesanan yang belum dibayar bisa Anda batalkan sendiri. Aturan untuk pesanan yang sudah dibayar dan barang bermasalah ada di ' . $ret . '.' )
	. b_h( 'Kupon dan promo' )
	. b_p( 'Setiap kupon punya syarat sendiri, seperti belanja minimum, masa berlaku, dan batas pemakaian. Syaratnya tertulis di halaman ' . $u( '/promo/', 'Promo' ) . '. Kupon tidak bisa ditukar dengan uang.' )
	. b_h( 'Informasi kesehatan' )
	. b_p( 'Informasi di situs ini membantu Anda mengenal produk, tetapi tidak menggantikan pemeriksaan dokter. Baca label dan aturan pakai sebelum memakai obat. Jika Anda hamil, menyusui, punya alergi, atau sedang memakai obat lain, tanyakan dulu kepada dokter atau apoteker.' )
	. b_p( '<strong>Situs ini bukan layanan darurat.</strong> Dalam keadaan darurat, telepon 119 atau datangi IGD terdekat.' )
	. b_h( 'Yang tidak diperbolehkan' )
	. b_list( array(
		'Memakai resep palsu atau milik orang lain tanpa izin.',
		'Membeli obat untuk dijual kembali atau disalahgunakan.',
		'Memakai data orang lain, atau mengganggu kerja situs ini.',
	) )
	. b_p( 'Kami dapat menolak pesanan atau menutup akun yang melanggar. Dana untuk pesanan yang belum dikirim tetap kami kembalikan.' )
	. b_h( 'Data pribadi' )
	. b_p( 'Cara kami memakai dan menjaga data Anda dijelaskan di ' . $u( '/kebijakan-privasi/', 'Kebijakan Privasi' ) . '.' )
	. b_h( 'Hukum dan penyelesaian masalah' )
	. b_p( 'Syarat ini mengikuti hukum Indonesia dan tidak mengurangi hak Anda menurut Undang-Undang Perlindungan Konsumen. Jika ada masalah, ' . $kon . ' lebih dulu. Jika tidak selesai, Anda bisa membawanya ke Badan Penyelesaian Sengketa Konsumen (BPSK) atau pengadilan.' )
	. b_h( 'Perubahan syarat' )
	. b_p( 'Syarat ini bisa berubah. Pesanan mengikuti syarat yang berlaku saat pesanan itu dibuat.' )
	. b_h( 'Hubungi kami' )
	. b_sc( '[mh_contact]' );
$terms = page_save( (int) get_option( 'woocommerce_terms_page_id' ), 'syarat-ketentuan', 'Syarat dan Ketentuan', $syarat, 'policy' );

/* Persetujuan di checkout. */
update_option( 'woocommerce_terms_page_id', $terms );
if ( ! get_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text' ) ) {
	update_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', 'Saya sudah membaca dan menyetujui [terms].' );
}

/* Footer: kolom Informasi. */
foreach ( array( $bantuan => 'Pertanyaan umum', $kontak => 'Hubungi kami', $pengembalian => 'Pengembalian', $terms => 'Syarat dan ketentuan', (int) get_option( 'wp_page_for_privacy_policy' ) => 'Kebijakan privasi' ) as $id => $label ) {
	footer_info_add( $id, $label );
}
