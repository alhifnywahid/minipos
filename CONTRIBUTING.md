# Panduan Kontribusi

Terima kasih sudah mampir. Sebelum melangkah lebih jauh, ada satu hal penting yang
perlu diketahui tentang sifat repositori ini.

## Konteks: ini karya uji kompetensi

**POS Kasir Mini** dibuat sebagai bukti karya untuk uji kompetensi LSP oleh
**Alhifny Wahid - NIM 202211420058**, mencakup dua unit kompetensi:

| Kode Unit       | Judul Unit                                           |
| --------------- | ---------------------------------------------------- |
| TIK.PR08.007.01 | Membuat Program Basis Data Berbasis MySQL/PostgreSQL |
| TIK.PR08.009.01 | Membuat Program Aplikasi Web Berbasis PHP            |

Akibatnya ada dua konsekuensi yang berbeda dari proyek sumber terbuka biasa:

1. **Riwayat versi 1.0.0 tidak akan diubah.** Isi rilis itu adalah kode yang
   dinilai asesor, jadi harus tetap seperti apa adanya. Perbaikan masuk ke versi
   sesudahnya.
2. **Setiap bagian kode harus bisa dijelaskan.** Kontribusi yang menambah
   ketergantungan baru, kerangka kerja, atau lapisan abstraksi yang rumit
   kemungkinan besar akan ditolak - bukan karena kualitasnya jelek, tetapi karena
   membuat kode jadi sulit dipertanggungjawabkan di depan asesor.

Kontribusi tetap sangat diterima, terutama perbaikan bug, koreksi dokumentasi, dan
penambalan hal-hal yang sudah didaftarkan di [SECURITY.md](SECURITY.md) sebagai
batasan yang diketahui.

---

## Batasan teknologi yang dikunci

Ini bukan sekadar selera, tetapi syarat dari lembar tugas uji kompetensi. Mohon
jangan mengajukan perubahan yang melanggarnya.

| Aturan                                            | Alasan                                                           |
| ------------------------------------------------- | ---------------------------------------------------------------- |
| PHP murni, **tanpa kerangka kerja**               | Unit kompetensi menuntut penerapan PHP secara langsung           |
| **Tanpa Composer**, tanpa `vendor/` PHP           | Hosting gratis sasaran tidak menyediakan Composer                |
| **Tanpa Node.js/npm saat berjalan**               | Tidak ada _build step_ di server; CSS Tailwind sudah dikompilasi |
| Basis data **MySQL/MariaDB** lewat **PDO**        | Semua query wajib memakai _prepared statement_                   |
| Collation `utf8mb4_unicode_ci`                    | Agar tetap jalan di MariaDB, bukan hanya di MySQL 8              |
| Pustaka pihak ketiga **diunduh, bukan lewat CDN** | Aplikasi harus tetap jalan saat demo tanpa internet              |

---

## Menyiapkan lingkungan lokal

Butuh PHP 8.1 atau lebih baru dan MySQL 8.0 / MariaDB 10.6 atau lebih baru.

**1. Salin repositori**

```bash
git clone https://github.com/alhifnywahid/minipos.git
cd minipos
```

**2. Siapkan basis data**

```bash
mysql -u root -p -e "CREATE DATABASE pos_kasir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p pos_kasir < database/pos_mysql.sql
mysql -u root -p pos_kasir < database/seed.sql
```

**3. Buat pengguna basis data khusus** - jangan memakai root. Haknya sengaja
dibatasi empat perintah saja, persis seperti pengguna basis data di panel hosting:

```sql
CREATE USER 'pos_user'@'localhost' IDENTIFIED BY 'ganti-password-ini';
GRANT SELECT, INSERT, UPDATE, DELETE ON pos_kasir.* TO 'pos_user'@'localhost';
FLUSH PRIVILEGES;
```

**4. Isi kredensial**

```bash
cp config/koneksi.local.contoh.php config/koneksi.local.php
```

Berkas `config/koneksi.local.php` **sudah masuk `.gitignore`** dan tidak boleh
di-_commit_ dalam keadaan apa pun.

Pakai host `127.0.0.1`, bukan `localhost`. Di Linux, `localhost` memaksa PDO lewat
_unix socket_ dan sering memunculkan galat yang membingungkan.

**5. Jalankan**

```bash
php -S localhost:8000 -t .
```

Buka <http://localhost:8000>, lalu periksa `/uji-koneksi.php` untuk memastikan
sambungan basis datanya sehat. Akun demo: `admin` / `admin123` dan
`kasir` / `kasir123`.

---

## Konvensi penulisan kode

Ikuti gaya berkas yang sedang disunting. Ringkasnya:

**PHP**

- `declare(strict_types=1);` di baris awal setiap berkas PHP baru.
- Indentasi 4 spasi, tanpa tab.
- Tag penutup PHP tidak dipakai pada berkas yang isinya murni PHP.
- Semua tipe parameter dan tipe kembalian ditulis eksplisit.
- **Sintaks maksimum PHP 8.1.** Boleh memakai `never`, `readonly`, dan _enum_,
  tetapi jangan memakai fitur PHP 8.2 ke atas - hosting sasaran masih PHP 8.3 dan
  kompatibilitas ke bawah sampai 8.1 dijaga sengaja.
- Nilai DECIMAL dari PDO datang sebagai _string_. Beri _cast_ `(float)` sebelum
  masuk ke `rupiah()`, kalau tidak `strict_types` akan melempar `TypeError`.

**Bahasa penamaan**

Nama kelas dalam bahasa Inggris (`Transaksi`, `Cart`, `Database`), tetapi nama
metode, variabel, dan komentar dalam **bahasa Indonesia** (`simpan()`, `semua()`,
`stokMenipis()`, `$jumlah_bayar`). Ini konsisten di seluruh repositori - mohon
jangan dicampur ulang.

**Basis data**

- Setiap query **wajib** memakai _prepared statement_ dengan _named placeholder_.
  Tidak ada pengecualian, bahkan untuk nilai yang terasa sudah pasti aman.
- Satu _named placeholder_ tidak boleh dipakai dua kali dalam satu query.
  `ATTR_EMULATE_PREPARES` sengaja dimatikan, jadi MySQL menolaknya dengan
  `SQLSTATE[HY093]`.
- Operasi yang menyentuh lebih dari satu tabel harus berada di dalam satu
  _database transaction_.
- Pengurangan stok harus tetap atomik. Jangan pernah membaca stok lalu
  menuliskannya kembali.

**Keluaran dan formulir**

- Setiap nilai yang dicetak ke HTML melewati `e()`.
- Setiap formulir POST memuat `csrf_field()`, dan pengendalinya memanggil
  `cek_csrf()`. Nama _field_-nya `_token`.
- Pengendali POST selalu diakhiri `redirect()`, bukan menampilkan halaman langsung.
  Pola _POST-redirect-GET_ ini mencegah _refresh_ menyimpan transaksi dua kali.

**CSS**

Jangan menyunting `assets/css/app.css` - berkas itu hasil kompilasi. Sunting
`assets/src/app.css`, lalu jalankan ulang Tailwind CLI v4. Hasil kompilasinya memang
ikut di-_commit_ supaya hosting tidak perlu _build step_ sama sekali.

---

## Sebelum mengirim perubahan

**1. Periksa sintaks seluruh berkas PHP**

```bash
find . -name "*.php" -exec php -l {} \; | grep -v "^No syntax errors"
```

Tidak ada keluaran berarti semuanya lolos. Pemeriksaan yang sama dijalankan otomatis
oleh CI pada setiap _push_ dan _pull request_.

**2. Uji manual jalur utamanya**

Perubahan yang menyentuh transaksi wajib diuji sampai ke pembayaran:

- [ ] Masuk sebagai `kasir`, tambahkan beberapa produk ke keranjang.
- [ ] Bayar, lalu pastikan stok produknya benar-benar berkurang.
- [ ] Buka struknya, pastikan totalnya cocok.
- [ ] Buka `/kasir/riwayat.php`, pastikan transaksinya muncul.
- [ ] Masuk sebagai `admin`, buka dasbor dan laporan - pastikan grafiknya terisi.
- [ ] Buka `/uji-koneksi.php`, pastikan semuanya masih hijau.

**3. Jangan sertakan berkas berikut**

`config/koneksi.local.php`, gambar hasil unggahan di `assets/img/produk/`, berkas
cadangan `database/backup-*.sql`, dan berkas sementara apa pun. Semuanya sudah
tercakup `.gitignore` - bila salah satunya muncul di `git status`, berarti ada yang
tidak beres.

---

## Pesan _commit_

Format pendek, bahasa Indonesia, kalimat perintah, tanpa titik di akhir:

```
perbaiki: stok tidak berkurang saat metode bayar QRIS
tambah: filter tanggal di halaman riwayat
dokumen: perjelas langkah impor seed.sql
rapikan: samakan indentasi di admin/produk.php
```

Awalan yang dipakai: `tambah`, `perbaiki`, `ubah`, `hapus`, `dokumen`, `rapikan`,
`keamanan`.

Satu _commit_ untuk satu perubahan logis. Jangan mencampur perbaikan bug dengan
perapian format di _commit_ yang sama.

---

## Alur _pull request_

1. **Buka Issue lebih dulu** untuk perubahan yang tidak sepele, supaya arahnya bisa
   disepakati sebelum menulis kode.
2. Buat cabang dari `main`: `git switch -c perbaiki/nama-singkat`.
3. Kerjakan perubahannya, lalu jalankan pemeriksaan di atas.
4. Buka _pull request_ dan isi templatnya. Sertakan tangkapan layar bila
   perubahannya terlihat di antarmuka.
5. CI akan menjalankan `php -l`. _Pull request_ dengan CI merah tidak akan ditinjau.

**Yang membuat sebuah PR gampang diterima:** cakupannya kecil, alasannya jelas,
tidak menambah ketergantungan, dan tetap jalan di PHP 8.1.

**Yang membuat sebuah PR kemungkinan besar ditolak:** menambahkan kerangka kerja atau
Composer, memindahkan berkas dalam jumlah besar tanpa dibicarakan lebih dulu,
mengubah gaya kode di seluruh repositori sekaligus, atau menaikkan syarat versi PHP
minimum.

---

## Melaporkan bug dan masalah keamanan

Bug biasa: buka Issue dengan templat **Laporan bug**.

**Celah keamanan: jangan lewat Issue publik.** Ikuti [SECURITY.md](SECURITY.md).
Perlu dicatat, hal-hal yang sudah terdaftar di bagian _Batasan yang diketahui_ pada
berkas itu memang sudah diketahui - laporannya tidak perlu diulang, tetapi _pull
request_ yang menambalnya sangat diterima.

---

## Lisensi kontribusi

Dengan mengirim kontribusi, Anda setuju kontribusi tersebut dilisensikan di bawah
[Lisensi MIT](LICENSE) yang sama dengan proyek ini. Lihat juga [NOTICE.md](NOTICE.md)
untuk atribusi karya pihak ketiga yang dipakai di sini.

Semua peserta wajib mematuhi [Kode Etik](CODE_OF_CONDUCT.md).
