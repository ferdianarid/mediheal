<div align="center">

# 🌿 MediHeal

**Apotek online untuk keluarga: belanja obat, unggah resep, lacak pesanan, promo, dan cashback.**

Desain custom di atas WordPress, dengan Elementor untuk homepage dan WooCommerce untuk belanja.

![WordPress 7.2](https://img.shields.io/badge/WordPress-7.2-21759B?logo=wordpress&logoColor=white)
![WooCommerce 11.3](https://img.shields.io/badge/WooCommerce-11.3-96588A?logo=woocommerce&logoColor=white)
![Elementor 4.4](https://img.shields.io/badge/Elementor-4.4-92003B?logo=elementor&logoColor=white)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Bahasa Indonesia](https://img.shields.io/badge/Bahasa-Indonesia-0b6b4f)

![Tampilan homepage MediHeal di laptop dan HP](docs/preview/hero.jpg)

</div>

## ✨ Fitur utama

| | |
|---|---|
| 🛒 **Belanja** | Kartu produk dengan ubah jumlah langsung, filter promo dan harga, menu urutkan, wishlist yang ikut ke akun |
| 💬 **Chat apoteker** | Tombol chat di semua halaman, balasan muncul tanpa muat ulang, bisa melampirkan pesanan; dibalas dari menu Chat di admin |
| 💊 **Unggah resep** | Foto dari kamera atau galeri, diperiksa apoteker, statusnya bisa diikuti pembeli |
| 🏷️ **Promo** | Banner otomatis, **Diskon hari ini** dengan hitung mundur dari jadwal harga promo asli |
| 💸 **Cashback** | Persen per produk, terlihat di keranjang, cair sebagai voucher setelah pesanan selesai |
| 🎟️ **Voucher** | Kupon publik dan voucher cashback pribadi, dihitung potongannya untuk isi keranjang |
| 📦 **Lacak pesanan** | Status, kurir, dan nomor resi; aman tanpa membuka alamat dan isi pesanan |
| 🧾 **Nota** | Nota pembayaran siap cetak atau simpan PDF, dengan cap LUNAS, resi, dan cashback |
| 💳 **Pembayaran** | Midtrans (Sandbox atau Production) dan mode demo untuk mencoba alur bayar |
| 📰 **Blog** | Bacaan kesehatan dengan daftar isi, produk terkait, dan tombol tanya apoteker di tiap artikel |
| 📄 **Halaman informasi** | Bantuan yang bisa dicari, Kontak dengan kotak masuk admin, Pengembalian, Syarat, dan Privasi yang mudah dibaca |
| 📱 **Ramah HP** | Diuji di lebar 320 sampai 1440 px, target sentuh minimal 44 px |

## 🖼️ Cuplikan

<table>
<tr>
<td width="50%"><img src="docs/preview/promo.jpg" alt="Halaman Promo dengan banner dan hitung mundur"><br><sub><b>Promo</b>: banner, diskon hari ini, dan cashback</sub></td>
<td width="50%"><img src="docs/preview/diskon-hari-ini.jpg" alt="Bagian Diskon hari ini di homepage"><br><sub><b>Homepage</b>: diskon hari ini dengan hitung mundur</sub></td>
</tr>
<tr>
<td><img src="docs/preview/belanja.jpg" alt="Halaman Belanja dengan filter dan urutan"><br><sub><b>Belanja</b>: kategori, filter, dan menu urutkan</sub></td>
<td><img src="docs/preview/voucher.jpg" alt="Halaman Voucher"><br><sub><b>Voucher</b>: kupon yang bisa langsung dipakai</sub></td>
</tr>
</table>

![Tampilan HP: homepage, Promo, dan Bantuan](docs/preview/hp.jpg)

Gambar di atas dibuat ulang dengan `node tools/assets/readme-shots.mjs` saat situs lokal menyala. Gambar diambil sebagai pengunjung tanpa akun.

## 🚀 Menjalankan di komputer ini

```powershell
powershell -ExecutionPolicy Bypass -File scripts\start.ps1
powershell -ExecutionPolicy Bypass -File scripts\stop.ps1
```

Situs lokal ada di http://localhost:8090, dan login admin tersimpan di `.local/admin-login.txt`. Skrip ini memakai Apache, PHP, dan MariaDB dari `C:\xampp`, tetapi dengan konfigurasi dan database sendiri di `.local` (port 8090 dan 3311).

### Tautan uji coba online

```powershell
powershell -ExecutionPolicy Bypass -File scripts\online.ps1
powershell -ExecutionPolicy Bypass -File scripts\online-stop.ps1
```

Perintah ini membuka toko lewat alamat acak `*.trycloudflare.com`:

- Tautan hidup selama komputer menyala. Saat laptop tidur atau mati, tautannya mati.
- Alamatnya berubah setiap kali dinyalakan. Alamat yang sedang aktif tercatat di `.local/online/alamat.txt`.
- Tautan ini memakai server terpisah di port 8091. Halaman admin dan akun pengelola ditolak di sana. Aturannya ada di `scripts/online/`.
- Perlu `cloudflared.exe` di `.local/online`.
- Pembayarannya demo, jadi tautan ini bukan untuk berjualan sungguhan.

## 🛠️ Mengubah isi

| Yang diubah | Tempatnya |
|---|---|
| Homepage | Laman > Beranda > Sunting dengan Elementor. Widget ada di grup "MediHeal" |
| Warna global | Editor Elementor > Site Settings > Global Colors |
| "Promo terbaik hari ini" | Produk, klik bintang |
| "Diskon hari ini" dan hitung mundurnya | Produk > Harga promo > Jadwal |
| Label "Hemat Rp…" | Isi harga promo di produk |
| Cashback | Produk > tab Umum > Cashback (%) dan Cashback sampai |
| Voucher di halaman Voucher | Pemasaran > Kupon > centang "Tampilkan di halaman Voucher" |
| "60 tablet" | Produk > tab Umum > Isi kemasan |
| Gambar kategori | Produk > Kategori |
| Kota, telepon, alamat, nomor izin, jam buka | Tampilan > Sesuaikan > Data apotek |
| Artikel blog | Pos > Tambah. Gambar andalan menjadi sampul, ringkasan tampil di bawah judul, judul H2 menjadi daftar isi, kotak "Produk terkait" berisi ID produk |
| Resep masuk | Menu Resep |
| Pesan dari pembeli | Menu Chat (percakapan langsung) dan menu Pesan masuk (formulir Kontak) |

## 🏷️ Promo, voucher, dan cashback

**`/promo/`** dibangun otomatis dari data toko (`mediheal-core/includes/deals.php`). Isinya:

- Banner diskon, cashback, dan voucher.
- **Diskon hari ini**: produk diskon yang paling cepat berakhir. Hitung mundurnya diambil dari jadwal harga promo, jadi tidak pernah palsu.
- **Cashback**: produk yang memberi cashback.

Bagian Diskon hari ini juga ada di homepage sebagai widget **Diskon hari ini**. Produk diskon tanpa jadwal tampil tanpa hitung mundur bila tidak ada yang berjadwal. Setelah jadwal contoh habis, buat jadwal baru di admin.

**Cashback** diisi per produk. Alurnya:

1. Nilainya dihitung dari harga yang dibayar (setelah kupon) dan terlihat di keranjang serta checkout.
2. Nilai itu dicatat di pesanan.
3. Begitu status pesanan menjadi **Selesai**, pembeli mendapat voucher sekali pakai yang berlaku 30 hari. Voucher terikat ke email pembeli dan muncul di halaman Voucher, detail pesanan, serta email.
4. Jika pesanan dibatalkan atau dikembalikan penuh, voucher yang belum dipakai ditarik.

**`/voucher/`** (`includes/promo.php`) menampilkan kupon yang dicentang **Tampilkan di halaman Voucher**, ditambah voucher cashback milik pembeli yang sedang masuk. Potongannya dihitung untuk isi keranjang saat itu. Kupon yang kedaluwarsa atau habis kuotanya hilang sendiri. Kupon contoh: `SEHAT10`, `HEMAT25`, `ONGKIRGRATIS`.

Tanggal kedaluwarsa kupon WooCommerce berlaku sejak pukul 00.00, jadi kupon terakhir bisa dipakai sehari sebelumnya.

## 💳 Pembayaran

Checkout menampilkan **Pembayaran online (demo)**, yaitu simulasi tanpa akun dan tanpa uang. Mode demo hanya hidup di alamat lokal dan mati sendiri setelah kunci Midtrans diisi.

Memakai Midtrans Sandbox (mode uji resmi):

1. Daftar di https://dashboard.midtrans.com, lalu pilih lingkungan **Sandbox**.
2. Buka Settings > Access Keys, lalu salin **Client Key** dan **Server Key**.
3. Tempel di WooCommerce > Pengaturan > Pembayaran > Midtrans, lalu simpan. Biarkan Environment tetap **Sandbox**.
4. Belanja seperti biasa dan selesaikan pembayaran di https://simulator.sandbox.midtrans.com.

Di localhost, pemberitahuan dari Midtrans tidak bisa masuk. Status diperiksa saat halaman pesanan dibuka, atau lewat aksi "Cek status pembayaran di Midtrans" di halaman pesanan admin. Setelah situs online, isi Notification URL di dashboard Midtrans dengan `https://DOMAIN-ANDA/?wc-api=WC_Gateway_Midtrans`.

## 📦 Akun dan lacak pesanan

Pembeli masuk atau mendaftar di `/my-account/` dengan kata sandi buatan sendiri, jadi tidak bergantung pada email.

- **Wajib akun:** memesan harus memakai akun, dan pembeli baru bisa membuatnya langsung di checkout. Untuk membolehkan pesan tanpa akun, nyalakan pilihannya di WooCommerce > Pengaturan > Akun & Privasi.
- **Lacak pesanan:** pembeli membuka `/lacak-pesanan/`, lalu mengisi nomor pesanan dan email.
- **Nota:** setelah pesanan dibayar, tombol **Nota** muncul di daftar pesanan, detail pesanan, dan halaman Terima kasih. Alamatnya `/nota/{nomor}/`, hanya bisa dibuka pemilik pesanan dan admin. Admin mencetaknya lewat tombol **Cetak nota** di halaman pesanan. Pesanan yang belum dibayar menjadi **Tagihan**. Nota mengambil nama usaha, alamat, telepon, email, dan nomor izin dari **Tampilan > Sesuaikan > Data apotek**.
  - Pesanan milik akun meminta login dulu.
  - Nama produk dan alamat sengaja tidak ditampilkan.
  - Percobaan dibatasi 15 kali per 15 menit per alamat IP.
- **Dari admin:**
  1. Buka WooCommerce > Pesanan, lalu pilih pesanannya.
  2. Isi **Kurir** dan **Nomor resi**, ubah status menjadi **Dikirim**, lalu klik Perbarui.
  3. Setelah paket sampai, ubah status menjadi **Selesai**.

  Posisi paket tidak diambil otomatis dari kurir. Pembeli mengeceknya sendiri di situs kurir dengan nomor resi.

## 🧭 Peta kode

| Bagian | Berkas | Catatan |
|---|---|---|
| Header, footer, gaya toko | `themes/mediheal/` | Child theme Hello Elementor. Gulir halus ada di akhir `assets/theme.js` (ubah `SPEED`) |
| Widget homepage | `mediheal-core/widgets/` | Hero, Kategori, Produk, Diskon hari ini, Promo, Testimoni |
| Kartu produk | `includes/products.php` | `mh_product_card()` dipakai di semua halaman |
| Belanja | `includes/shop.php` | Filter, menu urutkan, dan rentang harga (`mh_price_ranges`) |
| Halaman produk | `includes/product-page.php`, `woocommerce/single-product/` | Atribut yang dicentang "Terlihat di halaman produk" tampil di "Informasi produk" |
| Keranjang | `includes/cart.php`, `woocommerce/cart/` | Batas gratis ongkir dibaca dari pengaturan Pengiriman |
| Checkout | `includes/checkout.php`, `woocommerce/checkout/` | Nama satu kolom. Setelah memperbarui WooCommerce, cek templat usang di WooCommerce > Status |
| Setelah pesanan | `includes/tracking.php`, `woocommerce/order/` | Judul mengikuti status (`mh_thanks_head()`) |
| Akun | `includes/account-pages.php`, `woocommerce/myaccount/` | Alamat memakai `mh_shape_address()` yang sama dengan checkout |
| Promo dan cashback | `includes/deals.php` | Masa berlaku voucher: `MH_CASHBACK_DAYS` |
| Voucher | `includes/promo.php` | Tombol "Pakai kupon" dan kupon tersimpan |
| Wishlist | `includes/wishlist.php` | Tamu di browser; pembeli masuk juga di akun (`_mh_wishlist`) |
| Unggah resep | `includes/prescription.php`, `assets/upload.js` | Batas berkas: `MH_RX_FILES`, `MH_RX_MAX`. Siapkan `post_max_size` minimal 48 MB |
| Lacak pesanan | `includes/tracking.php`, `woocommerce/order/form-tracking.php` | Situs lacak tiap kurir: `mh_courier_url()` |
| Nota | `includes/receipt.php` | Halaman berdiri sendiri, gaya cetak A4 di dalam berkas |
| Halaman 404 dan pencarian kosong | `404.php`, `woocommerce/loop/no-products-found.php`, `includes/not-found.php` | Tebakan ejaan dari nama produk: `mh_spell_guess()` |
| Chat apoteker | `includes/chat.php`, `assets/chat.js`, `assets/chat-admin.js` | Tabel `mh_chat`. Batas: `MH_CHAT_MAX`, `MH_CHAT_BURST` (pesan per 10 menit). Tidak tampil di checkout |
| Blog | `includes/blog.php`, tema: `home.php`, `archive.php`, `single.php`, `template-parts/blog-list.php` | Halaman daftar = Pengaturan > Membaca > Halaman pos (`/blog/`) |
| Kontak | `includes/contact.php`, `includes/info.php` | Maksimal 5 pesan per jam per IP. `/kontak/?topik=order&pesanan=123` mengisi formulir |
| Bantuan | `includes/faq.php` | Topik = judul H2, pertanyaan = blok Details. `/bantuan/?q=resep` membuka pencarian |
| Pengembalian | `includes/returns.php` | Ringkasan dan pesanan yang masih bisa dilaporkan |
| Syarat dan Privasi | `includes/policy.php` | Nomor bagian, ringkasan, kartu, kotak catatan, dan halaman terkait |

Semua berkas `includes/` dan `widgets/` ada di `site/wp-content/plugins/mediheal-core/`. Semua berkas `woocommerce/` ada di `site/wp-content/themes/mediheal/`.

<details>
<summary><b>Halaman informasi</b></summary>

Kontak, Bantuan, Pengembalian, Syarat dan Ketentuan, serta Kebijakan Privasi adalah halaman WordPress biasa, jadi isinya diubah di Laman. Kontak, jam buka, batas lapor, dan lama pengembalian dana diisi sekali di Tampilan > Sesuaikan > Data apotek. Ongkir dan batas waktu bayar mengikuti pengaturan WooCommerce. Persetujuan syarat di checkout bisa dimatikan di WooCommerce > Pengaturan > Tingkat Lanjut, dengan mengosongkan halaman syarat.

- **Syarat:** ringkasan "Ringkasnya" di atas, nomor bagian, daftar larangan bertanda silang, dan kotak catatan untuk PIN/OTP serta nomor darurat 119.
- **Privasi:**
  - Dibuka dengan "Janji kami".
  - Penerima data, lama penyimpanan, dan hak pengguna tampil sebagai kartu.
  - Tabel diberi label di HP.
  - Tombol "Atur data Anda" membuka topik pesan "Data pribadi" di halaman Kontak.
- **Semua halaman kebijakan:** kartu "Halaman terkait" di akhir. Di HP ada tombol mengambang yang menyebut bagian yang sedang dibaca.
- **Pengembalian:** ringkasan batas lapor, ongkir balik, dan waktu dana kembali. Pembeli yang sudah masuk juga melihat pesanan selesainya yang masih dalam batas lapor.
- **Kontak:** email pemberitahuan ke apotek hanya terkirim setelah SMTP dipasang.

</details>

<details>
<summary><b>Bahasa, cadangan, dan pemasangan dari nol</b></summary>

- **Bahasa:** teks tombol dan label diubah di `tools/translations-id.php`, lalu jalankan `tools/localize-id.php`.
- **Cadangan database:** `tools/backup-db.php`. Hasilnya ada di `.local/backup`.
- **Pemasangan dari nol:** jalankan skrip berikut berurutan: `setup.php`, `seed.php`, `language-id.php`, `localize-id.php`, `midtrans-install.php`, `midtrans-setup.php`, `tracking-page.php`, `promo-setup.php` (tambah argumen `contoh` untuk diskon dan cashback contoh), `account-setup.php`, `privacy-page.php`, `info-pages.php`, lalu `blog-setup.php` (jalankan `node tools/assets/blog-covers.mjs` dulu untuk sampulnya).
- **Uji 404:** `node tools/assets/nf-uji.mjs` (tanpa akun uji).
- **Uji nota:** `tools/account-fixtures.php 2`, lalu `tools/admin-kuki.php`, buat `.local/uji-nota.json` berisi `paid`, `unpaid`, dan `other` (nomor pesanan), lalu `node tools/assets/nota-uji.mjs`. Bersihkan seperti uji chat.
- **Uji chat:** `tools/account-fixtures.php 2`, lalu `tools/admin-kuki.php`, lalu `node tools/assets/chat-uji.mjs`. Setelah selesai, jalankan `tools/admin-kuki.php hapus` dan `tools/clean-tests.php`.
- **Data akun contoh:** `tools/account-fixtures.php 8`. Hapus lagi dengan `tools/clean-tests.php`, yang juga menghapus voucher cashback uji.

Jalankan skripnya dengan `C:\xampp\php\php.exe -c .local\php tools\<nama>.php`.

</details>

## 📁 Isi repositori

Repositori ini hanya memuat kode buatan sendiri: theme `mediheal`, plugin `mediheal-core`, serta folder `tools`, `scripts`, dan `docs`. Yang sengaja tidak ikut:

- **`.local`:** kata sandi, konfigurasi server lokal, database, dan cadangannya.
- **`site/wp-config.php`**, unggahan, dan berkas resep.
- **WordPress, plugin, dan theme pihak lain.** Pasang sendiri dengan versi ini: WordPress 7.2, WooCommerce 11.3.2, Elementor 4.4.3, Midtrans WooCommerce 2.32.4, dan Hello Elementor 3.5.2.

Isi halaman, produk, pesanan, dan pengaturan tersimpan di database, jadi mengubahnya lewat admin tidak mengubah repositori ini. Saat pindah ke hosting, database dan folder `site/wp-content/uploads` dipindahkan terpisah.

## ✅ Sebelum online

1. Ganti foto dokter, ibu hamil, migrain, apoteker, dan avatar. Semuanya potongan dari gambar desain, bukan aset berlisensi.
2. Ganti testimoni, rating 4,9/5, "2.400+ keluarga", dan "Trustpilot 4.8 (4506)" dengan data asli.
3. Ganti produk contoh, karena merek dan klaimnya fiktif. Minta apoteker memeriksa isi artikel blog. Atur ulang jadwal diskon dan cashback contoh.
4. Isi kunci Production Midtrans dan atur ongkir asli. Saat ini ongkir rata Rp15.000, gratis mulai Rp300.000 (WooCommerce > Pengaturan > Pengiriman).
5. Folder resep dilindungi `.htaccess` (Apache). Di Nginx, arahkan `MH_RX_DIR` di `wp-config.php` ke folder di luar web root.
6. Pasang pengirim email (SMTP). Tanpa SMTP, email pesanan, email voucher cashback, dan "Lupa kata sandi" tidak terkirim.
7. Isi Tampilan > Sesuaikan > Data apotek: nama badan usaha, email, telepon, alamat, nomor izin, jam buka, batas lapor, dan lama pengembalian dana. Minta orang yang paham hukum memeriksa Syarat dan Ketentuan, Pengembalian, dan Kebijakan Privasi.
8. Pasang pembatas percobaan login dan CAPTCHA untuk halaman masuk dan daftar.
9. Tandai obat yang wajib resep, dan tahan checkout-nya sampai resep disetujui. Saat ini checkout belum memeriksa resep, jadi apoteker harus mengeceknya sendiri sebelum mengirim. Jangan beri diskon kilat atau cashback untuk obat keras.
