# Catatan Perubahan

Semua perubahan penting pada proyek ini dicatat di berkas ini.

Formatnya mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/), dan
penomoran versinya mengikuti [Semantic Versioning](https://semver.org/lang/id/).

---

## [Belum dirilis]

Belum ada perubahan setelah 1.0.0.

Rencana perbaikan berikutnya diambil dari daftar _Batasan yang diketahui_ pada
[SECURITY.md](SECURITY.md), dengan urutan prioritas:

- pembatasan laju login dan penguncian akun setelah beberapa kali gagal;
- kedaluwarsa sesi otomatis (kunci sesi `login_at` sudah diisi tetapi belum dibaca);
- pemaksaan HTTPS beserta kepala HSTS;
- penghapusan gambar produk lama saat gambar diganti;
- pemindahan blok `<script>` sebaris ke berkas terpisah, sebagai prasyarat
  Content-Security-Policy;
- penambahan `fileinfo` ke daftar ekstensi wajib di `uji-koneksi.php`.

---

## [1.0.0] - 2026-08-21

Rilis pertama. Versi inilah yang diajukan sebagai bukti karya uji kompetensi LSP,
mencakup unit **TIK.PR08.007.01** (program basis data MySQL/PostgreSQL) dan
**TIK.PR08.009.01** (aplikasi web berbasis PHP).

Isi rilis ini tidak akan diubah lagi, karena merupakan kode yang dinilai asesor.
Perbaikan apa pun masuk ke versi sesudahnya.

### Ditambahkan

**Basis data**

- Skema 6 tabel InnoDB di `database/pos_mysql.sql`: `users`, `kategori`, `produk`,
  `transaksi`, `detail_transaksi`, `stok_log`.
- _Foreign key_ dengan perilaku yang dipilih sengaja per relasi: `SET NULL` untuk
  kategori produk, `RESTRICT` untuk pengguna dan produk yang sudah pernah terjual,
  `CASCADE` untuk detail terhadap induk transaksinya.
- _Constraint_ `CHECK` untuk stok tidak boleh negatif, harga tidak boleh negatif,
  dan qty pada detail transaksi harus lebih dari nol.
- Seluruh tabel memakai collation `utf8mb4_unicode_ci`, bukan
  `utf8mb4_0900_ai_ci`, supaya berkas SQL yang sama tetap bisa diimpor di MariaDB.
- Data contoh di `database/seed.sql`: 2 pengguna, 5 kategori, 22 produk, dan 22
  baris riwayat stok. Salah satu produk sengaja dibuat di bawah stok minimum agar
  peringatan stok menipis bisa ditunjukkan tanpa mengubah data.

**Aplikasi kasir**

- Layar transaksi dengan pencarian produk, dukungan pemindai kode barang, dan papan
  tombol angka untuk layar sentuh.
- Keranjang berbasis sesi: qty digabung alih-alih membuat baris ganda, dan stok
  diperiksa ulang setiap halaman pembayaran dibuka.
- Diskon nominal, tiga metode bayar (_cash_, QRIS, debit), serta perhitungan
  kembalian langsung di layar sebelum tombol simpan aktif.
- Struk siap cetak untuk printer termal 58/80 mm memakai `@media print` dan
  `@page { size: 80mm auto }`.
- Riwayat transaksi dengan penyaring tanggal dan nomor invoice, plus ekspor CSV.
  Kasir hanya bisa melihat transaksinya sendiri, walaupun _querystring_-nya diubah.

**Aplikasi administrator**

- Dasbor: penjualan hari ini dan bulan ini, grafik tren 7 hari, produk terlaris, dan
  peringatan stok menipis.
- CRUD produk beserta unggah gambar dan pencatatan otomatis setiap pergerakan stok.
- CRUD kategori dengan penjagaan relasi agar kategori yang masih dipakai tidak
  merusak data produk.
- Manajemen pengguna: peran, status aktif, dan penggantian password.
- Laporan penjualan: ringkasan, tren harian, produk terlaris, kinerja per kasir, dan
  rekap metode bayar - bisa dicetak maupun diekspor ke CSV.
- Halaman diagnostik `uji-koneksi.php` yang menampilkan versi server, daftar tabel
  beserta jumlah barisnya, dan hasil uji _prepared statement_.

**Struktur kode**

- 5 kelas di `classes/`: `Database` (pembungkus PDO, pola _singleton_), `Auth`,
  `Cart`, `Produk`, dan `Transaksi`.
- 14 fungsi bantu di `includes/helpers.php`, termasuk `e()`, `rupiah()`,
  `csrf_field()`, `cek_csrf()`, dan `redirect()`.
- Titik masuk bersama `includes/bootstrap.php` yang mengatur sesi, konstanta toko,
  zona waktu `Asia/Jakarta`, dan pemuatan kelas.
- 2 _endpoint_ di `api/`: `laporan.php` mengembalikan JSON untuk grafik, dan
  `export-csv.php` menyajikan unduhan CSV.

**Keamanan**

- Semua query memakai _prepared statement_ dengan `ATTR_EMULATE_PREPARES => false`.
- Setiap keluaran HTML disaring lewat `e()`.
- Token CSRF pada setiap POST, dibandingkan memakai `hash_equals()`.
- Password disimpan dengan `password_hash()` bcrypt cost 12.
- `session_regenerate_id(true)` setelah login berhasil, cookie sesi `httponly` dan
  `samesite=Lax`.
- Enam berkas `.htaccess`: menutup akses langsung ke `config/`, `classes/`,
  `includes/`, dan `database/`; mematikan mesin PHP di folder unggahan; memasang
  kepala `X-Content-Type-Options`, `X-Frame-Options`, dan `Referrer-Policy`.
- Kredensial basis data dipisah ke `config/koneksi.local.php` yang masuk
  `.gitignore` sehingga tidak pernah ikut ter-_push_.

**Antarmuka**

- Tailwind CSS v4 dengan hasil kompilasi yang ikut di-_commit_
  (`assets/css/app.css`), sehingga tidak ada _build step_ di server.
- Mode gelap yang mengikuti preferensi sistem dan bisa diubah manual, diterapkan
  sebelum halaman dilukis agar tidak ada kedipan putih.
- Pustaka pihak ketiga di-_host_ sendiri, bukan lewat CDN, supaya aplikasi tetap
  jalan saat demo tanpa internet: Chart.js 4.4.3, jQuery 3.7.1, DataTables 2.0.8,
  serta font Geist dan Geist Mono.

**Dokumentasi**

- `README.md` lengkap dengan tangkapan layar aplikasi yang benar-benar berjalan,
  langkah pemasangan lokal, perbandingan hosting gratis, dan pemetaan langkah kerja
  uji kompetensi ke berkas yang membuktikannya.
- `SECURITY.md` berisi tabel ancaman/penanganan sekaligus daftar 16 batasan yang
  diketahui, ditulis apa adanya.
- `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md` (Contributor Covenant 2.1), `LICENSE`
  (MIT), dan `NOTICE.md` untuk atribusi karya pihak ketiga.
- Templat Issue dan _pull request_, serta alur kerja CI yang menjalankan `php -l`
  pada seluruh berkas PHP di tiga versi PHP.

### Catatan teknis yang layak disebut

- **Transaksi bersifat atomik.** Satu penjualan menyentuh empat tabel di dalam satu
  _database transaction_. Bila langkah mana pun gagal, `rollback()` membatalkan
  semuanya - termasuk pengurangan stok yang sudah berhasil dijalankan sebelumnya.
- **Pengurangan stok bebas _race condition_.** Stok tidak dibaca lalu ditulis ulang,
  melainkan dikurangi dalam satu perintah `UPDATE … WHERE id = :id AND stok >= :qty`,
  lalu `rowCount()` diperiksa. Dua kasir yang menekan Bayar pada saat bersamaan tidak
  mungkin membuat stok menjadi minus.
- **Nomor invoice berasal dari `lastInsertId()`,** bukan dari `MAX(id) + 1`, sehingga
  tidak mungkin bentrok walaupun ada dua transaksi serentak.

### Kompatibilitas

- Butuh PHP **8.1** atau lebih baru. Sintaks terbaru yang dipakai hanya tipe
  kembalian `never`; tidak ada fitur PHP 8.2 ke atas.
- Butuh MySQL **8.0** atau MariaDB **10.6** ke atas.
- Ekstensi PHP wajib: `pdo_mysql`, `mbstring`, `session`, `json`. Opsional: `gd` dan
  `intl`.
- Tidak butuh Composer, Node.js, npm, SSH, maupun cron.

---

[Belum dirilis]: https://github.com/alhifnywahid/minipos/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/alhifnywahid/minipos/releases/tag/v1.0.0
