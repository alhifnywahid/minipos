<?php
declare(strict_types=1);

/**
 * Export riwayat transaksi ke berkas CSV.
 *
 * Dipanggil dari halaman riwayat kasir dan laporan admin. Data ditulis dengan
 * fputcsv() ke php://output supaya tidak ada berkas sementara di server dan
 * tidak ada penggabungan string manual yang bisa merusak format.
 *
 * Parameter:
 *   ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD&kasir=<id>&cari=<no_invoice>&rinci=1
 *   rinci=1 menghasilkan satu baris per item, bukan satu baris per transaksi.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

/**
 * Menulis satu baris CSV.
 *
 * Parameter $escape diisi eksplisit dengan string kosong karena sejak PHP 8.4
 * nilai bawaannya sudah usang, dan mekanisme escape backslash yang lama justru
 * bukan CSV yang sah (RFC 4180 hanya mengenal tanda kutip ganda).
 */
function baris($berkas, array $kolom): void
{
    fputcsv($berkas, $kolom, ',', '"', '');
}

$transaksi_model = new Transaksi($db);

/* ---------------------------------------------------------------- filter */
$pola_tanggal = '/^\d{4}-\d{2}-\d{2}$/';

$dari   = get('dari', date('Y-m-01'));
$sampai = get('sampai', date('Y-m-d'));

if (!preg_match($pola_tanggal, $dari)) {
    $dari = date('Y-m-01');
}
if (!preg_match($pola_tanggal, $sampai)) {
    $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$cari  = get('cari');
$rinci = get('rinci') === '1';

// Kasir selalu dibatasi pada datanya sendiri, sama seperti di halaman riwayat.
// Tanpa pembatasan ini, endpoint export jadi celah untuk melihat data orang lain.
$filter_user = $auth->adalahAdmin() ? (int) get('kasir', '0') : $auth->id();

$daftar = $transaksi_model->riwayat($dari, $sampai, $filter_user ?: null, $cari);

/* ------------------------------------------------------------ kirim berkas */
$nama_berkas = sprintf(
    'transaksi-%s-%s-%s%s.csv',
    $dari,
    $sampai,
    $rinci ? 'rinci' : 'ringkas',
    $filter_user > 0 ? '-kasir' . $filter_user : ''
);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_berkas . '"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$keluaran = fopen('php://output', 'wb');

// BOM UTF-8 supaya Excel di Windows membaca "Rp" dan huruf beraksen dengan benar.
fwrite($keluaran, "\xEF\xBB\xBF");

// --- Kepala berkas: konteks laporan, bukan bagian dari tabel data ---------
baris($keluaran, [POS_NAMA_TOKO]);
baris($keluaran, ['Laporan Transaksi ' . ($rinci ? '(rinci per item)' : '(ringkas per transaksi)')]);
baris($keluaran, ['Periode', $dari . ' s/d ' . $sampai]);
baris($keluaran, ['Diekspor', date('Y-m-d H:i:s'), 'oleh', $auth->nama()]);
baris($keluaran, []);

if ($rinci) {
    /* --------------------------------------------------- satu baris per item */
    baris($keluaran, [
        'No. Invoice', 'Tanggal', 'Jam', 'Kasir', 'Kode Produk', 'Nama Produk',
        'Qty', 'Harga Satuan', 'Subtotal Item', 'Metode',
    ]);

    $total_qty = 0;
    $total_nilai = 0.0;

    foreach ($daftar as $t) {
        foreach ($transaksi_model->detail((int) $t['id']) as $d) {
            baris($keluaran, [
                $t['no_invoice'],
                date('Y-m-d', strtotime($t['waktu'])),
                date('H:i:s', strtotime($t['waktu'])),
                $t['nama_kasir'],
                $d['kode'] ?? '',
                $d['nama_produk'],
                (int) $d['qty'],
                number_format((float) $d['harga_satuan'], 2, '.', ''),
                number_format((float) $d['subtotal'], 2, '.', ''),
                strtoupper($t['metode']),
            ]);

            $total_qty   += (int) $d['qty'];
            $total_nilai += (float) $d['subtotal'];
        }
    }

    baris($keluaran, []);
    baris($keluaran, ['TOTAL', '', '', '', '', '', $total_qty, '', number_format($total_nilai, 2, '.', ''), '']);
} else {
    /* ---------------------------------------------- satu baris per transaksi */
    baris($keluaran, [
        'No. Invoice', 'Tanggal', 'Jam', 'Kasir', 'Jumlah Item',
        'Subtotal', 'Diskon', 'Pajak', 'Total', 'Bayar', 'Kembalian', 'Metode',
    ]);

    $jumlah_transaksi = 0;
    $total_subtotal = $total_diskon = $total_pajak = $total_akhir = 0.0;

    foreach ($daftar as $t) {
        baris($keluaran, [
            $t['no_invoice'],
            date('Y-m-d', strtotime($t['waktu'])),
            date('H:i:s', strtotime($t['waktu'])),
            $t['nama_kasir'],
            (int) $t['jumlah_item'],
            number_format((float) $t['subtotal'], 2, '.', ''),
            number_format((float) $t['diskon'], 2, '.', ''),
            number_format((float) $t['pajak'], 2, '.', ''),
            number_format((float) $t['total'], 2, '.', ''),
            number_format((float) $t['bayar'], 2, '.', ''),
            number_format((float) $t['kembalian'], 2, '.', ''),
            strtoupper($t['metode']),
        ]);

        $jumlah_transaksi++;
        $total_subtotal += (float) $t['subtotal'];
        $total_diskon   += (float) $t['diskon'];
        $total_pajak    += (float) $t['pajak'];
        $total_akhir    += (float) $t['total'];
    }

    baris($keluaran, []);
    baris($keluaran, [
        'TOTAL', '', '', $jumlah_transaksi . ' transaksi', '',
        number_format($total_subtotal, 2, '.', ''),
        number_format($total_diskon, 2, '.', ''),
        number_format($total_pajak, 2, '.', ''),
        number_format($total_akhir, 2, '.', ''),
        '', '', '',
    ]);
}

fclose($keluaran);
exit;
