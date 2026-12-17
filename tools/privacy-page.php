<?php
/**
 * Menulis dan menerbitkan halaman Kebijakan Privasi, tautan footernya dipasang oleh info-pages.php.
 * Aman diulang: bila isinya sudah diubah lewat admin, skrip ini tidak menimpanya.
 */
require __DIR__ . '/boot.php';
require __DIR__ . '/page-lib.php';
$acc = esc_url( wc_get_account_endpoint_url( 'edit-account' ) );
$adr = esc_url( wc_get_account_endpoint_url( 'edit-address' ) );

$c = b_p( 'Halaman ini menjelaskan data pribadi apa yang dikumpulkan situs ini, untuk apa, dan apa hak Anda. Kami mengikuti Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).' )
	. b_list( array(
		'Kami hanya meminta data yang diperlukan untuk akun, pesanan, dan pemeriksaan resep.',
		'Kami tidak menjual data Anda dan tidak memasang cookie iklan.',
		'Anda bisa melihat, memperbaiki, atau meminta penghapusan data Anda.',
	) )
	. b_h( 'Data yang kami kumpulkan' )
	. b_table( array( 'Saat Anda', 'Data', 'Untuk apa' ), array(
		array( '<strong>Membuat akun</strong>', 'Nama, email, nomor HP (opsional), dan kata sandi.', 'Agar Anda bisa masuk, melihat pesanan, dan mengisi checkout lebih cepat.' ),
		array( '<strong>Memesan</strong>', 'Nama, alamat, nomor HP, email, barang yang dibeli, dan catatan pesanan.', 'Menyiapkan dan mengirim pesanan, menghubungi Anda soal pesanan, dan pembukuan.' ),
		array( '<strong>Membayar</strong>', 'Cara bayar, jumlah, status, dan nomor transaksi.', 'Memastikan pembayaran diterima dan mengurus pengembalian dana.' ),
		array( '<strong>Mengunggah resep</strong>', 'Foto atau berkas resep, nama, nomor HP, dan catatan untuk apoteker.', 'Diperiksa apoteker sebelum obat disiapkan.' ),
		array( '<strong>Menulis ulasan</strong>', 'Nama, email, penilaian, dan isi ulasan.', 'Ditampilkan di halaman produk. Email Anda tidak ditampilkan.' ),
		array( '<strong>Memakai situs</strong>', 'Alamat IP, jenis peramban, situs asal, dan jumlah halaman yang dibuka.', 'Dicatat bersama pesanan untuk mencegah penyalahgunaan dan mengetahui dari mana pembeli datang.' ),
	) )
	. b_h( 'Resep dan data kesehatan' )
	. b_p( 'Resep memuat data kesehatan, yang oleh UU PDP digolongkan sebagai data pribadi spesifik. Karena itu kami memperlakukannya lebih ketat:' )
	. b_list( array(
		'Kami meminta persetujuan Anda sebelum resep dikirim.',
		'Berkas resep disimpan terpisah dan tidak bisa dibuka lewat alamat web umum.',
		'Hanya apoteker dan pengelola toko yang bisa membukanya.',
		'Resep hanya dipakai untuk memeriksa dan memproses pesanan Anda.',
	) )
	. b_p( 'Riwayat pembelian obat juga bisa menunjukkan kondisi kesehatan. Kami tidak memakainya untuk iklan dan tidak membagikannya selain untuk keperluan di bawah ini.' )
	. b_h( 'Siapa yang menerima data Anda' )
	. b_p( 'Kami membagikan data hanya kepada pihak berikut, dan hanya sebatas yang mereka perlukan:' )
	. b_list( array(
		'<strong>Kurir</strong> menerima nama, alamat, dan nomor HP untuk mengantar pesanan.',
		'<strong>Penyedia pembayaran (Midtrans)</strong> menerima nama, kontak, dan rincian pesanan jika Anda membayar lewat Midtrans. Nomor kartu diproses oleh Midtrans dan tidak disimpan di situs ini.',
		'<strong>Penyedia server dan email</strong> menyimpan atau mengirimkan data atas nama kami.',
		'<strong>Instansi berwenang</strong> menerima data jika peraturan mewajibkannya.',
	) )
	. ( get_option( 'show_avatars' ) ? b_p( 'Jika Anda menulis ulasan, foto profil diambil dari layanan Gravatar. Layanan itu menerima kode yang dibuat dari email Anda, bukan alamat emailnya.' ) : '' )
	. b_h( 'Cookie dan penyimpanan di peramban' )
	. b_p( 'Cookie adalah berkas kecil yang disimpan peramban. Situs ini memakainya untuk hal berikut:' )
	. b_table( array( 'Kegunaan', 'Isi', 'Lama disimpan' ), array(
		array( '<strong>Keranjang</strong>', 'Penanda keranjang belanja Anda.', 'Sekitar 2 hari' ),
		array( '<strong>Masuk ke akun</strong>', 'Tanda bahwa Anda sudah masuk.', 'Sampai peramban ditutup, atau 14 hari jika memilih &#8220;Tetap masuk&#8221;' ),
		array( '<strong>Kota pengiriman</strong>', 'Kota yang Anda pilih di menu atas.', '1 tahun' ),
		array( '<strong>Asal kunjungan</strong>', 'Situs asal dan jumlah halaman yang dibuka.', 'Sampai peramban ditutup' ),
		array( '<strong>Wishlist</strong>', 'Produk yang Anda simpan. Tersimpan di perangkat Anda, bukan di server kami.', 'Sampai Anda menghapusnya' ),
	) )
	. b_p( 'Anda bisa menghapus atau memblokir cookie lewat pengaturan peramban. Tanpa cookie, keranjang dan fitur masuk tidak berfungsi.' )
	. b_h( 'Berapa lama data disimpan' )
	. b_list( array(
		'<strong>Akun:</strong> selama akun Anda ada.',
		'<strong>Pesanan dan pembayaran:</strong> selama diperlukan untuk layanan, keluhan, dan pembukuan, serta selama diwajibkan peraturan.',
		'<strong>Resep:</strong> selama diwajibkan peraturan tentang apotek.',
	) )
	. b_p( 'Data tidak terhapus secara otomatis. Anda bisa meminta penghapusan kapan saja lewat kontak di bagian akhir halaman ini.' )
	. b_h( 'Cara kami menjaga data' )
	. b_p( 'Kata sandi disimpan dalam bentuk teracak, sehingga kami pun tidak bisa membacanya. Data pesanan dan resep hanya bisa dibuka oleh staf yang mengurusnya, dan percobaan berulang di halaman pelacakan serta unggah resep dibatasi.' )
	. b_p( 'Tidak ada sistem yang sepenuhnya aman. Jika data Anda bocor, kami akan memberi tahu Anda sesuai ketentuan UU PDP.' )
	. b_h( 'Hak Anda' )
	. b_p( 'Menurut UU PDP, Anda berhak untuk:' )
	. b_list( array(
		'mengetahui data apa yang kami simpan dan mendapat salinannya;',
		'memperbaiki data yang salah atau belum lengkap;',
		'meminta kami berhenti memakai data Anda, atau menghapusnya;',
		'menarik persetujuan yang pernah Anda berikan, termasuk untuk resep;',
		'mengajukan keberatan atau keluhan.',
	) )
	. b_p( "Nama, email, dan kata sandi bisa Anda ubah sendiri di <a href=\"$acc\">Profil dan kata sandi</a>, dan alamat di <a href=\"$adr\">Alamat</a>. Untuk permintaan lain, hubungi kami. Kami mungkin perlu memastikan identitas Anda lebih dulu." )
	. b_p( 'Sebagian data, seperti catatan transaksi, mungkin tetap harus kami simpan jika peraturan mewajibkannya. Jika begitu, kami akan menjelaskan alasannya.' )
	. b_h( 'Memesan untuk orang lain' )
	. b_p( 'Jika Anda mengisi data atau mengunggah resep milik orang lain, termasuk anak Anda, pastikan Anda berhak melakukannya atau sudah mendapat izin.' )
	. b_h( 'Perubahan kebijakan' )
	. b_p( 'Kami memperbarui halaman ini jika cara kami memakai data berubah. Tanggal perubahan terakhir tertulis di bagian atas.' )
	. b_h( 'Hubungi kami' )
	. b_p( 'Untuk pertanyaan, permintaan, atau keluhan tentang data pribadi Anda:' )
	. "<!-- wp:shortcode -->\n[mh_contact]\n<!-- /wp:shortcode -->";

$id = page_save( (int) get_option( 'wp_page_for_privacy_policy' ), 'kebijakan-privasi', 'Kebijakan Privasi', $c, 'policy' );
update_option( 'wp_page_for_privacy_policy', $id );
// Dulu tautannya ada di menu Bantuan; sekarang di Informasi (lihat info-pages.php).
foreach ( wp_get_nav_menu_items( get_nav_menu_locations()['footer_help'] ?? 0 ) ?: array() as $i ) {
	if ( 'page' === $i->object && (int) $i->object_id === $id ) { wp_delete_post( $i->ID, true ); }
}
