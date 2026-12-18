# MediHeal: toko apotek WooCommerce + Elementor

Situs lokal: http://localhost:8090. Login admin ada di `.local/admin-login.txt`.

## Menjalankan

    powershell -ExecutionPolicy Bypass -File scripts\start.ps1
    powershell -ExecutionPolicy Bypass -File scripts\stop.ps1

Memakai program Apache, PHP, dan MariaDB dari `C:\xampp`, tetapi dengan konfigurasi dan database sendiri di `.local` (port 8090 dan 3311).

## Tautan uji coba online

    powershell -ExecutionPolicy Bypass -File scripts\online.ps1
    powershell -ExecutionPolicy Bypass -File scripts\online-stop.ps1

Membuka toko di komputer ini lewat alamat acak `*.trycloudflare.com`. Hidup selama komputer menyala, dan alamatnya berubah setiap kali dinyalakan (yang sedang aktif: `.local/online/alamat.txt`). Server tautan ini terpisah dari situs lokal (port 8091). Halaman admin dan akun pengelola ditolak di sana; aturannya ada di `scripts/online/pintu.php` dan `scripts/online/httpd.conf`, dan disalin ke `.local/online` setiap kali dinyalakan. Perlu `cloudflared.exe` di `.local/online`. Pembayarannya demo. Bukan untuk berjualan sungguhan.

## Mengubah isi

| Yang diubah | Tempatnya |
|---|---|
| Homepage | Laman > Beranda > Sunting dengan Elementor. Widget ada di grup "MediHeal" |
| Warna global | Editor Elementor > Site Settings > Global Colors |
| "Promo terbaik hari ini" | Produk, klik bintang |
| Label "Hemat Rp…" | Isi harga obral di produk |
| "60 tablet" | Produk > tab Umum > Isi kemasan |
| Gambar kategori | Produk > Kategori |
| Kota, telepon, alamat, nomor izin | Tampilan > Sesuaikan > Data apotek |
| Resep masuk | Menu Resep |

## Kode

- `site/wp-content/themes/mediheal`: header, footer, gaya halaman toko (child theme Hello Elementor)
- `site/wp-content/plugins/mediheal-core`: widget Elementor, kartu produk, wishlist, lokasi, upload resep
- `tools`: pemasangan, data contoh, dan pembuat gambar. Tidak perlu diunggah ke hosting

## Isi repositori

Repositori ini hanya memuat kode buatan sendiri: theme `mediheal`, plugin `mediheal-core`, dan folder `tools` serta `scripts`. Yang sengaja tidak ikut:

- `.local`: kata sandi, konfigurasi server lokal, database, dan cadangannya
- `site/wp-config.php`, unggahan, dan berkas resep
- WordPress, plugin, dan theme pihak lain. Pasang sendiri dengan versi ini: WordPress 7.2, WooCommerce 11.3.2, Elementor 4.4.3, Midtrans WooCommerce 2.32.4, Hello Elementor 3.5.2

Isi halaman, produk, pesanan, dan pengaturan ada di database, jadi mengubahnya lewat admin tidak mengubah repositori ini. Saat pindah ke hosting, database dan folder `site/wp-content/uploads` dipindahkan terpisah.

## Pembayaran

Checkout menampilkan **Pembayaran online (demo)**, yaitu simulasi di komputer ini tanpa akun dan tanpa uang. Demo hanya hidup di alamat lokal dan mati sendiri setelah kunci Midtrans diisi.

Memakai Midtrans Sandbox (mode uji resmi):

1. Daftar di https://dashboard.midtrans.com, lalu pilih lingkungan **Sandbox**.
2. Buka Settings > Access Keys, salin **Client Key** dan **Server Key**.
3. Tempel di WooCommerce > Pengaturan > Pembayaran > Midtrans, lalu simpan. Biarkan Environment tetap **Sandbox**.
4. Belanja seperti biasa dan selesaikan pembayaran di https://simulator.sandbox.midtrans.com.

Di localhost, pemberitahuan Midtrans tidak bisa masuk. Status diperiksa saat halaman pesanan dibuka, atau lewat aksi "Cek status pembayaran di Midtrans" di halaman pesanan admin. Setelah online, isi Notification URL di dashboard Midtrans dengan `https://DOMAIN-ANDA/?wc-api=WC_Gateway_Midtrans`.

## Akun pembeli

Gulir halus untuk roda mouse ada di bagian akhir `themes/mediheal/assets/theme.js`. Ubah angka `SPEED` untuk mengatur kelembutannya (makin kecil makin lembut).

Halaman Syarat dan Kebijakan Privasi diberi nomor bagian, kotak catatan untuk PIN/OTP dan nomor darurat 119, dan daftar "Yang tidak diperbolehkan" bertanda silang (`mediheal-core/includes/policy.php`). Syarat dan Ketentuan juga punya ringkasan "Ringkasnya" di atas. Semua halaman kebijakan menampilkan kartu "Halaman terkait" di akhir, dan di HP muncul tombol mengambang yang menyebut bagian yang sedang dibaca dan membuka daftar isi.

Halaman Pengembalian tetap diisi di editor. `mediheal-core/includes/returns.php` menambahkan ringkasan di bawah paragraf pertama: batas lapor, ongkir balik, dan waktu dana kembali, diambil dari Data apotek. Pembeli yang sudah masuk juga melihat pesanan selesainya yang masih dalam batas lapor, dengan tombol yang membuka formulir kontak dengan topik dan pesanan terpilih. Daftar pertama tampil sebagai kartu centang, daftar bernomor sebagai langkah, dan paragraf yang menyebut PIN/OTP, 119, atau ongkos kirim tampil sebagai kotak catatan.

Halaman Bantuan tetap diisi di editor: tiap topik adalah judul H2, tiap pertanyaan adalah blok Details. `mediheal-core/includes/faq.php` menyusunnya menjadi kotak cari, daftar topik, dan kartu pertanyaan. Ikon topik ditebak dari judulnya, dan pertanyaan "Sering ditanyakan" diatur lewat filter `mh_faq_popular`. Tiap pertanyaan punya tautan sendiri, misalnya `/bantuan/#berapa-ongkirnya`, dan `/bantuan/?q=resep` membuka hasil pencarian.

Halaman kontak ada di `mediheal-core/includes/contact.php` (formulir, penyimpanan, dan menu admin **Pesan masuk**) dan `includes/info.php` (susunan halaman). Telepon, email, alamat, dan jam buka diambil dari Tampilan > Sesuaikan > Data apotek; selama kosong, halaman hanya menampilkan formulir. Pesan dibatasi 5 per jam per alamat IP. Email pemberitahuan ke apotek hanya terkirim setelah SMTP dipasang. Tautan `/kontak/?topik=order&pesanan=123` membuka formulir dengan topik dan pesanan sudah terpilih.

Wishlist ada di `mediheal-core/includes/wishlist.php`. Tamu menyimpannya di browser; pembeli yang masuk juga di akunnya (meta `_mh_wishlist`), jadi bisa dibuka dari perangkat lain. Isi browser sebelum masuk digabungkan ke akun, dan dihapus dari browser setelah keluar.

Halaman promo ada di `mediheal-core/includes/promo.php`. Hanya kupon dengan centang "Tampilkan di halaman Promo" yang terlihat; judul kartunya diambil dari jenis dan jumlah potongan, kalimatnya dari deskripsi kupon. Produk diskon ikut harga obral produk.

Halaman lacak pesanan ada di `mediheal-core/includes/tracking.php` dan `themes/mediheal/woocommerce/order/` (`form-tracking.php`, `tracking.php`). Alamat situs lacak tiap kurir: `mh_courier_url()`.

Halaman unggah resep ada di `mediheal-core/includes/prescription.php` (formulir, penyimpanan, dan pemeriksaan di admin) dan `assets/upload.js` (kamera, pratinjau, foto diperkecil). Batas jumlah dan ukuran berkas: `MH_RX_FILES` dan `MH_RX_MAX`. Ukuran total satu kiriman juga dibatasi `post_max_size` PHP di server; siapkan minimal 48 MB.

Halaman akun: isi dan aturannya ada di `mediheal-core/includes/account-pages.php`, susunannya di `themes/mediheal/woocommerce/myaccount/`. Isian alamatnya memakai `mh_shape_address()` yang sama dengan checkout. Untuk melihatnya dengan data contoh, jalankan `tools/php.sh tools/account-fixtures.php 8`, lalu hapus dengan `tools/php.sh tools/clean-tests.php`.

Halaman belanja (filter, urutan, dan ubah jumlah di kartu) diatur di `mediheal-core/includes/shop.php`. Kartu produknya satu fungsi, `mh_product_card()` di `includes/products.php`, dan dipakai di semua halaman. Rentang harga di filter bisa diubah lewat filter `mh_price_ranges`.

Halaman produk diatur di `mediheal-core/includes/product-page.php` dan `themes/mediheal/woocommerce/single-product/`. Komposisi, aturan pakai, atau nomor izin edar bisa ditambah lewat Produk > Edit > Data produk > Atribut (centang "Terlihat di halaman produk"); isinya otomatis tampil di "Informasi produk".

Keranjang diatur di `mediheal-core/includes/cart.php` dan `themes/mediheal/woocommerce/cart/`. Batas gratis ongkir yang tampil di sana dibaca dari WooCommerce > Pengaturan > Pengiriman, jadi cukup diubah di satu tempat.

Isian checkout diatur di `mediheal-core/includes/checkout.php`, susunannya di `themes/mediheal/woocommerce/checkout/`. Nama ditulis di satu kolom dan disimpan sebagai nama depan dan belakang. Templat itu salinan WooCommerce: setelah memperbarui WooCommerce, cek WooCommerce > Status bila ada templat yang ditandai usang.

Pembeli masuk atau mendaftar di `/my-account/`. Saat mendaftar mereka membuat kata sandi sendiri, jadi tidak bergantung pada email. Setelah masuk, pesanan, resi, dan alamatnya ada di satu tempat. Memesan wajib dengan akun; pembeli baru bisa membuatnya langsung di checkout. Untuk membolehkan pesan tanpa akun, nyalakan pilihannya di WooCommerce > Pengaturan > Akun & Privasi. Pesanan lama tanpa akun tetap bisa dilacak di `/lacak-pesanan/`.

## Halaman setelah pesanan dibuat

Judul dan pesannya mengikuti status pesanan (`mh_thanks_head()` di `includes/tracking.php`). Barang, alamat, dan ringkasan dipakai bersama dengan halaman detail pesanan (`woocommerce/order/mh-order-body.php` di tema).

## Halaman informasi

Kontak, Bantuan, Pengembalian, Syarat dan Ketentuan, serta Kebijakan Privasi adalah halaman WordPress biasa: ubah di Laman. Kontak, jam buka, batas lapor, dan lama pengembalian dana diisi sekali di Tampilan > Sesuaikan > Data apotek. Ongkir dan batas waktu bayar di halaman itu mengikuti pengaturan WooCommerce. Persetujuan syarat di checkout bisa dimatikan di WooCommerce > Pengaturan > Tingkat Lanjut, dengan mengosongkan halaman syarat.

## Promo dan kupon

Halaman `/promo/` menampilkan kupon yang dicentang **Tampilkan di halaman Promo** (Pemasaran > Kupon > buka kuponnya > tab Umum). Deskripsi kupon ikut tampil. Kupon yang kedaluwarsa atau habis kuotanya hilang sendiri dari halaman itu. Kupon contoh: `SEHAT10`, `HEMAT25`, `ONGKIRGRATIS`.

Tanggal kedaluwarsa di WooCommerce berlaku sejak pukul 00.00, jadi kupon terakhir bisa dipakai sehari sebelumnya.

## Lacak pesanan

Pembeli membuka `/lacak-pesanan/`, lalu mengisi nomor pesanan dan email. Pesanan milik akun meminta login dulu. Nama produk dan alamat sengaja tidak ditampilkan, dan percobaan dibatasi 15 kali per 15 menit per alamat IP.

Dari admin: buka WooCommerce > Pesanan, pilih pesanannya, isi **Kurir** dan **Nomor resi**, ubah status menjadi **Dikirim**, lalu klik Perbarui. Setelah sampai, ubah menjadi **Selesai**. Posisi paket dari kurir tidak diambil otomatis; pembeli mengeceknya di situs kurir dengan nomor resi.

## Bahasa dan cadangan

- Teks tombol dan label theme: ubah `tools/translations-id.php`, lalu jalankan `tools/localize-id.php`.
- Cadangkan database: `tools/backup-db.php`. Hasilnya ada di `.local/backup`.
- Memasang dari nol: `setup.php`, `seed.php`, `language-id.php`, `localize-id.php`, `midtrans-install.php`, `midtrans-setup.php`, `tracking-page.php`, `promo-setup.php`, `account-setup.php`, `privacy-page.php`, lalu `info-pages.php`.

Jalankan skripnya dengan `C:\xampp\php\php.exe -c .local\php tools\<nama>.php`.

## Sebelum online

1. Ganti foto dokter, ibu hamil, migrain, apoteker, dan avatar. Semuanya potongan dari gambar desain, bukan aset berlisensi.
2. Ganti testimoni, rating 4.9/5, "2.400+ keluarga", dan "Trustpilot 4.8 (4506)" dengan data asli.
3. Ganti produk contoh. Merek dan klaimnya fiktif.
4. Isi kunci Production Midtrans dan atur ongkir asli. Saat ini ongkir rata Rp15.000, gratis mulai Rp300.000 (WooCommerce > Pengaturan > Pengiriman). Harga produk juga contoh.
5. Banner "Cashback" hanya teks; belum ada fungsi cashback.
6. Folder resep dilindungi `.htaccess` (Apache). Di Nginx, arahkan `MH_RX_DIR` di `wp-config.php` ke folder di luar web root.
7. Pasang pengirim email (SMTP). Di komputer ini email pesanan tidak terkirim, termasuk pemberitahuan ke pembeli.
   Tanpa email, "Lupa kata sandi" juga tidak berfungsi.
8. Isi Tampilan > Sesuaikan > Data apotek: nama badan usaha, email, telepon, alamat, nomor izin, jam buka, batas lapor, dan lama pengembalian dana. Minta orang yang paham hukum memeriksa Syarat dan Ketentuan, Pengembalian, dan Kebijakan Privasi.
9. Pasang pembatas percobaan login dan CAPTCHA untuk halaman masuk dan daftar.
10. Tandai obat yang wajib resep dan tahan checkout-nya sampai resep disetujui. Saat ini checkout belum memeriksa resep; apoteker harus mengeceknya sendiri sebelum mengirim.
