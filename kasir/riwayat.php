<?php
declare(strict_types=1);

/**
 * Riwayat transaksi dengan filter rentang tanggal, kasir, dan nomor invoice.
 * Kasir hanya melihat transaksinya sendiri; admin melihat semuanya.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

$transaksi_model = new Transaksi($db);

// --- Filter ---------------------------------------------------------------
$dari   = get('dari', date('Y-m-01'));   // awal bulan berjalan
$sampai = get('sampai', date('Y-m-d'));  // hari ini
$cari   = get('cari');

// Kasir dipaksa hanya melihat datanya sendiri, apa pun isi querystring.
$filter_user = $auth->adalahAdmin() ? (int) get('kasir', '0') : $auth->id();

$daftar = $transaksi_model->riwayat($dari, $sampai, $filter_user ?: null, $cari);

// Total yang tampil di layar dihitung dari hasil yang sama, bukan query lain,
// supaya angka di kartu dan tabel tidak mungkin berbeda.
$total_penjualan = 0.0;
foreach ($daftar as $baris) {
    $total_penjualan += (float) $baris['total'];
}

$daftar_kasir = $auth->adalahAdmin()
    ? $db->semua('SELECT id, nama FROM users ORDER BY nama ASC')
    : [];

$judul    = 'Riwayat Transaksi';
$subjudul = tanggal_id($dari) . ' – ' . tanggal_id($sampai);
$pakai_datatables = true;

require __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">

  <!-- ============================== FILTER ============================== -->
  <div class="card">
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

        <?php if ($auth->adalahAdmin()): ?>
        <div class="w-44">
          <label class="label" for="kasir">Kasir</label>
          <select class="select" id="kasir" name="kasir">
            <option value="0">Semua kasir</option>
            <?php foreach ($daftar_kasir as $k): ?>
              <option value="<?= (int) $k['id'] ?>" <?= $filter_user === (int) $k['id'] ? 'selected' : '' ?>>
                <?= e($k['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="min-w-40 flex-1">
          <label class="label" for="cari">Nomor invoice</label>
          <input class="input font-mono" type="search" id="cari" name="cari"
                 value="<?= e($cari) ?>" placeholder="INV-20260821">
        </div>

        <button type="submit" class="btn btn-primary">Tampilkan</button>
        <a href="<?= e(base_url('kasir/riwayat.php')) ?>" class="btn btn-ghost">Reset</a>
      </form>
    </div>
  </div>

  <!-- ============================ RINGKASAN ============================ -->
  <div class="grid gap-3 sm:grid-cols-3 stagger">
    <div class="stat">
      <p class="stat-label">Jumlah transaksi</p>
      <p class="stat-value"><?= e(angka(count($daftar))) ?></p>
      <p class="stat-hint">pada rentang tanggal terpilih</p>
    </div>
    <div class="stat">
      <p class="stat-label">Total penjualan</p>
      <p class="stat-value text-primary"><?= e(rupiah($total_penjualan)) ?></p>
      <p class="stat-hint">akumulasi seluruh baris di bawah</p>
    </div>
    <div class="stat">
      <p class="stat-label">Rata-rata per transaksi</p>
      <p class="stat-value"><?= e(rupiah($daftar === [] ? 0 : $total_penjualan / count($daftar))) ?></p>
      <p class="stat-hint"><?= e(tanggal_id($dari)) ?> – <?= e(tanggal_id($sampai)) ?></p>
    </div>
  </div>

  <!-- ============================== TABEL ============================== -->
  <div class="card">
    <div class="card-header border-b border-border pb-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="card-title">Daftar Transaksi</div>
          <div class="card-desc">Klik nomor invoice untuk melihat struknya</div>
        </div>
        <?php if ($daftar !== []): ?>
        <a class="btn btn-outline btn-sm"
           href="<?= e(base_url('api/export-csv.php?dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai) . '&kasir=' . $filter_user)) ?>">
          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
          Export CSV
        </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="card-body pt-0">
      <?php if ($daftar === []): ?>
        <div class="py-10 text-center">
          <svg class="mx-auto size-10 text-muted-foreground/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>
          <p class="mt-3 text-sm font-medium">Belum ada transaksi</p>
          <p class="mt-1 text-xs text-muted-foreground">
            Tidak ada data pada rentang tanggal ini. Coba ubah filternya.
          </p>
        </div>
      <?php else: ?>
        <div class="table-wrap ring-0">
          <table class="table" data-datatable>
            <thead>
              <tr>
                <th>No. Invoice</th>
                <th>Waktu</th>
                <?php if ($auth->adalahAdmin()): ?><th>Kasir</th><?php endif; ?>
                <th class="text-center">Item</th>
                <th class="text-right">Subtotal</th>
                <th class="text-right">Diskon</th>
                <th class="text-right">Total</th>
                <th>Metode</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftar as $t): ?>
              <tr>
                <td>
                  <a class="font-mono text-[0.6875rem] font-medium text-primary underline-offset-2 hover:underline"
                     href="<?= e(base_url('kasir/struk.php?id=' . (int) $t['id'])) ?>">
                    <?= e($t['no_invoice']) ?>
                  </a>
                </td>
                <td class="whitespace-nowrap text-[0.6875rem]"><?= e(tanggal_id($t['waktu'], true)) ?></td>
                <?php if ($auth->adalahAdmin()): ?>
                  <td class="whitespace-nowrap"><?= e($t['nama_kasir']) ?></td>
                <?php endif; ?>
                <td class="text-center font-mono"><?= (int) $t['jumlah_item'] ?></td>
                <td class="table-num"><?= e(rupiah((float) $t['subtotal'])) ?></td>
                <td class="table-num <?= (float) $t['diskon'] > 0 ? 'text-accent-foreground' : 'text-muted-foreground' ?>">
                  <?= (float) $t['diskon'] > 0 ? '− ' . e(rupiah((float) $t['diskon'])) : '–' ?>
                </td>
                <td class="table-num font-semibold"><?= e(rupiah((float) $t['total'])) ?></td>
                <td>
                  <span class="badge <?= $t['metode'] === 'cash' ? 'badge-muted' : 'badge-primary' ?>">
                    <?= e(strtoupper($t['metode'])) ?>
                  </span>
                </td>
                <td class="text-right">
                  <div class="inline-flex gap-1">
                    <a class="btn btn-ghost btn-icon size-7" title="Lihat struk"
                       href="<?= e(base_url('kasir/struk.php?id=' . (int) $t['id'])) ?>">
                      <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </a>
                    <a class="btn btn-ghost btn-icon size-7" title="Cetak struk"
                       href="<?= e(base_url('kasir/struk.php?id=' . (int) $t['id'] . '&cetak=1')) ?>">
                      <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    </a>
                  </div>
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

<?php require __DIR__ . '/../includes/footer.php'; ?>
