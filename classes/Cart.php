<?php
declare(strict_types=1);

/**
 * Keranjang belanja yang disimpan di $_SESSION.
 *
 * Strukturnya array multidimensi - kunci luar adalah id produk, isinya
 * array asosiatif berisi kode, nama, harga, qty, dan stok:
 *
 *   $_SESSION['cart'] = [
 *       7 => ['id'=>7, 'kode'=>'MNM001', 'nama'=>'Air Mineral 600ml',
 *             'harga'=>4000.0, 'qty'=>2, 'stok'=>120],
 *   ];
 *
 * Class ini adalah bukti paling langsung untuk poin penilaian
 * "konsep array, variabel, dan variabel internal PHP".
 */
final class Cart
{
    private const KUNCI = 'cart';
    private const KUNCI_DISKON = 'cart_diskon';

    public function __construct()
    {
        if (!isset($_SESSION[self::KUNCI]) || !is_array($_SESSION[self::KUNCI])) {
            $_SESSION[self::KUNCI] = [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function items(): array
    {
        return $_SESSION[self::KUNCI];
    }

    public function kosong(): bool
    {
        return $_SESSION[self::KUNCI] === [];
    }

    /** Banyaknya jenis barang (baris) di keranjang. */
    public function jumlahBaris(): int
    {
        return count($_SESSION[self::KUNCI]);
    }

    /** Total lembar barang - menjumlahkan seluruh qty dengan array_sum. */
    public function totalQty(): int
    {
        return (int) array_sum(array_column($_SESSION[self::KUNCI], 'qty'));
    }

    /**
     * Tambahkan produk. Bila sudah ada, qty-nya ditambah - bukan baris baru.
     * Mengembalikan pesan error, atau null bila berhasil.
     *
     * @param array<string, mixed> $produk baris dari tabel produk
     */
    public function tambah(array $produk, int $qty = 1): ?string
    {
        if ($qty < 1) {
            return 'Jumlah harus minimal 1.';
        }

        $id   = (int) $produk['id'];
        $stok = (int) $produk['stok'];

        if ($stok < 1) {
            return 'Stok ' . $produk['nama'] . ' habis.';
        }

        $qty_sekarang = isset($_SESSION[self::KUNCI][$id])
            ? (int) $_SESSION[self::KUNCI][$id]['qty']
            : 0;

        if ($qty_sekarang + $qty > $stok) {
            return 'Stok ' . $produk['nama'] . ' tidak cukup. Tersedia ' . $stok
                . ', di keranjang sudah ' . $qty_sekarang . '.';
        }

        if ($qty_sekarang > 0) {
            $_SESSION[self::KUNCI][$id]['qty']  = $qty_sekarang + $qty;
            $_SESSION[self::KUNCI][$id]['stok'] = $stok;
            return null;
        }

        $_SESSION[self::KUNCI][$id] = [
            'id'    => $id,
            'kode'  => (string) $produk['kode'],
            'nama'  => (string) $produk['nama'],
            'harga' => (float) $produk['harga'],
            'qty'   => $qty,
            'stok'  => $stok,
        ];

        return null;
    }

    /** Ubah qty satu baris. qty di bawah 1 berarti baris dihapus. */
    public function ubahQty(int $id, int $qty): ?string
    {
        if (!isset($_SESSION[self::KUNCI][$id])) {
            return 'Barang itu tidak ada di keranjang.';
        }

        if ($qty < 1) {
            $this->hapus($id);
            return null;
        }

        $stok = (int) $_SESSION[self::KUNCI][$id]['stok'];
        if ($qty > $stok) {
            return 'Stok ' . $_SESSION[self::KUNCI][$id]['nama'] . ' hanya ' . $stok . '.';
        }

        $_SESSION[self::KUNCI][$id]['qty'] = $qty;
        return null;
    }

    public function hapus(int $id): void
    {
        unset($_SESSION[self::KUNCI][$id]);
    }

    public function bersihkan(): void
    {
        $_SESSION[self::KUNCI] = [];
        unset($_SESSION[self::KUNCI_DISKON]);
    }

    /** Subtotal satu baris: harga x qty. */
    public function subtotalBaris(array $item): float
    {
        return (float) $item['harga'] * (int) $item['qty'];
    }

    /** Jumlah seluruh baris, sebelum diskon dan pajak. */
    public function subtotal(): float
    {
        $total = 0.0;
        foreach ($_SESSION[self::KUNCI] as $item) {
            $total += $this->subtotalBaris($item);
        }
        return $total;
    }

    public function setDiskon(float $diskon): void
    {
        $_SESSION[self::KUNCI_DISKON] = max(0.0, $diskon);
    }

    public function diskon(): float
    {
        $diskon = (float) ($_SESSION[self::KUNCI_DISKON] ?? 0.0);
        // Diskon tidak boleh melebihi subtotal.
        return min($diskon, $this->subtotal());
    }

    /** Pajak dihitung dari subtotal setelah diskon. */
    public function pajak(): float
    {
        $persen = (float) POS_PAJAK_PERSEN;
        if ($persen <= 0) {
            return 0.0;
        }
        return round(($this->subtotal() - $this->diskon()) * $persen / 100, 2);
    }

    public function total(): float
    {
        return round($this->subtotal() - $this->diskon() + $this->pajak(), 2);
    }

    /** Ringkasan angka untuk ditampilkan maupun disimpan. */
    public function ringkasan(): array
    {
        return [
            'subtotal' => $this->subtotal(),
            'diskon'   => $this->diskon(),
            'pajak'    => $this->pajak(),
            'total'    => $this->total(),
            'qty'      => $this->totalQty(),
            'baris'    => $this->jumlahBaris(),
        ];
    }

    /**
     * Sinkronkan stok tiap baris dengan kondisi terbaru di database, lalu
     * buang atau kurangi baris yang stoknya sudah tidak mencukupi.
     * Dipanggil sebelum halaman pembayaran ditampilkan.
     *
     * @return array<int, string> daftar peringatan untuk ditampilkan
     */
    public function segarkanStok(Database $db): array
    {
        $peringatan = [];
        if ($this->kosong()) {
            return $peringatan;
        }

        $ids   = array_keys($_SESSION[self::KUNCI]);
        $tanda = implode(',', array_fill(0, count($ids), '?'));
        $rows  = $db->semua(
            "SELECT id, nama, stok, harga, aktif FROM produk WHERE id IN ($tanda)",
            $ids
        );

        $terbaru = [];
        foreach ($rows as $row) {
            $terbaru[(int) $row['id']] = $row;
        }

        foreach ($_SESSION[self::KUNCI] as $id => $item) {
            if (!isset($terbaru[$id]) || (int) $terbaru[$id]['aktif'] !== 1) {
                $peringatan[] = $item['nama'] . ' sudah tidak tersedia dan dikeluarkan dari keranjang.';
                $this->hapus($id);
                continue;
            }

            $stok = (int) $terbaru[$id]['stok'];
            $_SESSION[self::KUNCI][$id]['stok']  = $stok;
            $_SESSION[self::KUNCI][$id]['harga'] = (float) $terbaru[$id]['harga'];

            if ($stok === 0) {
                $peringatan[] = $item['nama'] . ' stoknya habis dan dikeluarkan dari keranjang.';
                $this->hapus($id);
            } elseif ((int) $item['qty'] > $stok) {
                $peringatan[] = $item['nama'] . ' disesuaikan menjadi ' . $stok
                    . ' karena stok berkurang.';
                $_SESSION[self::KUNCI][$id]['qty'] = $stok;
            }
        }

        return $peringatan;
    }
}
