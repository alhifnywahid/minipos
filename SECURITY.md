# Kebijakan Keamanan

**POS Kasir Mini** dibuat sebagai karya uji kompetensi LSP. Aplikasi ini menangani
data penjualan dan akun pengguna, jadi keamanannya diperlakukan serius - tetapi
perlu ditegaskan sejak awal: **ini bukan perangkat lunak kasir siap-produksi**.
Bagian [Batasan yang diketahui](#batasan-yang-diketahui) di bawah menyebutkan satu
per satu apa yang **belum** ada, secara jujur dan apa adanya.

Pengelola: **Alhifny Wahid - NIM 202211420058**

---

## Versi yang didukung

| Versi | Didukung |
| ----- | -------- |
| 1.0.x | Ya       |

---

## Cara melaporkan celah keamanan

**Jangan** membuka Issue publik untuk celah keamanan - laporan publik membuat
celahnya bisa dipakai orang lain sebelum diperbaiki.

Silakan pakai salah satu jalur berikut:

1. **GitHub Security Advisory** (paling disarankan) - buka tab **Security** →
   **Report a vulnerability**. Laporannya hanya terlihat oleh pengelola.
2. **Issue privat** - bila fitur di atas tidak tersedia, buat Issue berisi satu
   baris saja: _"Ada laporan keamanan, mohon jalur privat"_, tanpa merinci
   celahnya. Pengelola akan membalas dengan jalur kontak.

Mohon sertakan sebisanya:

- jenis celah (SQL injection, XSS, naik hak akses, dan sebagainya);
- berkas dan nomor baris yang terkait;
- langkah untuk menirukan celahnya;
- versi PHP dan MySQL/MariaDB yang dipakai;
- dampaknya bila celah itu dimanfaatkan.

**Waktu tanggapan:** proyek ini dikerjakan satu orang, jadi mohon maklum bila tidak
instan. Target: balasan pertama dalam **7 hari**, kabar perkembangan dalam
**30 hari**.

Mohon jangan menyerang pemasangan (_instance_) milik orang lain, dan jangan
mengumumkan celahnya sebelum perbaikannya tersedia.

---

## Yang sudah ditangani

| Ancaman                | Penanganan                                                                                                                                    | Bukti di kode                                             |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------- |
| SQL injection          | `PDO::prepare()` untuk **semua** query, dengan `ATTR_EMULATE_PREPARES => false` supaya benar-benar _prepared_ di sisi server                  | `config/koneksi.php:43`                                   |
| XSS                    | Setiap keluaran melewati `e()` (`htmlspecialchars` + `ENT_QUOTES`)                                                                            | `includes/helpers.php:11`                                 |
| CSRF                   | Token per sesi (field `_token`) dibandingkan dengan `hash_equals()` pada setiap POST                                                          | `includes/helpers.php:90`, `:98`, `:103`                  |
| Password bocor         | `password_hash()` bcrypt cost 12; nilai aslinya tidak pernah disimpan                                                                         | `classes/Auth.php`                                        |
| Session fixation       | `session_regenerate_id(true)` setelah login berhasil                                                                                          | `classes/Auth.php:48`                                     |
| Pencurian cookie       | Cookie session `httponly`, `samesite=Lax`, `secure` bila HTTPS                                                                                | `includes/bootstrap.php`                                  |
| Enumerasi akun         | Pesan galat sama untuk username salah maupun password salah                                                                                   | `classes/Auth.php`                                        |
| Naik hak akses         | `wajibLogin()` / `wajibAdmin()` di baris awal setiap halaman; kasir dipaksa hanya melihat datanya sendiri walaupun _querystring_ dimanipulasi | `classes/Auth.php` + semua halaman                        |
| Unggahan berbahaya     | Tipe diperiksa dari isi berkas dengan `mime_content_type()`, nama berkas dibuat sendiri, folder unggahan mematikan mesin PHP                  | `admin/produk.php:55`, `assets/img/produk/.htaccess`      |
| Folder kode terbuka    | `.htaccess` sendiri di `config/`, `classes/`, `includes/`, `database/` (`Require all denied`)                                                 | 6 berkas `.htaccess`                                      |
| Kepala keamanan HTTP   | `X-Content-Type-Options: nosniff`, `X-Frame-Options`, `Referrer-Policy`                                                                       | `.htaccess:34-38`                                         |
| Kredensial ter-_push_  | Kredensial dipisah ke `koneksi.local.php` yang masuk `.gitignore`                                                                             | `.gitignore`                                              |
| Stok minus             | `CHECK (stok >= 0)` di basis data + pengurangan atomik `UPDATE … WHERE stok >= :qty` yang menutup _race condition_                            | `database/pos_mysql.sql`, `classes/Transaksi.php:104-119` |
| Transaksi separuh jadi | `beginTransaction()` / `commit()` / `rollBack()` - satu penjualan bersifat semua-atau-tidak-sama-sekali                                       | `classes/Transaksi.php`                                   |
| Galat membocorkan info | Pesan galat asli hanya masuk _log_ server; `display_errors` otomatis mati kecuali `SERVER_NAME` adalah `localhost` / `127.0.0.1`              | `includes/bootstrap.php`                                  |

---

## Batasan yang diketahui

Daftar ini **sengaja dibuat lengkap dan jujur**. Semuanya sudah diperiksa langsung
di kode, bukan dugaan. Untuk pemakaian nyata, hal-hal berikut harus ditambahkan
lebih dulu.

### Autentikasi dan sesi

1. **Tidak ada pembatasan laju login (_rate limiting_) maupun penguncian akun.**
   Yang memperlambat serangan _brute force_ hanyalah bcrypt cost 12. Tidak ada
   hitungan gagal-login, tidak ada jeda, tidak ada CAPTCHA.
2. **Sesi tidak pernah kedaluwarsa.** Kunci sesi `login_at` memang diisi di
   `classes/Auth.php:48`, tetapi **tidak pernah dibaca** - jadi tidak ada _timeout_
   otomatis. Sesi berakhir hanya saat logout atau saat sesi PHP habis sendiri.
3. **Token CSRF tidak pernah diputar ulang.** Satu token dipakai seumur sesi
   (`includes/helpers.php:92-95`), bukan satu token per formulir.
4. **Tidak ada pemeriksaan `Origin` / `Referer`** sebagai lapisan kedua di samping
   token CSRF.
5. **Tidak ada `password_needs_rehash()`.** Bila kelak biaya bcrypt dinaikkan, hash
   lama tidak ikut diperbarui saat pengguna berhasil masuk.
6. **Syarat kekuatan password hanya minimal 6 karakter** (`admin/user.php:111`).
   Tidak ada pemeriksaan huruf besar/kecil, angka, simbol, maupun daftar password
   yang sudah pernah bocor.
7. **Pengguna tidak bisa mengganti password sendiri.** Hanya administrator yang
   dapat menetapkan password kasir, sehingga password sempat diketahui admin.
8. **Tidak ada catatan audit login.** Tidak ada kolom `last_login`, tidak ada tabel
   riwayat masuk. Yang tercatat hanya pergerakan stok (`stok_log`) dan `error_log`
   server.

### Pengangkutan dan kepala HTTP

9. **HTTPS tidak dipaksa.** Tidak ada `RewriteRule` pengalih ke HTTPS dan tidak ada
   kepala HSTS. Bila hosting menyajikan HTTP, lalu lintas login berjalan tanpa
   enkripsi.
10. **Tidak ada Content-Security-Policy.** Yang ada hanya `nosniff`,
    `X-Frame-Options`, dan `Referrer-Policy`. CSP belum bisa dipasang karena masih
    ada blok `<script>` sebaris di `admin/produk.php:338` dan `kasir/bayar.php:244`
    yang harus dipindah ke berkas terpisah lebih dulu.
11. **Tidak ada `Cross-Origin-Opener-Policy` maupun `Permissions-Policy`.**

### Unggahan berkas

12. **Pemeriksaan unggahan berhenti di `mime_content_type()` dan ukuran berkas.**
    Tidak ada `getimagesize()`, tidak ada penyandian ulang gambar, dan tidak ada
    batas dimensi piksel. Berkas yang MIME-nya menyerupai gambar tetapi isinya
    tidak wajar masih bisa tersimpan - walau tidak bisa dieksekusi karena
    `php_flag engine off` di folder unggahan.
13. **Gambar produk lama tidak pernah `unlink()`.** Setiap penggantian gambar
    meninggalkan berkas lama di disk sampai kuota hosting penuh.

### Lain-lain

14. **Ekspor CSV tidak dibatasi jumlah baris.** Rentang tanggal yang sangat lebar
    bisa menghabiskan memori atau waktu eksekusi (`api/export-csv.php`).
15. **Aturan `.htaccess` tidak punya padanan untuk Nginx.** Bila di-_deploy_ ke
    Nginx, folder `config/`, `classes/`, `includes/`, dan `database/` **terbuka
    lewat URL**. Hal ini sudah diakui di `.htaccess:5-6`. Gunakan hosting berbasis
    Apache/LiteSpeed, atau tulis sendiri aturan `location` di Nginx.
16. **`uji-koneksi.php` ikut naik ke produksi.** Halaman ini menampilkan nama basis
    data, username, versi server, dan jumlah baris tiap tabel. Biasanya perlu
    login, **tetapi saat koneksi basis data sedang rusak halaman itu terbuka tanpa
    login** (`uji-koneksi.php:35`). Itu memang disengaja agar penyebab gangguan bisa
    dibaca, tapi berarti informasi teknis bisa terlihat publik justru pada saat
    aplikasi bermasalah. Hapus atau lindungi berkas ini bila aplikasi dipakai
    sungguhan.

---

## Catatan kompatibilitas yang berdampak keamanan atau keandalan

Ditemukan saat pemeriksaan kode. Bukan celah keamanan, tetapi bisa membuat aplikasi
gagal atau berperilaku lain di _host_ tertentu.

- **`mime_content_type()` dipakai di `admin/produk.php:55`, tetapi ekstensi
  `fileinfo` tidak ada di daftar wajib maupun opsional** pada
  `uji-koneksi.php:78-79`. Di _host_ tanpa `fileinfo`, unggah gambar akan _fatal
  error_ padahal halaman uji koneksi melaporkan semuanya hijau.
- **Literal SQL berkutip ganda** di `admin/user.php:25` akan gagal bila mode
  `ANSI_QUOTES` aktif.
- **`classes/Produk.php:257-259`** memakai `GROUP BY k.id, k.nama` dan mengandalkan
  deteksi _functional dependency_ MySQL. MariaDB dengan `ONLY_FULL_GROUP_BY` akan
  menolak query ini.
- **Placeholder di dalam `INTERVAL :hari DAY`** (`classes/Transaksi.php:246`) adalah
  titik yang paling mungkin berbeda perilaku antar-_host_, karena emulasi _prepared
  statement_ dimatikan.
- **`CHECK` constraint diabaikan tanpa pesan di MySQL 5.6/5.7.** Pengamanan stok
  minus lalu bergantung sepenuhnya pada `UPDATE … WHERE stok >= :qty`.
- **DECIMAL dikembalikan sebagai string oleh PDO.** Setiap pemanggilan `rupiah()`
  wajib diberi _cast_ `(float)`; bila terlewat, `strict_types=1` akan melempar
  `TypeError` yang fatal.
- **Blok `<IfModule mod_php.c>`** untuk batas ukuran unggah dilewati tanpa pesan
  pada PHP-FPM/LiteSpeed - termasuk InfinityFree. Atur batasnya dari panel hosting.
- **Semua `WHERE` tanggal membungkus kolom dengan `DATE()`**
  (`classes/Transaksi.php:192,196,224,231,247,262,276,290,301,308`), sehingga indeks
  `idx_transaksi_waktu` tidak terpakai. Bukan masalah keamanan, tapi membuat laporan
  melambat saat data membesar.

---

## Kewajiban sesudah _deploy_

Pemakaian nyata **wajib** melakukan hal berikut lebih dulu:

- [ ] Ganti password `admin` dan `kasir`. Password bawaan tercantum di
      `database/seed.sql` yang ikut ke GitHub, jadi harus dianggap sudah publik.
- [ ] Pastikan `config/koneksi.local.php` **tidak** ikut ter-_push_.
- [ ] Pastikan `https://situs-anda/config/koneksi.local.php` mengembalikan 403/404.
- [ ] Hapus atau lindungi `uji-koneksi.php`.
- [ ] Aktifkan HTTPS dan pasang pengalih dari HTTP.
- [ ] Pastikan pengguna basis data hanya punya hak
      `SELECT, INSERT, UPDATE, DELETE` - tanpa `DROP`, `ALTER`, atau `GRANT`.
- [ ] Jadwalkan pencadangan basis data secara berkala.
