<div align="center">
  <img src="assets/readme/hero.svg" alt="POS Kasir Mini - aplikasi kasir PHP dan MySQL untuk uji kompetensi LSP, oleh Alhifny Wahid NIM 202211420058" width="100%">
</div>

<p align="center">
  <a href="#lisensi"><img alt="Lisensi MIT" src="https://img.shields.io/badge/lisensi-MIT-E93954?style=flat-square"></a>
  <img alt="PHP 8.1 atau lebih baru" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="MySQL 8.0 atau MariaDB 10.6" src="https://img.shields.io/badge/MySQL-8.0%20%7C%20MariaDB%2010.6-00758F?style=flat-square&logo=mysql&logoColor=white">
  <img alt="Tanpa Composer dan tanpa npm" src="https://img.shields.io/badge/build%20step-tidak%20ada-1C8742?style=flat-square">
  <img alt="Versi 1.0.0" src="https://img.shields.io/badge/versi-1.0.0-717171?style=flat-square">
</p>

Aplikasi kasir (_point of sale_) berbasis web: melayani transaksi di depan pelanggan,
menjaga stok tetap akurat, dan menyusun laporan penjualan. Dibangun dengan **PHP
murni tanpa kerangka kerja** dan **MySQL/MariaDB** lewat PDO, sebagai bukti karya uji
kompetensi LSP untuk dua unit sekaligus.

Antarmukanya memakai Tailwind CSS yang sudah dikompilasi, jadi **tidak ada _build
step_ di server** - cukup unggah berkasnya, isi kredensial basis data, lalu jalan.

---

## Tampilan aplikasi

Semua gambar di bawah adalah tangkapan layar aplikasi yang benar-benar berjalan,
memakai data contoh dari `database/seed.sql`. Tidak ada mockup.

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-kasir.png" alt="Layar kasir: grid produk di kiri, keranjang dan papan tombol angka di kanan" width="100%">
      <p align="center"><b>Layar kasir</b><br><sub>Pencarian produk, keranjang, papan tombol angka</sub></p>
    </td>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-dasbor.png" alt="Dasbor administrator: kartu ringkasan penjualan, grafik tren 7 hari, produk terlaris, peringatan stok menipis" width="100%">
      <p align="center"><b>Dasbor administrator</b><br><sub>Ringkasan penjualan, grafik 7 hari, stok menipis</sub></p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-laporan.png" alt="Halaman laporan penjualan dengan ringkasan, tren harian, produk terlaris, dan rekap metode bayar" width="100%">
      <p align="center"><b>Laporan penjualan</b><br><sub>Ringkasan, tren harian, terlaris, rekap kasir</sub></p>
    </td>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-produk.png" alt="Halaman kelola produk dengan tabel produk, penyaring, dan tombol tambah produk" width="100%">
      <p align="center"><b>Kelola produk</b><br><sub>CRUD produk, unggah gambar, jejak stok</sub></p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-riwayat.png" alt="Halaman riwayat transaksi dengan penyaring tanggal dan tombol ekspor CSV" width="100%">
      <p align="center"><b>Riwayat transaksi</b><br><sub>Penyaring tanggal dan invoice, ekspor CSV</sub></p>
    </td>
    <td width="50%" valign="top">
      <img src="assets/readme/tangkap-uji-koneksi.png" alt="Halaman uji koneksi menampilkan versi server, daftar tabel beserta jumlah baris, dan hasil uji prepared statement" width="100%">
      <p align="center"><b>Uji konektifitas basis data</b><br><sub>Bukti langsung untuk TIK.PR08.007.01</sub></p>
    </td>
  </tr>
</table>

---

## Unit kompetensi yang dicakup

| Kode Unit       | Judul Unit                                           | Bukti utama                                                         |
| --------------- | ---------------------------------------------------- | ------------------------------------------------------------------- |
| TIK.PR08.007.01 | Membuat Program Basis Data Berbasis MySQL/PostgreSQL | `database/pos_mysql.sql`, `classes/Database.php`, `uji-koneksi.php` |
| TIK.PR08.009.01 | Membuat Program Aplikasi Web Berbasis PHP            | 28 berkas PHP di `classes/`, `kasir/`, `admin/`, `api/`             |

Pemetaan lengkap setiap langkah kerja ke berkas yang membuktikannya ada di bagian
[Titik-titik penilaian](#titik-titik-penilaian).

---

## Daftar isi

- [Fitur](#fitur)
- [Tiga bagian yang paling layak diperiksa](#tiga-bagian-yang-paling-layak-diperiksa)
- [Kebutuhan sistem](#kebutuhan-sistem)
- [Pemasangan lokal](#pemasangan-lokal)
- [Struktur berkas](#struktur-berkas)
- [Deploy ke hosting gratis](#deploy-ke-hosting-gratis)
- [Akun bawaan](#akun-bawaan)
- [Keamanan](#keamanan)
- [Titik-titik penilaian](#titik-titik-penilaian)
- [Dokumen pendukung](#dokumen-pendukung)
- [Lisensi](#lisensi)

---

## Fitur

### Kasir

- **Pencarian produk dan pemindaian kode barang** - kolom pencarian menerima nama
  maupun kode produk, dan bisa langsung dipakai dengan _barcode scanner_ karena
  pemindai bekerja seperti papan tuts.
- **Keranjang berbasis `$_SESSION`** - qty digabung alih-alih membuat baris ganda,
  dan stok diperiksa ulang setiap kali halaman pembayaran dibuka.
- **Diskon nominal dan tiga metode bayar** - _cash_, QRIS, dan debit. Kembalian
  dihitung langsung di layar, dan tombol simpan baru aktif setelah uang yang
  dibayarkan mencukupi.
- **Struk siap cetak** untuk printer termal 58 mm dan 80 mm, memakai `@media print`
  dan `@page { size: 80mm auto }`.
- **Riwayat transaksi** dengan penyaring tanggal dan nomor invoice, plus ekspor CSV.
  Kasir hanya bisa melihat transaksinya sendiri, walaupun _querystring_-nya diubah
  manual.

### Administrator

- **Dasbor** - penjualan hari ini dan bulan ini, grafik tren 7 hari (Chart.js dari
  _endpoint_ JSON), produk terlaris, dan peringatan stok menipis.
- **Kelola produk** - CRUD lengkap dengan unggah gambar. Setiap perubahan stok
  otomatis tercatat di `stok_log` beserta alasannya.
- **Kelola kategori** - CRUD dengan penjagaan relasi: kategori yang dihapus tidak
  menghilangkan produknya, hanya melepas kaitannya.
- **Kelola pengguna** - peran, status aktif, dan penggantian password.
- **Laporan penjualan** - ringkasan, tren harian, produk terlaris, kinerja per kasir,
  dan rekap metode bayar. Bisa dicetak maupun diekspor ke CSV.
- **Halaman diagnostik `uji-koneksi.php`** - menampilkan versi server, daftar tabel
  beserta jumlah barisnya, dan hasil uji _prepared statement_.

---

## Tiga bagian yang paling layak diperiksa

Kalau waktu untuk meninjau kode terbatas, tiga bagian inilah yang paling menentukan
benar-tidaknya aplikasi kasir.

### 1. Satu penjualan bersifat atomik

`classes/Transaksi.php` - satu penjualan menyentuh empat tabel: `transaksi`,
`detail_transaksi`, `produk`, dan `stok_log`. Semuanya dijalankan di dalam satu
_database transaction_. Bila langkah mana pun gagal, `rollback()` membatalkan
seluruhnya - termasuk pengurangan stok yang sudah berhasil dijalankan sebelumnya.

Tidak mungkin ada transaksi yang tercatat separuh: stok berkurang tanpa nota, atau
nota tercetak tanpa stok berkurang.

### 2. Pengurangan stok bebas _race condition_

Stok tidak dibaca lalu ditulis ulang. Pengurangannya dilakukan dalam satu perintah,
dengan syarat stok ikut diperiksa di dalam `WHERE`:

```sql
UPDATE produk SET stok = stok - :kurang WHERE id = :id AND stok >= :syarat_qty
```

Lalu `rowCount()` diperiksa. Bila hasilnya bukan 1, artinya stok sudah direbut proses
lain di antara pemeriksaan dan pengurangan, dan seluruh transaksi dibatalkan.

Dua kasir yang menekan tombol Bayar pada saat yang sama untuk barang terakhir tidak
mungkin membuat stok menjadi minus. Sebagai jaring pengaman kedua, basis datanya
sendiri memasang `CHECK (stok >= 0)`.

### 3. Nomor invoice dari `lastInsertId()`, bukan `MAX(id) + 1`

Nomor invoice berformat `INV-YYYYMMDD-NNNN`. Baris header disimpan lebih dulu dengan
nomor sementara, lalu diperbarui memakai id asli hasil `AUTO_INCREMENT`. Urutannya
memang terbalik dari yang intuitif, dan itu disengaja: kolom `no_invoice` bertipe
`VARCHAR(30) NOT NULL UNIQUE`, jadi nomornya harus sudah ada saat INSERT, sementara
id-nya baru diketahui setelah INSERT.

`MAX(id) + 1` akan menghasilkan nomor bentrok begitu ada dua transaksi serentak.
`lastInsertId()` tidak, karena nilainya khusus per sambungan.

Ketiga hal di atas diuji tersendiri dan hasilnya dicatat pada laporan pengujian yang
menyertai berkas uji kompetensi. Ringkasannya ada di bagian
[Dokumen pendukung](#dokumen-pendukung).

---

## Kebutuhan sistem

| Kebutuhan    | Versi minimum                              | Catatan                                                                        |
| ------------ | ------------------------------------------ | ------------------------------------------------------------------------------ |
| PHP          | **8.1**                                    | Dikembangkan di 8.5. Sintaks terbaru yang dipakai hanya tipe kembalian `never` |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `session`, `json` | Wajib                                                                          |
| Ekstensi PHP | `fileinfo`                                 | Wajib bila unggah gambar produk dipakai                                        |
| Ekstensi PHP | `gd`, `intl`                               | Opsional                                                                       |
| MySQL        | **8.0**                                    | Atau MariaDB 10.6 ke atas                                                      |
| Server web   | Apache atau LiteSpeed                      | Atau `php -S` saat pengembangan                                                |

**Tidak butuh:** Composer, Node.js, npm, SSH, cron, maupun _build step_ apa pun.

Kompatibilitas MariaDB dijaga sengaja: seluruh tabel memakai collation
`utf8mb4_unicode_ci`, bukan `utf8mb4_0900_ai_ci` yang hanya ada di MySQL 8. Alasannya
ditulis langsung sebagai komentar di `database/pos_mysql.sql`.

> **Catatan soal Nginx.** Perlindungan folder kode mengandalkan `.htaccess`, yang
> hanya dibaca Apache dan LiteSpeed. Bila di-_deploy_ ke Nginx, aturan `location`
> setara harus ditulis sendiri, atau folder `config/`, `classes/`, `includes/`, dan
> `database/` akan terbuka lewat URL. Rinciannya di [SECURITY.md](SECURITY.md).

---

## Pemasangan lokal

### 1. Siapkan basis data

```bash
mysql -u root -p -e "CREATE DATABASE pos_kasir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p pos_kasir < database/pos_mysql.sql
mysql -u root -p pos_kasir < database/seed.sql
```

Berkas `pos_mysql.sql` membuat 6 tabel, dan `seed.sql` mengisinya dengan 2 pengguna,
5 kategori, 22 produk, serta 22 baris riwayat stok.

### 2. Buat pengguna basis data khusus

Jangan memakai `root`. Haknya sengaja dibatasi empat perintah saja, persis seperti
pengguna basis data yang diberikan panel hosting:

```sql
CREATE USER 'pos_user'@'localhost' IDENTIFIED BY 'ganti-password-ini';
GRANT SELECT, INSERT, UPDATE, DELETE ON pos_kasir.* TO 'pos_user'@'localhost';
FLUSH PRIVILEGES;
```

Tanpa `DROP`, `ALTER`, maupun `GRANT` - aplikasi memang tidak membutuhkannya, dan
membatasinya berarti celah SQL injection sekalipun tidak bisa menghapus tabel.

### 3. Isi kredensial

```bash
cp config/koneksi.local.contoh.php config/koneksi.local.php
```

Lalu sunting isinya:

```php
return [
    'host'     => '127.0.0.1',   // bukan 'localhost' - lihat catatan di bawah
    'database' => 'pos_kasir',
    'username' => 'pos_user',
    'password' => 'ganti-password-ini',
    'port'     => 3306,
];
```

> Di Linux, `localhost` memaksa PDO lewat _unix socket_ dan sering memunculkan galat
> yang membingungkan. Pakai `127.0.0.1` supaya sambungannya lewat TCP.

Berkas `config/koneksi.local.php` sudah masuk `.gitignore` dan tidak akan pernah ikut
ter-_push_.

### 4. Jalankan

```bash
php -S localhost:8000
```

Buka <http://localhost:8000>. Untuk memastikan basis datanya benar-benar tersambung,
buka `/uji-koneksi.php` lebih dulu - halaman itu menampilkan versi server, daftar
tabel beserta jumlah barisnya, dan hasil uji _prepared statement_.

---

## Struktur berkas

Repositori ini adalah akar aplikasi. Isinya langsung diunggah ke `htdocs` atau
`public_html` di hosting.

```
.
├── .htaccess               aturan Apache: tutup folder kode, kepala keamanan
├── index.php               pengalih ke dasbor atau halaman masuk
├── login.php               halaman masuk
├── logout.php
├── uji-koneksi.php         halaman diagnostik konektifitas basis data
│
├── config/
│   ├── koneksi.php                  membaca kredensial, membuat objek PDO
│   ├── koneksi.local.contoh.php     contoh - salin lalu isi
│   └── koneksi.local.php            kredensial asli (TIDAK masuk Git)
│
├── classes/                penerapan konsep kelas dan fungsi
│   ├── Database.php        pembungkus PDO, pola singleton (11 metode)
│   ├── Auth.php            login, logout, penjagaan peran
│   ├── Cart.php            keranjang di dalam $_SESSION
│   ├── Produk.php          produk, kategori, pencatatan stok
│   └── Transaksi.php       penyimpanan transaksi + seluruh query laporan
│
├── includes/
│   ├── bootstrap.php       titik masuk bersama: sesi, konstanta, objek global
│   ├── helpers.php         14 fungsi bantu: e(), rupiah(), csrf_field(), dsb.
│   ├── header.php          rangka halaman: sidebar, topbar, pesan kilat
│   └── footer.php          skrip: jQuery, DataTables, Chart.js
│
├── kasir/
│   ├── index.php           layar transaksi
│   ├── aksi-cart.php       pengendali keranjang (POST saja, lalu redirect)
│   ├── bayar.php           layar pembayaran
│   ├── struk.php           struk siap cetak
│   └── riwayat.php         riwayat transaksi
│
├── admin/
│   ├── index.php           dasbor
│   ├── produk.php          CRUD produk
│   ├── kategori.php        CRUD kategori
│   ├── user.php            manajemen pengguna
│   └── laporan.php         laporan penjualan
│
├── api/
│   ├── laporan.php         endpoint JSON untuk grafik
│   └── export-csv.php      unduhan CSV
│
├── database/
│   ├── pos_mysql.sql       struktur 6 tabel
│   └── seed.sql            data contoh
│
└── assets/
    ├── css/app.css         hasil kompilasi Tailwind (ikut di-commit)
    ├── src/app.css         sumber Tailwind + token desain
    ├── img/produk/         unggahan gambar produk
    ├── readme/             tangkapan layar dan hero untuk README ini
    └── vendor/             Chart.js, jQuery, DataTables, font Geist
```

Folder `config/`, `classes/`, `includes/`, dan `database/` masing-masing punya
`.htaccess` sendiri yang menolak akses lewat URL. Berkas di dalamnya hanya boleh
dipanggil lewat `require` dari PHP.

---

## Deploy ke hosting gratis

Aplikasi ini tidak butuh Composer, npm, SSH, maupun cron, jadi cocok untuk hosting
gratis yang paling terbatas sekalipun. **Vercel dan Cloudflare Pages tidak bisa
dipakai** karena keduanya tidak menjalankan PHP.

| Penyedia                         | PHP        | Basis data               | Cara unggah           | Catatan                                          |
| -------------------------------- | ---------- | ------------------------ | --------------------- | ------------------------------------------------ |
| **InfinityFree** _(rekomendasi)_ | 8.3        | MySQL 8.0 / MariaDB 11.4 | File Manager atau FTP | 5 GB, SSL gratis, tanpa iklan, tanpa kedaluwarsa |
| Byet.host                        | 8.x        | MySQL                    | FTP                   | Penyedia yang sama dengan InfinityFree           |
| GoogieHost                       | sampai 8.5 | 2 basis data MySQL       | DirectAdmin           | 1 GB, ada Cloudflare CDN                         |
| Koyeb                            | native     | PostgreSQL               | `git push`            | Perlu penyesuaian ke PostgreSQL                  |

> **Hindari AwardSpace** untuk proyek ini: PHP-nya masih 7.x, sedangkan kode ini
> memakai sintaks PHP 8.

### Langkah deploy ke InfinityFree, sekitar 15 menit

1. Daftar akun, lalu buat subdomain gratis (misalnya `poskasir.rf.gd`).
2. Di panel, buat basis data MySQL. Catat **host, nama basis data, username, dan
   password** - nilainya berbeda dari yang dipakai di komputer sendiri.
3. Buka phpMyAdmin dari panel, pilih basis data tersebut, lalu impor berurutan:
   `database/pos_mysql.sql`, kemudian `database/seed.sql`.
4. Unggah **isi** repositori ini ke `htdocs`. Jadi `login.php` harus berada langsung
   di dalam `htdocs`, bukan di dalam subfolder.
5. Buat `config/koneksi.local.php` di server lewat File Manager, isi dengan kredensial
   dari langkah 2.
6. Buka `https://subdomain-anda/uji-koneksi.php` untuk memastikan sambungannya sehat,
   lalu masuk lewat `login.php`.
7. **Segera ganti password kedua akun bawaan** dari halaman Kelola Pengguna.

### Sesudah deploy

- [ ] Password `admin` dan `kasir` sudah diganti
- [ ] `config/koneksi.local.php` **tidak** ikut ter-_push_ ke GitHub
- [ ] `https://situs-anda/config/koneksi.local.php` mengembalikan 403 atau 404
- [ ] `uji-koneksi.php` sudah dihapus atau dilindungi
- [ ] Sudah mencoba satu transaksi sungguhan, lalu mencetak struknya
- [ ] Sudah diuji dari ponsel, bukan hanya dari laptop
- [ ] `pos_mysql.sql` disimpan sebagai jalan pulang bila data rusak

Daftar lengkap kewajiban sesudah _deploy_ ada di [SECURITY.md](SECURITY.md).

---

## Akun bawaan

| Username | Password   | Peran         | Akses                                  |
| -------- | ---------- | ------------- | -------------------------------------- |
| `admin`  | `admin123` | Administrator | Semua halaman                          |
| `kasir`  | `kasir123` | Kasir         | Kasir dan riwayat transaksinya sendiri |

> **Ini akun demo, dan passwordnya harus dianggap publik.** Nilainya ada di dalam
> `database/seed.sql` yang ikut ke repositori ini, jadi wajib diganti begitu aplikasi
> bisa diakses dari internet.

---

## Keamanan

| Ancaman                | Penanganan                                                                                                                                    |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| SQL injection          | `PDO::prepare()` untuk **semua** query, dengan `ATTR_EMULATE_PREPARES => false` supaya benar-benar _prepared_ di sisi server                  |
| XSS                    | Setiap keluaran melewati `e()` (`htmlspecialchars` dengan `ENT_QUOTES`)                                                                       |
| CSRF                   | Token per sesi dibandingkan dengan `hash_equals()` pada setiap POST                                                                           |
| Password bocor         | `password_hash()` bcrypt cost 12; nilai aslinya tidak pernah disimpan                                                                         |
| Session fixation       | `session_regenerate_id(true)` setelah login berhasil                                                                                          |
| Pencurian cookie       | Cookie sesi `httponly`, `samesite=Lax`, `secure` bila HTTPS                                                                                   |
| Enumerasi akun         | Pesan galat sama untuk username salah maupun password salah                                                                                   |
| Naik hak akses         | `wajibLogin()` / `wajibAdmin()` di baris awal setiap halaman; kasir dipaksa hanya melihat datanya sendiri walaupun _querystring_ dimanipulasi |
| Unggahan berbahaya     | Tipe diperiksa dari isi berkas, nama berkas dibuat sendiri, dan folder unggahan mematikan mesin PHP lewat `.htaccess`                         |
| Folder kode terbuka    | `.htaccess` sendiri di `config/`, `classes/`, `includes/`, dan `database/`                                                                    |
| Kredensial ter-_push_  | Kredensial dipisah ke `koneksi.local.php` yang masuk `.gitignore`                                                                             |
| Stok minus             | `CHECK (stok >= 0)` di basis data, ditambah pengurangan atomik `UPDATE … WHERE stok >= :qty` yang menutup _race condition_                    |
| Transaksi separuh jadi | `beginTransaction()` / `commit()` / `rollBack()` - satu penjualan bersifat semua-atau-tidak-sama-sekali                                       |

Pesan galat asli hanya masuk ke _log_ server; pengunjung selalu menerima pesan umum.
`display_errors` otomatis mati kecuali `SERVER_NAME` adalah `localhost` atau
`127.0.0.1`.

> **Yang belum ada juga didaftarkan.** [SECURITY.md](SECURITY.md) memuat **16 batasan
> yang diketahui** - antara lain belum ada pembatasan laju login, sesi belum
> kedaluwarsa otomatis, HTTPS belum dipaksa, dan belum ada Content-Security-Policy.
> Daftar itu ditulis apa adanya supaya jelas sampai mana aplikasi ini bisa
> dipertanggungjawabkan. Baca berkas itu sebelum memakainya untuk transaksi sungguhan.

---

## Titik-titik penilaian

Bagian ini memetakan setiap langkah kerja pada lembar tugas uji kompetensi ke berkas
yang membuktikannya.

| Langkah kerja                                 | Bukti di kode                                                                                                                                                                                          |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Menggunakan library / komponen _pre-existing_ | `assets/vendor/` - Chart.js 4.4.3, jQuery 3.7.1, DataTables 2.0.8, font Geist. Semuanya diunduh, bukan lewat CDN, supaya demo tetap jalan tanpa internet                                               |
| Mempersiapkan basis data                      | `database/pos_mysql.sql` - 6 tabel InnoDB dengan _foreign key_, `CHECK`, dan `UNIQUE`                                                                                                                  |
| Membuat login pada basis data                 | Pengguna `pos_user` dengan hak hanya `SELECT`/`INSERT`/`UPDATE`/`DELETE`                                                                                                                               |
| Membuat koneksi basis data                    | `config/koneksi.php`, `classes/Database.php`                                                                                                                                                           |
| **Menguji konektifitas basis data**           | `uji-koneksi.php` - versi server, daftar tabel, jumlah baris, uji _prepared statement_                                                                                                                 |
| Melakukan pengaksesan basis data              | Seluruh kelas di `classes/`                                                                                                                                                                            |
| Sintaks khusus MySQL                          | `AUTO_INCREMENT`, `ENUM`, `LAST_INSERT_ID()` lewat `lastInsertId()`, `GROUP BY DATE()`, `COALESCE`, `HAVING`, `DATE_SUB … INTERVAL`                                                                    |
| Mengintegrasikan basis data dengan situs web  | `api/laporan.php` → `fetch()` → Chart.js di `admin/index.php`                                                                                                                                          |
| Konsep array dan variabel internal PHP        | `$_SESSION['cart']` (array multidimensi) di `classes/Cart.php`; `$_POST` di `kasir/aksi-cart.php`; `$_GET` di semua penyaring; `$_FILES` di `admin/produk.php`; `$_SERVER` di `includes/bootstrap.php` |
| Menerapkan fungsi dan kelas                   | 5 kelas di `classes/`, 14 fungsi bantu di `includes/helpers.php`                                                                                                                                       |
| Koneksi basis data dan manipulasi data        | `Transaksi::simpan()` - satu _database transaction_ berisi INSERT header, INSERT detail, UPDATE stok, dan INSERT log                                                                                   |
| Mempersiapkan _security_                      | Lihat tabel [Keamanan](#keamanan) dan [SECURITY.md](SECURITY.md)                                                                                                                                       |
| Melaksanakan pengujian sistem                 | Laporan pengujian yang menyertai berkas uji kompetensi - lihat [Dokumen pendukung](#dokumen-pendukung)                                                                                                 |
| Peralatan: printer                            | `kasir/struk.php` dengan `@media print` dan `@page { size: 80mm auto }`                                                                                                                                |

### Angka-angka proyek

| Yang dihitung           | Jumlah                                |
| ----------------------- | ------------------------------------- |
| Berkas PHP              | 28                                    |
| Baris kode PHP          | ±5.300                                |
| Kelas                   | 5                                     |
| Fungsi bantu            | 14                                    |
| Halaman antarmuka       | 16                                    |
| Tabel basis data        | 6                                     |
| _Endpoint_ JSON dan CSV | 2                                     |
| Berkas `.htaccess`      | 6                                     |
| Ketergantungan runtime  | 0 - tidak ada Composer, tidak ada npm |

---

## Dokumen pendukung

| Berkas                                   | Isi                                                                      |
| ---------------------------------------- | ------------------------------------------------------------------------ |
| [SECURITY.md](SECURITY.md)               | Penanganan keamanan, 16 batasan yang diketahui, kewajiban sesudah deploy |
| [CONTRIBUTING.md](CONTRIBUTING.md)       | Lingkungan pengembangan, konvensi kode, alur _pull request_              |
| [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) | Kode etik (Contributor Covenant 2.1)                                     |
| [CHANGELOG.md](CHANGELOG.md)             | Catatan perubahan tiap versi                                             |
| [NOTICE.md](NOTICE.md)                   | Atribusi karya pihak ketiga                                              |
| [LICENSE](LICENSE)                       | Lisensi MIT                                                              |

Laporan pengujian sistem disimpan bersama berkas uji kompetensi, bukan di dalam
repositori ini. Isinya mencakup rencana pengujian, hasil tiap skenario, dan bukti uji
_rollback_ transaksi yang dijalankan langsung lewat CLI. Uji _rollback_ memang harus
lewat CLI, karena antarmuka kasir sudah lebih dulu memangkas qty yang melebihi stok
sehingga cabang `rollback()` tidak pernah tersentuh dari layar.

---

## Lisensi

Proyek ini dilisensikan di bawah [Lisensi MIT](LICENSE).

```
Copyright (c) 2026 Alhifny Wahid (NIM 202211420058)
```

### Atribusi desain

Nilai token desain pada `assets/src/app.css` - palet warna oklch "Strawberry" dan
"Matcha", skala radius, dan pilihan font - diadaptasi dari proyek
**[Tokokino](https://github.com/Shiva-Bhattacharjee/Tokokino)** karya **Shiva
Bhattacharjee**, yang dilisensikan **AGPL-3.0-only**.

Yang diadaptasi hanya **nilai tokennya**. Tidak ada kode sumber, komponen, maupun
markup Tokokino yang disalin ke proyek ini. Rincian lengkapnya, beserta atribusi
pustaka front-end lain (Chart.js, jQuery, DataTables, font Geist), ada di
[NOTICE.md](NOTICE.md).

---

<div align="center">
  <sub>
    <b>Alhifny Wahid</b> - NIM 202211420058<br>
    Uji kompetensi LSP · TIK.PR08.007.01 &amp; TIK.PR08.009.01<br>
    Agustus 2026
  </sub>
</div>
