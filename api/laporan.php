<?php
declare(strict_types=1);

/**
 * Endpoint JSON untuk grafik dan ringkasan laporan.
 *
 * Memisahkan data dari tampilan: halaman dashboard memanggil endpoint ini
 * dengan fetch(), lalu Chart.js menggambar dari hasilnya. Ini contoh konkret
 * "mengintegrasikan sebuah basis data dengan sebuah situs web".
 *
 * Jenis yang tersedia:
 *   ?jenis=harian&hari=7           penjualan per hari
 *   ?jenis=terlaris&dari=&sampai=  produk terlaris
 *   ?jenis=metode&dari=&sampai=    rekap metode pembayaran
 *   ?jenis=kasir&dari=&sampai=     rekap per kasir
 */

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
// Endpoint ini hanya untuk halaman aplikasi sendiri, jangan disimpan cache.
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/** Kirim JSON lalu hentikan skrip. */
function balas(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Endpoint tetap memerlukan login - data penjualan bukan data publik.
if (!$auth->sudahLogin()) {
    balas(['error' => 'Perlu login terlebih dahulu.'], 401);
}

$transaksi_model = new Transaksi($db);

$jenis  = get('jenis', 'harian');
$dari   = get('dari', date('Y-m-01'));
$sampai = get('sampai', date('Y-m-d'));

// Validasi format tanggal supaya nilai aneh tidak masuk ke query.
$pola_tanggal = '/^\d{4}-\d{2}-\d{2}$/';
if (!preg_match($pola_tanggal, $dari) || !preg_match($pola_tanggal, $sampai)) {
    balas(['error' => 'Format tanggal harus YYYY-MM-DD.'], 400);
}

try {
    switch ($jenis) {

        // --- Penjualan harian untuk grafik garis -------------------------
        case 'harian': {
            $hari = (int) get('hari', '7');
            $hari = max(1, min($hari, 90));   // batasi 1–90 hari

            $baris = $transaksi_model->penjualanHarian($hari);

            // Isi tanggal yang tidak punya transaksi dengan nol, supaya
            // garis grafik tidak melompati hari yang kosong.
            $per_tanggal = [];
            foreach ($baris as $b) {
                $per_tanggal[$b['tanggal']] = $b;
            }

            $labels = $nilai = $transaksi = $tanggal_penuh = [];
            for ($i = $hari - 1; $i >= 0; $i--) {
                $tgl = date('Y-m-d', strtotime("-$i day"));
                $labels[]        = tanggal_id($tgl);
                $tanggal_penuh[] = $tgl;
                $nilai[]         = (float) ($per_tanggal[$tgl]['total'] ?? 0);
                $transaksi[]     = (int) ($per_tanggal[$tgl]['jumlah_transaksi'] ?? 0);
            }

            balas([
                'jenis'     => 'harian',
                'hari'      => $hari,
                'labels'    => $labels,
                'tanggal'   => $tanggal_penuh,
                'nilai'     => $nilai,
                'transaksi' => $transaksi,
                'total'     => array_sum($nilai),
            ]);
        }

        // --- Produk terlaris --------------------------------------------
        case 'terlaris': {
            $batas = max(1, min((int) get('batas', '10'), 50));
            $baris = $transaksi_model->produkTerlaris($dari, $sampai, $batas);

            balas([
                'jenis'  => 'terlaris',
                'dari'   => $dari,
                'sampai' => $sampai,
                'labels' => array_column($baris, 'nama_produk'),
                'qty'    => array_map('intval', array_column($baris, 'total_qty')),
                'rupiah' => array_map('floatval', array_column($baris, 'total_rupiah')),
            ]);
        }

        // --- Rekap metode pembayaran ------------------------------------
        case 'metode': {
            $baris = $transaksi_model->rekapMetode($dari, $sampai);

            balas([
                'jenis'  => 'metode',
                'dari'   => $dari,
                'sampai' => $sampai,
                'labels' => array_map('strtoupper', array_column($baris, 'metode')),
                'jumlah' => array_map('intval', array_column($baris, 'jumlah')),
                'total'  => array_map('floatval', array_column($baris, 'total')),
            ]);
        }

        // --- Rekap per kasir (hanya admin) ------------------------------
        case 'kasir': {
            if (!$auth->adalahAdmin()) {
                balas(['error' => 'Hanya administrator yang boleh membuka rekap kasir.'], 403);
            }

            $baris = $transaksi_model->rekapKasir($dari, $sampai);

            balas([
                'jenis'  => 'kasir',
                'dari'   => $dari,
                'sampai' => $sampai,
                'labels' => array_column($baris, 'nama'),
                'jumlah' => array_map('intval', array_column($baris, 'jumlah_transaksi')),
                'total'  => array_map('floatval', array_column($baris, 'total')),
            ]);
        }

        default:
            balas(['error' => 'Jenis laporan "' . $jenis . '" tidak dikenali.'], 400);
    }
} catch (Throwable $e) {
    error_log('api/laporan.php: ' . $e->getMessage());
    balas(['error' => 'Terjadi kesalahan saat mengambil data laporan.'], 500);
}
