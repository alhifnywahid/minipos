<?php
declare(strict_types=1);

/**
 * Dashboard admin: kartu statistik, grafik penjualan 7 hari, produk terlaris,
 * dan peringatan stok menipis.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibAdmin();

$transaksi_model = new Transaksi($db);
$produk_model    = new Produk($db);

$statistik    = $transaksi_model->statistikHariIni();
$stok_menipis = $produk_model->stokMenipis();
$terlaris     = $transaksi_model->produkTerlaris(date('Y-m-01'), date('Y-m-d'), 5);
$harian       = $transaksi_model->penjualanHarian(7);

$jumlah_produk    = $produk_model->jumlahProduk();
$nilai_persediaan = $produk_model->nilaiPersediaan();

$bulan_ini = $transaksi_model->ringkasanPenjualan(date('Y-m-01'), date('Y-m-d'));

$judul    = 'Dashboard';
$subjudul = 'Ringkasan ' . tanggal_id(date('Y-m-d'));
$pakai_chartjs = true;
$aksi_html = '<a href="' . e(base_url('kasir/index.php')) . '" class="btn btn-primary">Buka Kasir</a>';

require __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">

  <!-- ========================= KARTU STATISTIK ========================= -->
  <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4 stagger">
    <div class="stat">
      <div class="flex items-start justify-between gap-2">
        <p class="stat-label">Penjualan hari ini</p>
        <span class="grid size-7 shrink-0 place-items-center rounded-md bg-primary/12 text-primary">
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </span>
      </div>
      <p class="stat-value text-primary"><?= e(rupiah($statistik['penjualan'])) ?></p>
      <p class="stat-hint"><?= e(angka($statistik['transaksi'])) ?> transaksi · <?= e(angka($statistik['item'])) ?> item</p>
    </div>

    <div class="stat">
      <div class="flex items-start justify-between gap-2">
        <p class="stat-label">Penjualan bulan ini</p>
        <span class="grid size-7 shrink-0 place-items-center rounded-md bg-accent text-accent-foreground">
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
        </span>
      </div>
      <p class="stat-value"><?= e(rupiah((float) ($bulan_ini['total_penjualan'] ?? 0))) ?></p>
      <p class="stat-hint">
        <?= e(angka((int) ($bulan_ini['jumlah_transaksi'] ?? 0))) ?> transaksi ·
        rata-rata <?= e(rupiah((float) ($bulan_ini['rata_transaksi'] ?? 0))) ?>
      </p>
    </div>

    <div class="stat">
      <div class="flex items-start justify-between gap-2">
        <p class="stat-label">Produk aktif</p>
        <span class="grid size-7 shrink-0 place-items-center rounded-md bg-muted text-muted-foreground">
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
        </span>
      </div>
      <p class="stat-value"><?= e(angka($jumlah_produk)) ?></p>
      <p class="stat-hint">nilai persediaan <?= e(rupiah($nilai_persediaan)) ?></p>
    </div>

    <div class="stat <?= $stok_menipis !== [] ? 'ring-warning/40' : '' ?>">
      <div class="flex items-start justify-between gap-2">
        <p class="stat-label">Stok menipis</p>
        <span class="grid size-7 shrink-0 place-items-center rounded-md <?= $stok_menipis !== [] ? 'text-warning' : 'bg-muted text-muted-foreground' ?>"
              <?= $stok_menipis !== [] ? 'style="background: color-mix(in oklab, var(--warning) 14%, transparent)"' : '' ?>>
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
      </div>
      <p class="stat-value <?= $stok_menipis !== [] ? 'text-warning' : '' ?>"><?= e(angka(count($stok_menipis))) ?></p>
      <p class="stat-hint">
        <?php if ($stok_menipis === []): ?>
          semua stok masih aman
        <?php else: ?>
          produk perlu segera ditambah
        <?php endif; ?>
      </p>
    </div>
  </div>

  <div class="grid gap-4 xl:grid-cols-[1.6fr_1fr]">

    <!-- ========================= GRAFIK 7 HARI ========================= -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Penjualan 7 Hari Terakhir</div>
        <div class="card-desc">Total penjualan per hari selama sepekan terakhir</div>
      </div>
      <div class="card-body">
        <?php if ($harian === []): ?>
          <div class="py-12 text-center">
            <p class="text-xs text-muted-foreground">Belum ada transaksi untuk digrafikkan.</p>
          </div>
        <?php else: ?>
          <div class="h-64"><canvas id="grafik-harian"></canvas></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ========================= PRODUK TERLARIS ========================= -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">Produk Terlaris</div>
        <div class="card-desc">Bulan ini, berdasarkan jumlah unit terjual</div>
      </div>
      <div class="card-body">
        <?php if ($terlaris === []): ?>
          <p class="py-8 text-center text-xs text-muted-foreground">Belum ada penjualan bulan ini.</p>
        <?php else: ?>
          <?php $tertinggi = max(array_map(static fn(array $r): int => (int) $r['total_qty'], $terlaris)); ?>
          <ol class="space-y-3">
            <?php foreach ($terlaris as $i => $t): ?>
              <li>
                <div class="flex items-baseline justify-between gap-2">
                  <span class="flex min-w-0 items-baseline gap-2">
                    <span class="w-4 shrink-0 font-mono text-[0.625rem] text-muted-foreground"><?= $i + 1 ?>.</span>
                    <span class="truncate text-xs font-medium"><?= e($t['nama_produk']) ?></span>
                  </span>
                  <span class="money shrink-0 text-xs font-semibold"><?= e(angka((int) $t['total_qty'])) ?></span>
                </div>
                <div class="mt-1.5 ml-6 h-1.5 overflow-hidden rounded-full bg-muted">
                  <div class="h-full rounded-full bg-primary"
                       style="width: <?= $tertinggi > 0 ? round((int) $t['total_qty'] / $tertinggi * 100) : 0 ?>%"></div>
                </div>
                <p class="mt-1 ml-6 text-[0.625rem] text-muted-foreground"><?= e(rupiah((float) $t['total_rupiah'])) ?></p>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div>
      <div class="card-footer border-t border-border pt-3">
        <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-outline btn-sm w-full">Lihat laporan lengkap</a>
      </div>
    </div>
  </div>

  <!-- ========================= STOK MENIPIS ========================= -->
  <?php if ($stok_menipis !== []): ?>
  <div class="card">
    <div class="card-header border-b border-border pb-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="card-title">Peringatan Stok Menipis</div>
          <div class="card-desc">Stok sudah mencapai atau di bawah batas minimum</div>
        </div>
        <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-outline btn-sm">Kelola produk</a>
      </div>
    </div>
    <div class="card-body pt-0">
      <div class="table-wrap ring-0">
        <table class="table">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Produk</th>
              <th>Kategori</th>
              <th class="text-right">Stok</th>
              <th class="text-right">Batas Min.</th>
              <th class="text-right">Harga</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($stok_menipis as $p): ?>
            <tr>
              <td class="font-mono text-[0.6875rem]"><?= e($p['kode']) ?></td>
              <td class="font-medium"><?= e($p['nama']) ?></td>
              <td class="text-muted-foreground"><?= e($p['kategori'] ?? '–') ?></td>
              <td class="table-num">
                <span class="badge <?= (int) $p['stok'] < 1 ? 'badge-danger' : 'badge-warning' ?>">
                  <?= e(angka((int) $p['stok'])) ?>
                </span>
              </td>
              <td class="table-num text-muted-foreground"><?= e(angka((int) $p['stok_min'])) ?></td>
              <td class="table-num"><?= e(rupiah((float) $p['harga'])) ?></td>
              <td class="text-right">
                <a class="btn btn-outline btn-sm"
                   href="<?= e(base_url('admin/produk.php?edit=' . (int) $p['id'])) ?>">Tambah stok</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>

<?php if ($harian !== []): ?>
<script>
(function () {
  'use strict';

  // Data grafik diambil dari endpoint JSON, bukan ditanam di HTML -
  // ini contoh nyata integrasi basis data dengan situs web lewat API.
  fetch('<?= e(base_url('api/laporan.php?jenis=harian&hari=7')) ?>', {
    headers: { 'Accept': 'application/json' }
  })
    .then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.json();
    })
    .then(gambar)
    .catch(function (err) {
      // Rincian galat hanya ke console, bukan ke layar - pemakai aplikasi tidak
      // perlu membaca pesan teknis.
      console.error('Gagal memuat data grafik:', err);
      var kotak = document.getElementById('grafik-harian');
      if (kotak) {
        kotak.outerHTML = '<p class="py-12 text-center text-xs text-destructive">'
          + 'Grafik penjualan belum bisa dimuat. Coba muat ulang halaman ini.</p>';
      }
    });

  function gambar(data) {
    var kanvas = document.getElementById('grafik-harian');
    if (!kanvas || !window.Chart) { return; }

    var gelap = document.documentElement.classList.contains('dark');
    var garisSumbu = gelap ? 'rgba(255,255,255,0.10)' : 'rgba(0,0,0,0.08)';
    var warnaTeks  = gelap ? 'rgba(255,255,255,0.62)' : 'rgba(0,0,0,0.55)';

    var ctx = kanvas.getContext('2d');
    var gradien = ctx.createLinearGradient(0, 0, 0, 240);
    gradien.addColorStop(0, 'oklch(0.62 0.21 18 / 0.28)');
    gradien.addColorStop(1, 'oklch(0.62 0.21 18 / 0.02)');

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: data.labels,
        datasets: [{
          label: 'Penjualan',
          data: data.nilai,
          borderColor: 'oklch(0.62 0.21 18)',
          backgroundColor: gradien,
          borderWidth: 2,
          pointRadius: 3,
          pointBackgroundColor: 'oklch(0.62 0.21 18)',
          pointBorderColor: '#fff',
          pointBorderWidth: 1.5,
          pointHoverRadius: 5,
          tension: 0.35,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            padding: 10,
            displayColors: false,
            callbacks: {
              label: function (item) {
                var i = item.dataIndex;
                return [
                  'Penjualan: Rp ' + Number(data.nilai[i]).toLocaleString('id-ID'),
                  'Transaksi: ' + data.transaksi[i]
                ];
              }
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: warnaTeks, font: { size: 10 } }
          },
          y: {
            beginAtZero: true,
            grid: { color: garisSumbu },
            border: { display: false },
            ticks: {
              color: warnaTeks,
              font: { size: 10 },
              callback: function (v) {
                if (v >= 1000000) { return (v / 1000000).toLocaleString('id-ID') + ' jt'; }
                if (v >= 1000)    { return (v / 1000).toLocaleString('id-ID') + ' rb'; }
                return v;
              }
            }
          }
        }
      }
    });
  }
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
