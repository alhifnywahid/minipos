<?php
declare(strict_types=1);

/**
 * Penyimpanan transaksi penjualan dan pembacaan laporan.
 *
 * Fitur inti: seluruh proses simpan (header + detail + pengurangan stok +
 * jejak audit) dibungkus SATU database transaction. Bila ada satu saja
 * langkah yang gagal, semuanya dibatalkan dengan rollBack() sehingga data
 * tidak pernah tersimpan setengah jalan.
 */
final class Transaksi
{
    public function __construct(private Database $db)
    {
    }

    /* --------------------------------------------------------------- simpan */

    /**
     * Simpan satu transaksi penjualan dari isi keranjang.
     *
     * @return array{0:bool,1:string,2:int} status, pesan, dan id transaksi
     */
    public function simpan(Cart $cart, int $user_id, float $bayar, string $metode = 'cash'): array
    {
        if ($cart->kosong()) {
            return [false, 'Keranjang masih kosong.', 0];
        }

        $ringkasan = $cart->ringkasan();
        $total     = $ringkasan['total'];

        if ($bayar < $total) {
            return [false, 'Uang bayar (' . rupiah($bayar) . ') kurang dari total ('
                . rupiah($total) . ').', 0];
        }

        if (!in_array($metode, ['cash', 'qris', 'debit'], true)) {
            $metode = 'cash';
        }

        try {
            $this->db->mulaiTransaksi();

            // 1. Header transaksi. no_invoice sementara dikosongkan karena
            //    formatnya butuh id yang baru ada setelah INSERT.
            $this->db->eksekusi(
                'INSERT INTO transaksi
                    (no_invoice, user_id, subtotal, diskon, pajak, total, bayar, kembalian, metode)
                 VALUES (:inv, :uid, :subtotal, :diskon, :pajak, :total, :bayar, :kembalian, :metode)',
                [
                    'inv'       => 'TMP-' . bin2hex(random_bytes(8)),
                    'uid'       => $user_id,
                    'subtotal'  => $ringkasan['subtotal'],
                    'diskon'    => $ringkasan['diskon'],
                    'pajak'     => $ringkasan['pajak'],
                    'total'     => $total,
                    'bayar'     => $bayar,
                    'kembalian' => $bayar - $total,
                    'metode'    => $metode,
                ]
            );

            $transaksi_id = $this->db->idTerakhir();

            // 2. Nomor invoice final dibentuk dari id - bukan dari MAX()+1,
            //    supaya tidak bentrok bila dua kasir menyimpan bersamaan.
            $no_invoice = $this->buatNoInvoice($transaksi_id);
            $this->db->eksekusi(
                'UPDATE transaksi SET no_invoice = :inv WHERE id = :id',
                ['inv' => $no_invoice, 'id' => $transaksi_id]
            );

            // 3. Setiap baris keranjang: simpan detail, kurangi stok, catat log.
            foreach ($cart->items() as $item) {
                $qty      = (int) $item['qty'];
                $harga    = (float) $item['harga'];
                $subtotal = $harga * $qty;

                $this->db->eksekusi(
                    'INSERT INTO detail_transaksi
                        (transaksi_id, produk_id, nama_produk, harga_satuan, qty, subtotal)
                     VALUES (:tid, :pid, :nama, :harga, :qty, :subtotal)',
                    [
                        'tid'      => $transaksi_id,
                        'pid'      => (int) $item['id'],
                        'nama'     => (string) $item['nama'],
                        'harga'    => $harga,
                        'qty'      => $qty,
                        'subtotal' => $subtotal,
                    ]
                );

                // Pengurangan stok dilakukan atomik di satu perintah UPDATE.
                // Syarat "stok >= :syarat_qty" ada di dalam WHERE, jadi tidak ada
                // celah antara membaca stok dan menuliskannya kembali
                // (race condition) walau dua kasir menyimpan pada saat sama.
                //
                // Nilai qty dipasang lewat dua placeholder berbeda meski isinya
                // sama. Prepared statement asli MySQL (EMULATE_PREPARES = false)
                // tidak mengizinkan satu nama placeholder dipakai dua kali -
                // kalau dipaksa, PDO menolak dengan SQLSTATE[HY093].
                $terpengaruh = $this->db->eksekusi(
                    'UPDATE produk SET stok = stok - :kurang
                     WHERE id = :id AND stok >= :syarat_qty',
                    [
                        'kurang'     => $qty,
                        'id'         => (int) $item['id'],
                        'syarat_qty' => $qty,
                    ]
                );

                if ($terpengaruh !== 1) {
                    // Stok ternyata sudah tidak cukup: batalkan seluruh transaksi.
                    $this->db->rollback();
                    return [false, 'Stok "' . $item['nama']
                        . '" sudah tidak mencukupi. Transaksi dibatalkan.', 0];
                }

                $this->db->eksekusi(
                    'INSERT INTO stok_log (produk_id, tipe, jumlah, keterangan)
                     VALUES (:pid, :tipe, :jumlah, :ket)',
                    [
                        'pid'    => (int) $item['id'],
                        'tipe'   => 'keluar',
                        'jumlah' => $qty,
                        'ket'    => 'Penjualan ' . $no_invoice,
                    ]
                );
            }

            // 4. Semua langkah berhasil - barulah perubahan dipermanenkan.
            $this->db->commit();

            return [true, 'Transaksi ' . $no_invoice . ' berhasil disimpan.', $transaksi_id];
        } catch (PDOException $e) {
            $this->db->rollback();
            error_log('Gagal simpan transaksi: ' . $e->getMessage());
            return [false, 'Transaksi gagal disimpan. Tidak ada data yang tersimpan '
                . 'dan stok tidak berubah. Silakan coba lagi.', 0];
        }
    }

    /** Format nomor invoice: INV-20260821-0001 */
    private function buatNoInvoice(int $id): string
    {
        return 'INV-' . date('Ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /* ---------------------------------------------------------------- baca */

    public function cariId(int $id): ?array
    {
        return $this->db->satu(
            'SELECT t.*, u.nama AS nama_kasir, u.username
             FROM transaksi t JOIN users u ON u.id = t.user_id
             WHERE t.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function detail(int $transaksi_id): array
    {
        return $this->db->semua(
            'SELECT d.*, p.kode
             FROM detail_transaksi d
             LEFT JOIN produk p ON p.id = d.produk_id
             WHERE d.transaksi_id = :id
             ORDER BY d.id ASC',
            ['id' => $transaksi_id]
        );
    }

    /**
     * Riwayat transaksi dengan filter rentang tanggal, kasir, dan pencarian
     * nomor invoice.
     */
    public function riwayat(
        string $dari = '',
        string $sampai = '',
        ?int $user_id = null,
        string $cari = ''
    ): array {
        $sql = 'SELECT t.*, u.nama AS nama_kasir,
                       (SELECT COUNT(*) FROM detail_transaksi d WHERE d.transaksi_id = t.id) AS jumlah_item
                FROM transaksi t JOIN users u ON u.id = t.user_id
                WHERE 1 = 1';
        $params = [];

        if ($dari !== '') {
            $sql .= ' AND DATE(t.waktu) >= :dari';
            $params['dari'] = $dari;
        }
        if ($sampai !== '') {
            $sql .= ' AND DATE(t.waktu) <= :sampai';
            $params['sampai'] = $sampai;
        }
        if ($user_id !== null && $user_id > 0) {
            $sql .= ' AND t.user_id = :uid';
            $params['uid'] = $user_id;
        }
        if ($cari !== '') {
            $sql .= ' AND t.no_invoice LIKE :cari';
            $params['cari'] = '%' . $cari . '%';
        }

        $sql .= ' ORDER BY t.waktu DESC, t.id DESC';

        return $this->db->semua($sql, $params);
    }

    /* -------------------------------------------------------------- laporan */

    /** Ringkasan angka untuk satu rentang tanggal. */
    public function ringkasanPenjualan(string $dari, string $sampai): array
    {
        $baris = $this->db->satu(
            'SELECT COUNT(*)                        AS jumlah_transaksi,
                    COALESCE(SUM(total), 0)         AS total_penjualan,
                    COALESCE(SUM(diskon), 0)        AS total_diskon,
                    COALESCE(AVG(total), 0)         AS rata_transaksi
             FROM transaksi
             WHERE DATE(waktu) BETWEEN :dari AND :sampai',
            ['dari' => $dari, 'sampai' => $sampai]
        );

        $item = $this->db->satu(
            'SELECT COALESCE(SUM(d.qty), 0) AS total_item
             FROM detail_transaksi d JOIN transaksi t ON t.id = d.transaksi_id
             WHERE DATE(t.waktu) BETWEEN :dari AND :sampai',
            ['dari' => $dari, 'sampai' => $sampai]
        );

        return array_merge($baris ?? [], $item ?? []);
    }

    /** Penjualan per hari - dipakai grafik dashboard. GROUP BY DATE(). */
    public function penjualanHarian(int $jumlah_hari = 7): array
    {
        return $this->db->semua(
            'SELECT DATE(waktu) AS tanggal,
                    COUNT(*)    AS jumlah_transaksi,
                    SUM(total)  AS total
             FROM transaksi
             WHERE waktu >= DATE_SUB(CURDATE(), INTERVAL :hari DAY)
             GROUP BY DATE(waktu)
             ORDER BY tanggal ASC',
            ['hari' => $jumlah_hari]
        );
    }

    /** Produk terlaris pada rentang tanggal. */
    public function produkTerlaris(string $dari, string $sampai, int $batas = 10): array
    {
        return $this->db->semua(
            'SELECT d.produk_id, d.nama_produk,
                    SUM(d.qty)      AS total_qty,
                    SUM(d.subtotal) AS total_rupiah
             FROM detail_transaksi d JOIN transaksi t ON t.id = d.transaksi_id
             WHERE DATE(t.waktu) BETWEEN :dari AND :sampai
             GROUP BY d.produk_id, d.nama_produk
             ORDER BY total_qty DESC, total_rupiah DESC
             LIMIT ' . (int) $batas,
            ['dari' => $dari, 'sampai' => $sampai]
        );
    }

    /** Rekap per kasir. */
    public function rekapKasir(string $dari, string $sampai): array
    {
        return $this->db->semua(
            'SELECT u.id, u.nama, COUNT(t.id) AS jumlah_transaksi,
                    COALESCE(SUM(t.total), 0) AS total
             FROM users u LEFT JOIN transaksi t
                  ON t.user_id = u.id AND DATE(t.waktu) BETWEEN :dari AND :sampai
             GROUP BY u.id, u.nama
             HAVING jumlah_transaksi > 0
             ORDER BY total DESC',
            ['dari' => $dari, 'sampai' => $sampai]
        );
    }

    /** Rekap metode pembayaran. */
    public function rekapMetode(string $dari, string $sampai): array
    {
        return $this->db->semua(
            'SELECT metode, COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS total
             FROM transaksi
             WHERE DATE(waktu) BETWEEN :dari AND :sampai
             GROUP BY metode ORDER BY total DESC',
            ['dari' => $dari, 'sampai' => $sampai]
        );
    }

    /** Angka-angka untuk kartu statistik dashboard. */
    public function statistikHariIni(): array
    {
        $hari_ini = date('Y-m-d');
        $hasil = $this->db->satu(
            'SELECT COUNT(*) AS transaksi, COALESCE(SUM(total), 0) AS penjualan
             FROM transaksi WHERE DATE(waktu) = :hari',
            ['hari' => $hari_ini]
        ) ?? ['transaksi' => 0, 'penjualan' => 0];

        $item = (int) $this->db->nilai(
            'SELECT COALESCE(SUM(d.qty), 0)
             FROM detail_transaksi d JOIN transaksi t ON t.id = d.transaksi_id
             WHERE DATE(t.waktu) = :hari',
            ['hari' => $hari_ini]
        );

        return [
            'transaksi' => (int) $hasil['transaksi'],
            'penjualan' => (float) $hasil['penjualan'],
            'item'      => $item,
        ];
    }
}
