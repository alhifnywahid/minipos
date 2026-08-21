## Ringkasan

<!-- Jelaskan dalam satu sampai tiga kalimat: apa yang diubah dan mengapa. -->

## Issue terkait

<!-- Contoh: Menutup #12. Tulis "tidak ada" bila memang tidak ada. -->

## Jenis perubahan

<!-- Beri tanda [x] pada yang sesuai. -->

- [ ] Perbaikan bug (tidak mengubah perilaku lain)
- [ ] Fitur baru
- [ ] Perbaikan keamanan (salah satu butir di daftar batasan pada `SECURITY.md`)
- [ ] Dokumentasi saja
- [ ] Perapian kode, tanpa perubahan perilaku
- [ ] Perubahan skema basis data

## Pemeriksaan wajib

- [ ] `find . -name "*.php" -exec php -l {} \;` tidak memunculkan galat sintaks
- [ ] Kode masih jalan di **PHP 8.1** (tidak memakai sintaks 8.2 ke atas)
- [ ] Setiap query baru memakai _prepared statement_ dengan _named placeholder_,
      dan tidak ada _placeholder_ yang dipakai dua kali dalam satu query
- [ ] Setiap keluaran HTML baru melewati `e()`
- [ ] Setiap formulir POST baru memuat `csrf_field()`, dan pengendalinya memanggil
      `cek_csrf()`
- [ ] Tidak menambah ketergantungan baru, Composer, maupun Node.js saat berjalan
- [ ] `config/koneksi.local.php` **tidak** ikut dalam perubahan ini
- [ ] Tidak ada gambar unggahan, berkas cadangan, atau berkas sementara yang ikut
      ter-_commit_

## Pengujian yang dijalankan

<!--
Ceritakan apa yang benar-benar diuji, bukan apa yang seharusnya jalan.
Untuk perubahan yang menyentuh transaksi, jalur ini wajib diuji sampai tuntas.
-->

- [ ] Masuk sebagai `kasir`, tambahkan produk ke keranjang
- [ ] Bayar, lalu pastikan stok produknya benar-benar berkurang
- [ ] Buka struknya, pastikan totalnya cocok
- [ ] Buka `/kasir/riwayat.php`, pastikan transaksinya muncul
- [ ] Masuk sebagai `admin`, buka dasbor dan laporan - grafiknya terisi
- [ ] Buka `/uji-koneksi.php`, semuanya masih hijau

Lingkungan pengujian:

- Versi PHP:
- Versi MySQL/MariaDB:
- Peramban:

## Perubahan skema basis data

<!--
Isi hanya bila ada. Kosongkan atau tulis "tidak ada" bila tidak.

Perlu diketahui: `database/pos_mysql.sql` adalah bukti karya untuk unit
TIK.PR08.007.01 dan versi 1.0.0-nya sudah dinilai asesor. Perubahan skema perlu
disertai cara migrasi untuk pemasangan yang sudah berjalan, bukan hanya mengubah
berkas SQL-nya.
-->

- [ ] `database/pos_mysql.sql` diperbarui
- [ ] `database/seed.sql` masih bisa diimpor tanpa galat setelah perubahan ini
- [ ] Collation tetap `utf8mb4_unicode_ci` (bukan `utf8mb4_0900_ai_ci`)
- [ ] Disertakan perintah migrasi untuk pemasangan yang sudah ada

## Tangkapan layar

<!-- Wajib bila perubahannya terlihat di antarmuka. Sertakan mode terang dan gelap. -->

## Catatan untuk peninjau

<!--
Bagian mana yang paling perlu diperiksa teliti? Ada keputusan yang masih Anda
ragukan? Sebutkan di sini.
-->
