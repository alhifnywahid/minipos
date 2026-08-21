# NOTICE - Atribusi Pihak Ketiga

Berkas ini mencatat karya pihak ketiga yang dipakai di dalam **POS Kasir Mini**,
beserta lisensinya. Repositori ini sendiri berlisensi **MIT** (lihat
[`LICENSE`](LICENSE)) atas nama **Alhifny Wahid - NIM 202211420058**.

---

## 1. Acuan desain: Tokokino

Nilai-nilai _design token_ pada [`assets/src/app.css`](assets/src/app.css) -
yaitu palet warna dalam format `oklch()` (warna primer "Strawberry"
`oklch(0.62 0.21 18)`, aksen "Matcha" `oklch(0.88 0.08 145 / 22%)`, dan
turunannya), skala radius (`--radius: 0.7rem` beserta pengali
`sm`/`md`/`lg`/`xl`/`2xl`), serta pilihan pasangan huruf **Geist** dan
**Geist Mono** - diadaptasi dari proyek:

| Keterangan  | Nilai                                                      |
| ----------- | ---------------------------------------------------------- |
| Nama proyek | **Tokokino**                                               |
| Penulis     | **Shiva Bhattacharjee**                                    |
| Versi acuan | 2.2.0                                                      |
| Lisensi     | **AGPL-3.0-only** (GNU Affero General Public License v3.0) |

**Yang diambil hanya _nilai_ token desainnya** - angka warna, angka radius, dan
nama font. Tidak ada berkas sumber, komponen, markup, maupun kode program dari
Tokokino yang disalin ke dalam repositori ini. Seluruh berkas PHP, SQL, dan CSS
di repositori ini ditulis sendiri.

Karena yang dipakai adalah nilai konfigurasi visual (fakta/parameter), bukan
kode program Tokokino, repositori ini tetap berlisensi MIT. Atribusi ini
dicantumkan sebagai bentuk penghormatan dan keterbukaan atas asal-usul arah
desainnya. Bila pemilik Tokokino berpendapat lain, silakan hubungi lewat
[`SECURITY.md`](SECURITY.md) atau Issues - palet akan diganti.

---

## 2. Pustaka front-end yang ikut dibundel

Semua pustaka berikut **diunduh dan disimpan sendiri** di
[`assets/vendor/`](assets/vendor/) (bukan lewat CDN), supaya aplikasi tetap
berjalan tanpa koneksi internet saat demo di depan asesor.

| Pustaka                        | Versi | Lisensi                            | Lokasi                                             |
| ------------------------------ | ----- | ---------------------------------- | -------------------------------------------------- |
| Chart.js                       | 4.4.3 | MIT                                | `assets/vendor/chartjs/chart.umd.min.js`           |
| jQuery                         | 3.7.1 | MIT (OpenJS Foundation)            | `assets/vendor/datatables/jquery.min.js`           |
| DataTables                     | 2.0.8 | MIT (SpryMedia Ltd)                | `assets/vendor/datatables/datatables.min.js`       |
| DataTables - tema Tailwind CSS | 2.0.8 | MIT (SpryMedia Ltd)                | `assets/vendor/datatables/datatables.tailwind.css` |
| Geist (400/500/600)            | -     | SIL Open Font License 1.1 (Vercel) | `assets/vendor/fonts/`                             |
| Geist Mono (400/500)           | -     | SIL Open Font License 1.1 (Vercel) | `assets/vendor/fonts/`                             |
| Tailwind CSS (hasil kompilasi) | 4.3.3 | MIT (Tailwind Labs)                | `assets/css/app.css`                               |

Tailwind CSS hanya dipakai **saat pengembangan** untuk menghasilkan
`assets/css/app.css`. Berkas hasil kompilasinya ikut di-commit, jadi tidak ada
langkah _build_ apa pun di server hosting.

---

## 3. Data contoh

Nama produk, kategori, harga, dan seluruh isi
[`database/seed.sql`](database/seed.sql) adalah **data fiktif** yang dibuat
sendiri untuk keperluan demo. Tidak ada data nyata milik toko, pelanggan, atau
pihak mana pun di dalam repositori ini.

---

_Terakhir diperbarui: 21 Agustus 2026._
