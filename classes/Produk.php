<?php
declare(strict_types=1);

/**
 * Akses data produk, kategori, dan jejak stok.
 *
 * Seluruh query memakai prepared statement - nilai dari pengguna tidak pernah
 * disambung langsung ke string SQL, sehingga SQL injection tidak mungkin.
 */
final class Produk
{
    public function __construct(private Database $db)
    {
    }

    /* ---------------------------------------------------------------- baca */

    /** Satu produk berdasarkan id. */
    public function cariId(int $id): ?array
    {
        return $this->db->satu(
            'SELECT p.*, k.nama AS kategori
             FROM produk p LEFT JOIN kategori k ON k.id = p.kategori_id
             WHERE p.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /** Satu produk berdasarkan kode barang - dipakai input scan/barcode. */
    public function cariKode(string $kode): ?array
    {
        return $this->db->satu(
            'SELECT p.*, k.nama AS kategori
             FROM produk p LEFT JOIN kategori k ON k.id = p.kategori_id
             WHERE p.kode = :kode AND p.aktif = 1 LIMIT 1',
            ['kode' => $kode]
        );
    }

    /**
     * Daftar produk dengan pencarian LIKE dan filter kategori.
     *
     * Sintaks LIKE dengan wildcard '%' adalah salah satu contoh
     * "sintaks khusus MySQL" yang diminta pada langkah kerja.
     */
    public function daftar(string $cari = '', ?int $kategori_id = null, bool $hanya_aktif = true): array
    {
        $sql = 'SELECT p.*, k.nama AS kategori
                FROM produk p LEFT JOIN kategori k ON k.id = p.kategori_id
                WHERE 1 = 1';
        $params = [];

        if ($cari !== '') {
            // Cocok pada nama ATAU kode. Collation utf8mb4_unicode_ci membuat
            // pencarian tidak peka huruf besar/kecil tanpa fungsi tambahan.
            //
            // Dua placeholder berbeda dengan nilai sama, bukan :cari dipakai
            // dua kali: prepared statement asli MySQL (EMULATE_PREPARES = false)
            // menolak nama placeholder yang berulang dengan SQLSTATE[HY093].
            $sql .= ' AND (p.nama LIKE :cari_nama OR p.kode LIKE :cari_kode)';
            $params['cari_nama'] = '%' . $cari . '%';
            $params['cari_kode'] = '%' . $cari . '%';
        }

        if ($kategori_id !== null && $kategori_id > 0) {
            $sql .= ' AND p.kategori_id = :kat';
            $params['kat'] = $kategori_id;
        }

        if ($hanya_aktif) {
            $sql .= ' AND p.aktif = 1';
        }

        $sql .= ' ORDER BY p.nama ASC';

        return $this->db->semua($sql, $params);
    }

    /** Produk yang stoknya sudah menyentuh batas minimum. */
    public function stokMenipis(): array
    {
        return $this->db->semua(
            'SELECT p.*, k.nama AS kategori
             FROM produk p LEFT JOIN kategori k ON k.id = p.kategori_id
             WHERE p.aktif = 1 AND p.stok <= p.stok_min
             ORDER BY p.stok ASC, p.nama ASC'
        );
    }

    public function jumlahProduk(): int
    {
        return (int) $this->db->nilai('SELECT COUNT(*) FROM produk WHERE aktif = 1');
    }

    public function nilaiPersediaan(): float
    {
        return (float) $this->db->nilai(
            'SELECT COALESCE(SUM(harga * stok), 0) FROM produk WHERE aktif = 1'
        );
    }

    /* -------------------------------------------------------------- tulis */

    /**
     * Simpan produk baru.
     * @return array{0:bool,1:string} status dan pesan
     */
    public function tambah(array $data): array
    {
        $salah = $this->validasi($data);
        if ($salah !== null) {
            return [false, $salah];
        }

        if ($this->kodeSudahAda($data['kode'])) {
            return [false, 'Kode "' . $data['kode'] . '" sudah dipakai produk lain.'];
        }

        try {
            $this->db->mulaiTransaksi();

            $this->db->eksekusi(
                'INSERT INTO produk (kode, nama, kategori_id, harga, stok, stok_min, gambar)
                 VALUES (:kode, :nama, :kategori_id, :harga, :stok, :stok_min, :gambar)',
                [
                    'kode'        => $data['kode'],
                    'nama'        => $data['nama'],
                    'kategori_id' => $data['kategori_id'] ?: null,
                    'harga'       => $data['harga'],
                    'stok'        => $data['stok'],
                    'stok_min'    => $data['stok_min'],
                    'gambar'      => $data['gambar'] ?: null,
                ]
            );

            $id = $this->db->idTerakhir();

            if ((int) $data['stok'] > 0) {
                $this->catatStok($id, 'masuk', (int) $data['stok'], 'Stok awal produk baru');
            }

            $this->db->commit();
            return [true, 'Produk "' . $data['nama'] . '" berhasil disimpan.'];
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log('Gagal tambah produk: ' . $e->getMessage());
            return [false, 'Produk gagal disimpan. Periksa kembali data yang diisi.'];
        }
    }

    /**
     * Ubah produk. Perubahan stok ikut dicatat ke stok_log.
     * @return array{0:bool,1:string}
     */
    public function ubah(int $id, array $data): array
    {
        $salah = $this->validasi($data);
        if ($salah !== null) {
            return [false, $salah];
        }

        $lama = $this->cariId($id);
        if ($lama === null) {
            return [false, 'Produk tidak ditemukan.'];
        }

        if ($this->kodeSudahAda($data['kode'], $id)) {
            return [false, 'Kode "' . $data['kode'] . '" sudah dipakai produk lain.'];
        }

        try {
            $this->db->mulaiTransaksi();

            $this->db->eksekusi(
                'UPDATE produk SET kode = :kode, nama = :nama, kategori_id = :kategori_id,
                        harga = :harga, stok = :stok, stok_min = :stok_min, gambar = :gambar
                 WHERE id = :id',
                [
                    'kode'        => $data['kode'],
                    'nama'        => $data['nama'],
                    'kategori_id' => $data['kategori_id'] ?: null,
                    'harga'       => $data['harga'],
                    'stok'        => $data['stok'],
                    'stok_min'    => $data['stok_min'],
                    'gambar'      => $data['gambar'] ?: ($lama['gambar'] ?? null),
                    'id'          => $id,
                ]
            );

            $selisih = (int) $data['stok'] - (int) $lama['stok'];
            if ($selisih !== 0) {
                $this->catatStok(
                    $id,
                    $selisih > 0 ? 'masuk' : 'keluar',
                    abs($selisih),
                    'Penyesuaian stok manual'
                );
            }

            $this->db->commit();
            return [true, 'Produk "' . $data['nama'] . '" berhasil diperbarui.'];
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log('Gagal ubah produk: ' . $e->getMessage());
            return [false, 'Produk gagal diperbarui.'];
        }
    }

    /**
     * Hapus produk. Bila sudah pernah terjual, produk hanya dinonaktifkan
     * supaya riwayat transaksi lama tidak rusak (foreign key RESTRICT).
     * @return array{0:bool,1:string}
     */
    public function hapus(int $id): array
    {
        $produk = $this->cariId($id);
        if ($produk === null) {
            return [false, 'Produk tidak ditemukan.'];
        }

        $pernah_terjual = (int) $this->db->nilai(
            'SELECT COUNT(*) FROM detail_transaksi WHERE produk_id = :id',
            ['id' => $id]
        );

        if ($pernah_terjual > 0) {
            $this->db->eksekusi('UPDATE produk SET aktif = 0 WHERE id = :id', ['id' => $id]);
            return [true, 'Produk "' . $produk['nama'] . '" dinonaktifkan karena sudah pernah terjual.'];
        }

        $this->db->eksekusi('DELETE FROM produk WHERE id = :id', ['id' => $id]);
        return [true, 'Produk "' . $produk['nama'] . '" berhasil dihapus.'];
    }

    public function catatStok(int $produk_id, string $tipe, int $jumlah, string $keterangan): void
    {
        $this->db->eksekusi(
            'INSERT INTO stok_log (produk_id, tipe, jumlah, keterangan)
             VALUES (:p, :t, :j, :k)',
            ['p' => $produk_id, 't' => $tipe, 'j' => $jumlah, 'k' => $keterangan]
        );
    }

    public function riwayatStok(int $produk_id, int $batas = 50): array
    {
        return $this->db->semua(
            'SELECT * FROM stok_log WHERE produk_id = :p ORDER BY waktu DESC, id DESC LIMIT ' . (int) $batas,
            ['p' => $produk_id]
        );
    }

    /* ------------------------------------------------------------ kategori */

    public function kategori(): array
    {
        return $this->db->semua(
            'SELECT k.*, COUNT(p.id) AS jumlah_produk
             FROM kategori k LEFT JOIN produk p ON p.kategori_id = k.id AND p.aktif = 1
             GROUP BY k.id, k.nama ORDER BY k.nama ASC'
        );
    }

    public function tambahKategori(string $nama): array
    {
        $nama = trim($nama);
        if ($nama === '') {
            return [false, 'Nama kategori wajib diisi.'];
        }
        if (mb_strlen($nama) > 60) {
            return [false, 'Nama kategori maksimal 60 karakter.'];
        }
        try {
            $this->db->eksekusi('INSERT INTO kategori (nama) VALUES (:n)', ['n' => $nama]);
            return [true, 'Kategori "' . $nama . '" ditambahkan.'];
        } catch (PDOException $e) {
            // 23000 = pelanggaran constraint, di sini UNIQUE pada kolom nama.
            if ($e->getCode() === '23000') {
                return [false, 'Kategori "' . $nama . '" sudah ada.'];
            }
            error_log('Gagal tambah kategori: ' . $e->getMessage());
            return [false, 'Kategori gagal ditambahkan.'];
        }
    }

    public function ubahKategori(int $id, string $nama): array
    {
        $nama = trim($nama);
        if ($nama === '') {
            return [false, 'Nama kategori wajib diisi.'];
        }
        try {
            $this->db->eksekusi('UPDATE kategori SET nama = :n WHERE id = :id', ['n' => $nama, 'id' => $id]);
            return [true, 'Kategori diperbarui.'];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return [false, 'Sudah ada kategori bernama "' . $nama . '".'];
            }
            return [false, 'Kategori gagal diperbarui.'];
        }
    }

    public function hapusKategori(int $id): array
    {
        $jumlah = (int) $this->db->nilai(
            'SELECT COUNT(*) FROM produk WHERE kategori_id = :id',
            ['id' => $id]
        );
        if ($jumlah > 0) {
            return [false, 'Kategori masih dipakai ' . $jumlah . ' produk. Pindahkan produknya lebih dahulu.'];
        }
        $this->db->eksekusi('DELETE FROM kategori WHERE id = :id', ['id' => $id]);
        return [true, 'Kategori dihapus.'];
    }

    /* ----------------------------------------------------------- validasi */

    private function kodeSudahAda(string $kode, ?int $kecuali_id = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM produk WHERE kode = :kode';
        $params = ['kode' => $kode];
        if ($kecuali_id !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $kecuali_id;
        }
        return (int) $this->db->nilai($sql, $params) > 0;
    }

    /** Mengembalikan pesan kesalahan pertama, atau null bila data valid. */
    private function validasi(array $data): ?string
    {
        if (trim((string) ($data['kode'] ?? '')) === '') {
            return 'Kode produk wajib diisi.';
        }
        if (trim((string) ($data['nama'] ?? '')) === '') {
            return 'Nama produk wajib diisi.';
        }
        if (mb_strlen((string) $data['kode']) > 30) {
            return 'Kode produk maksimal 30 karakter.';
        }
        if (mb_strlen((string) $data['nama']) > 120) {
            return 'Nama produk maksimal 120 karakter.';
        }
        if (!is_numeric($data['harga'] ?? null) || (float) $data['harga'] < 0) {
            return 'Harga harus berupa angka dan tidak boleh negatif.';
        }
        if (!is_numeric($data['stok'] ?? null) || (int) $data['stok'] < 0) {
            return 'Stok harus berupa angka bulat dan tidak boleh negatif.';
        }
        if (!is_numeric($data['stok_min'] ?? null) || (int) $data['stok_min'] < 0) {
            return 'Stok minimum harus berupa angka bulat dan tidak boleh negatif.';
        }
        return null;
    }
}
