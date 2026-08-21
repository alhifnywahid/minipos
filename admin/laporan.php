<?php
declare(strict_types=1);

/**
 * Laporan penjualan lengkap untuk satu rentang tanggal.
 *
 * Halaman ini menggabungkan empat query agregat: ringkasan, penjualan harian,
 * produk terlaris, rekap kasir, dan rekap metode pembayaran. Semuanya memakai
 * GROUP BY di sisi basis data, bukan dihitung di PHP - inilah bukti bahwa
 * pengolahan data dilakukan oleh program basis datanya.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibAdmin();

$transaksi_model = new Transaksi($db);

/* ---------------------------------------------------------------- filter */
$pola_tanggal = '/^\d{4}-\d{2}-\d{2}$/';

$dari   = get('dari', date('Y-m-01'));
$sampai = get('sampai', date('Y-m-d'));

// Nilai yang tidak berbentuk tanggal dikembalikan ke bawaan, bukan diteruskan.
if (!preg_match($pola_tanggal, $dari)) {
    $dari = date('Y-m-01');
}
if (!preg_match($pola_tanggal, $sampai)) {
    $sampai = date('Y-m-d');
}

// Tanggal terbalik ditukar supaya BETWEEN tidak pernah kosong tanpa sebab.
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

/* ----------------------------------------------------------------- query */
$ringkasan = $transaksi_model->ringkasanPenjualan($dari, $sampai);
$terlaris  = $transaksi_model->produkTerlaris($dari, $sampai, 10);
$kasir     = $transaksi_model->rekapKasir($dari, $sampai);
$metode    = $transaksi_model->rekapMetode($dari, $sampai);

$jumlah_transaksi = (int)   ($ringkasan['jumlah_transaksi'] ?? 0);
$total_penjualan  = (float) ($ringkasan['total_penjualan']  ?? 0);
$total_diskon     = (float) ($ringkasan['total_diskon']     ?? 0);
$rata_transaksi   = (float) ($ringkasan['rata_transaksi']   ?? 0);
$total_item       = (int)   ($ringkasan['total_item']       ?? 0);

// Jumlah hari pada rentang, dipakai untuk lebar grafik harian.
$selisih_hari = (int) floor((strtotime($sampai) - strtotime($dari)) / 86400) + 1;
$hari_grafik  = max(1, min($selisih_hari, 90));

$total_metode = 0.0;
foreach ($metode as $m) {
    $total_metode += (float) $m['total'];
}

$query_export = 'dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai) . '&kasir=0';

$judul    = 'Laporan Penjualan';
$subjudul = tanggal_id($dari) . ' – ' . tanggal_id($sampai) . ' · ' . angka($selisih_hari) . ' hari';
$pakai_chartjs = true;
$aksi_html =
    '<a href="' . e(base_url('api/export-csv.php?' . $query_export)) . '" class="btn btn-outline">Export CSV</a>'
  . '<button onclick="window.print()" class="btn btn-primary">Cetak Laporan</button>';

require __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">

  <!-- ============================== FILTER ============================== -->
  <div class="card no-print">
    <div class="card-body pt-0">
      <form method="get" class="flex flex-wrap items-end gap-2">
        <div class="w-40">
          <label class="label" for="dari">Dari tanggal</label>
          <input class="input" type="date" id="dari" name="dari" value="<?= e($dari) ?>">
        </div>
        <div class="w-40">
          <label class="label" for="sampai">Sampai tanggal</label>
          <input class="input" type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Tampilkan</button>

        <span class="mx-1 hidden h-8 w-px bg-border sm:block"></span>

        <!-- Pintasan rentang yang paling sering dipakai -->
        <a class="btn btn-ghost btn-sm"
           href="?dari=<?= e(date('Y-m-d')) ?>&sampai=<?= e(date('Y-m-d')) ?>">Hari ini</a>
        <a class="btn btn-ghost btn-sm"
           href="?dari=<?= e(date('Y-m-d', strtotime('-6 day'))) ?>&sampai=<?= e(date('Y-m-d')) ?>">7 hari</a>
        <a class="btn btn-ghost btn-sm"
           href="?dari=<?= e(date('Y-m-01')) ?>&sampai=<?= e(date('Y-m-d')) ?>">Bulan ini</a>
        <a class="btn btn-ghost btn-sm"
           href="?dari=<?= e(date('Y-m-01', strtotime('first day of last month'))) ?>&sampai=<?= e(date('Y-m-t', strtotime('last day of last month'))) ?>">Bulan lalu</a>
      </form>
    </div>
  </div>

  <!-- Kepala khusus hasil cetak -->
  <div class="hidden print:block">
    <p class="text-base font-semibold"><?= e(POS_NAMA_TOKO) ?></p>
    <p class="text-xs"><?= e(POS_ALAMAT_TOKO) ?> · Telp. <?= e(POS_TELP_TOKO) ?></p>
    <p class="mt-2 text-sm font-semibold">Laporan Penjualan</p>
    <p class="text-xs">Periode <?= e(tanggal_id($dari)) ?> sampai <?= e(tanggal_id($sampai)) ?></p>
    <p class="text-xs">Dicetak <?= e(tanggal_id(date('Y-m-d'), true)) ?> oleh <?= e($auth->nama()) ?></p>
  </div>

  <!-- ============================ RINGKASAN ============================ -->
  <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5 stagger">
    <div class="stat">
      <p class="stat-label">Total penjualan</p>
      <p class="stat-value text-primary"><?= e(rupiah($total_penjualan)) ?></p>
      <p class="stat-hint">bersih setelah diskon</p>
    </div>
    <div class="stat">
      <p class="stat-label">Jumlah transaksi</p>
      <p class="stat-value"><?= e(angka($jumlah_transaksi)) ?></p>
      <p class="stat-hint">
        <?= $selisih_hari > 0 ? e(angka(round($jumlah_transaksi / $selisih_hari, 1))) : '0' ?> per hari
      </p>
    </div>
    <div class="stat">
      <p class="stat-label">Item terjual</p>
      <p class="stat-value"><?= e(angka($total_item)) ?></p>
      <p class="stat-hint">
        <?= $jumlah_transaksi > 0 ? e(angka(round($total_item / $jumlah_transaksi, 1))) : '0' ?> item per transaksi
      </p>
    </div>
    <div class="stat">
      <p class="stat-label">Rata-rata transaksi</p>
      <p class="stat-value"><?= e(rupiah($rata_transaksi)) ?></p>
      <p class="stat-hint">rata-rata nilai per transaksi</p>
    </div>
    <div class="stat">
      <p class="stat-label">Total diskon</p>
      <p class="stat-value <?= $total_diskon > 0 ? 'text-accent-foreground' : '' ?>"><?= e(rupiah($total_diskon)) ?></p>
      <p class="stat-hint">
        <?php if ($total_penjualan + $total_diskon > 0): ?>
          <?= e(angka(round($total_diskon / ($total_penjualan + $total_diskon) * 100, 1))) ?>% dari penjualan kotor
        <?php else: ?>
          tidak ada diskon
        <?php endif; ?>
      </p>
    </div>
  </div>

  <?php if ($jumlah_transaksi === 0): ?>
    <div class="card">
      <div class="card-body py-14 text-center">
        <svg class="mx-auto size-10 text-muted-foreground/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        <p class="mt-3 text-sm font-medium">Belum ada transaksi pada rentang ini</p>
        <p class="mt-1 text-xs text-muted-foreground">
          Coba pilih rentang tanggal lain, atau catat transaksi lewat halaman kasir.
        </p>
        <a href="<?= e(base_url('kasir/index.php')) ?>" class="btn btn-primary mt-4">Buka Kasir</a>
      </div>
    </div>
  <?php else: ?>

  <!-- ========================== GRAFIK HARIAN ========================== -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Tren Penjualan Harian</div>
      <div class="card-desc">Maksimal 90 hari terakhir dari rentang tanggal yang dipilih</div>
    </div>
    <div class="card-body">
      <div class="h-72"><canvas id="grafik-laporan"></canvas></div>
    </div>
  </div>

  <div class="grid gap-4 xl:grid-cols-2">

    <!-- ========================= PRODUK TERLARIS ========================= -->
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">10 Produk Terlaris</div>
        <div class="card-desc">Urut berdasarkan jumlah unit terjual</div>
      </div>
      <div class="card-body pt-0">
        <?php if ($terlaris === []): ?>
          <p class="py-8 text-center text-xs text-muted-foreground">Belum ada produk terjual.</p>
        <?php else: ?>
          <div class="table-wrap ring-0">
            <table class="table">
              <thead>
                <tr>
                  <th class="w-8 text-right">#</th>
                  <th>Produk</th>
                  <th class="text-right">Qty</th>
                  <th class="text-right">Nilai</th>
                  <th class="text-right">Kontribusi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($terlaris as $i => $t): ?>
                  <?php $nilai = (float) $t['total_rupiah']; ?>
                  <tr>
                    <td class="table-num text-muted-foreground"><?= $i + 1 ?></td>
                    <td class="font-medium"><?= e($t['nama_produk']) ?></td>
                    <td class="table-num"><?= e(angka((int) $t['total_qty'])) ?></td>
                    <td class="table-num"><?= e(rupiah($nilai)) ?></td>
                    <td class="table-num text-muted-foreground">
                      <?= $total_penjualan > 0 ? e(angka(round($nilai / $total_penjualan * 100, 1))) . '%' : '–' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ============================ REKAP KASIR ============================ -->
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Kinerja Kasir</div>
        <div class="card-desc">Hanya kasir yang punya transaksi pada rentang ini</div>
      </div>
      <div class="card-body pt-0">
        <?php if ($kasir === []): ?>
          <p class="py-8 text-center text-xs text-muted-foreground">Belum ada kasir yang bertransaksi.</p>
        <?php else: ?>
          <div class="table-wrap ring-0">
            <table class="table">
              <thead>
                <tr>
                  <th>Kasir</th>
                  <th class="text-right">Transaksi</th>
                  <th class="text-right">Total Penjualan</th>
                  <th class="text-right">Rata-rata</th>
                  <th class="text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($kasir as $k): ?>
                  <?php
                  $jml   = (int) $k['jumlah_transaksi'];
                  $total = (float) $k['total'];
                  ?>
                  <tr>
                    <td class="font-medium"><?= e($k['nama']) ?></td>
                    <td class="table-num"><?= e(angka($jml)) ?></td>
                    <td class="table-num font-semibold"><?= e(rupiah($total)) ?></td>
                    <td class="table-num text-muted-foreground">
                      <?= e(rupiah($jml > 0 ? $total / $jml : 0)) ?>
                    </td>
                    <td class="text-right">
                      <a class="btn btn-ghost btn-sm no-print"
                         href="<?= e(base_url('kasir/riwayat.php?dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai) . '&kasir=' . (int) $k['id'])) ?>">
                        Rinci
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ======================== METODE PEMBAYARAN ======================== -->
  <div class="card">
    <div class="card-header border-b border-border pb-3">
      <div class="card-title">Metode Pembayaran</div>
      <div class="card-desc">Perbandingan nilai transaksi per metode</div>
    </div>
    <div class="card-body pt-0">
      <?php if ($metode === []): ?>
        <p class="py-8 text-center text-xs text-muted-foreground">Belum ada data metode pembayaran.</p>
      <?php else: ?>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <?php foreach ($metode as $m): ?>
            <?php
            $total  = (float) $m['total'];
            $persen = $total_metode > 0 ? $total / $total_metode * 100 : 0;
            ?>
            <div class="rounded-lg bg-muted/50 p-3 ring-1 ring-border">
              <div class="flex items-center justify-between gap-2">
                <span class="badge badge-primary"><?= e(strtoupper($m['metode'])) ?></span>
                <span class="font-mono text-[0.625rem] text-muted-foreground"><?= e(angka(round($persen, 1))) ?>%</span>
              </div>
              <p class="money mt-2 text-sm font-semibold"><?= e(rupiah($total)) ?></p>
              <p class="text-[0.625rem] text-muted-foreground"><?= e(angka((int) $m['jumlah'])) ?> transaksi</p>
              <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-border">
                <div class="h-full rounded-full bg-primary" style="width: <?= round($persen) ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php endif; ?>

  <!-- Tanda tangan hanya muncul pada hasil cetak -->
  <div class="hidden print:block print:mt-10">
    <div class="flex justify-between gap-8 text-xs">
      <div class="text-center">
        <p>Dibuat oleh,</p>
        <p class="mt-12 border-t border-current px-6 pt-1"><?= e($auth->nama()) ?></p>
      </div>
      <div class="text-center">
        <p>Disetujui oleh,</p>
        <p class="mt-12 border-t border-current px-6 pt-1">Pemilik Toko</p>
      </div>
    </div>
  </div>

</div>

<?php if ($jumlah_transaksi > 0): ?>
<script>
(function () {
  'use strict';

  var url = '<?= e(base_url('api/laporan.php?jenis=harian&hari=' . $hari_grafik)) ?>';

  fetch(url, { headers: { 'Accept': 'application/json' } })
    .then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.json();
    })
    .then(gambar)
    .catch(function (err) {
      // Rincian galat hanya ke console, bukan ke layar - pemakai aplikasi tidak
      // perlu membaca pesan teknis.
      console.error('Gagal memuat data grafik:', err);
      var k = document.getElementById('grafik-laporan');
      if (k) {
        k.outerHTML = '<p class="py-14 text-center text-xs text-destructive">'
          + 'Grafik penjualan belum bisa dimuat. Coba muat ulang halaman ini.</p>';
      }
    });

  function gambar(data) {
    var kanvas = document.getElementById('grafik-laporan');
    if (!kanvas || !window.Chart) { return; }

    var gelap = document.documentElement.classList.contains('dark');
    var garis = gelap ? 'rgba(255,255,255,0.10)' : 'rgba(0,0,0,0.08)';
    var teks  = gelap ? 'rgba(255,255,255,0.62)' : 'rgba(0,0,0,0.55)';

    new Chart(kanvas.getContext('2d'), {
      data: {
        labels: data.labels,
        datasets: [
          {
            type: 'bar',
            label: 'Penjualan',
            data: data.nilai,
            backgroundColor: 'oklch(0.62 0.21 18 / 0.75)',
            hoverBackgroundColor: 'oklch(0.62 0.21 18)',
            borderRadius: 4,
            maxBarThickness: 26,
            yAxisID: 'y',
            order: 2
          },
          {
            type: 'line',
            label: 'Jumlah transaksi',
            data: data.transaksi,
            borderColor: 'oklch(0.55 0.12 145)',
            backgroundColor: 'oklch(0.55 0.12 145)',
            borderWidth: 2,
            pointRadius: 2.5,
            tension: 0.35,
            yAxisID: 'y2',
            order: 1
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: {
            position: 'bottom',
            labels: { color: teks, boxWidth: 10, boxHeight: 10, font: { size: 10 }, usePointStyle: true }
          },
          tooltip: {
            padding: 10,
            callbacks: {
              label: function (item) {
                if (item.dataset.yAxisID === 'y2') {
                  return 'Transaksi: ' + item.raw;
                }
                return 'Penjualan: Rp ' + Number(item.raw).toLocaleString('id-ID');
              }
            }
          }
        },
        scales: {
          x: { grid: { display: false }, ticks: { color: teks, font: { size: 9 }, maxRotation: 0, autoSkip: true } },
          y: {
            beginAtZero: true,
            grid: { color: garis },
            border: { display: false },
            ticks: {
              color: teks,
              font: { size: 10 },
              callback: function (v) {
                if (v >= 1000000) { return (v / 1000000).toLocaleString('id-ID') + ' jt'; }
                if (v >= 1000)    { return (v / 1000).toLocaleString('id-ID') + ' rb'; }
                return v;
              }
            }
          },
          y2: {
            position: 'right',
            beginAtZero: true,
            grid: { display: false },
            border: { display: false },
            ticks: { color: teks, font: { size: 10 }, precision: 0 }
          }
        }
      }
    });
  }
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
