<?php
declare(strict_types=1);

/**
 * Struk penjualan - tampilan siap cetak untuk printer thermal 58/80 mm.
 *
 * Halaman ini berdiri sendiri (tanpa sidebar) supaya hasil cetaknya bersih.
 * Aturan ukuran dan warna cetak ada di blok @media print pada app.css.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

$id = (int) get('id', '0');
if ($id < 1) {
    set_flash('danger', 'Nomor transaksi tidak sah.');
    redirect(base_url('kasir/index.php'));
}

$transaksi_model = new Transaksi($db);
$trx = $transaksi_model->cariId($id);

if ($trx === null) {
    set_flash('danger', 'Transaksi tidak ditemukan.');
    redirect(base_url('kasir/riwayat.php'));
}

// Kasir hanya boleh melihat struk transaksinya sendiri; admin boleh semua.
if (!$auth->adalahAdmin() && (int) $trx['user_id'] !== $auth->id()) {
    set_flash('danger', 'Anda tidak berhak melihat struk transaksi itu.');
    redirect(base_url('kasir/riwayat.php'));
}

$detail = $transaksi_model->detail($id);
$total_qty = array_sum(array_column($detail, 'qty'));

// ?cetak=1 memicu dialog cetak otomatis saat halaman terbuka.
$cetak_otomatis = get('cetak') === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk <?= e($trx['no_invoice']) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
<script>
(function () {
  try {
    var t = localStorage.getItem('pos-tema');
    if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    }
  } catch (e) {}
})();
</script>
</head>
<body class="min-h-screen bg-background text-foreground">

<!-- ========================== BATANG AKSI (tidak ikut tercetak) ========================== -->
<div class="no-print sticky top-0 z-10 border-b border-border bg-background/90 backdrop-blur">
  <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-3 px-4 py-3">
    <div class="min-w-0">
      <div class="flex items-center gap-2">
        <svg class="size-4 shrink-0 text-accent-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        <h1 class="truncate text-sm font-semibold">Transaksi tersimpan</h1>
      </div>
      <p class="mt-0.5 truncate font-mono text-[0.6875rem] text-muted-foreground"><?= e($trx['no_invoice']) ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <a href="<?= e(base_url('kasir/index.php')) ?>" class="btn btn-outline">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Transaksi baru
      </a>
      <a href="<?= e(base_url('kasir/riwayat.php')) ?>" class="btn btn-ghost">Riwayat</a>
      <button onclick="window.print()" class="btn btn-primary">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
        Cetak struk
      </button>
    </div>
  </div>
</div>

<!-- ================================== STRUK ================================== -->
<div class="mx-auto max-w-2xl px-4 py-6">

  <!-- Pembungkus abu-abu hanya untuk tampilan di layar -->
  <div class="mx-auto w-full max-w-[22rem] rounded-lg bg-card p-5 ring-1 ring-foreground/10 print:max-w-none print:rounded-none print:bg-transparent print:p-0 print:ring-0">

    <div class="struk font-mono text-xs leading-relaxed">

      <!-- Kepala struk -->
      <div class="text-center">
        <p class="text-sm font-semibold tracking-wide"><?= e(POS_NAMA_TOKO) ?></p>
        <p class="mt-0.5 text-[0.625rem] leading-snug"><?= e(POS_ALAMAT_TOKO) ?></p>
        <p class="text-[0.625rem]">Telp. <?= e(POS_TELP_TOKO) ?></p>
      </div>

      <div class="my-2.5 border-t border-dashed border-current/40"></div>

      <!-- Info transaksi -->
      <table class="w-full text-[0.625rem]">
        <tbody>
          <tr>
            <td class="py-px">No.</td>
            <td class="py-px text-right"><?= e($trx['no_invoice']) ?></td>
          </tr>
          <tr>
            <td class="py-px">Tanggal</td>
            <td class="py-px text-right"><?= e(date('d/m/Y H:i', strtotime($trx['waktu']))) ?></td>
          </tr>
          <tr>
            <td class="py-px">Kasir</td>
            <td class="py-px text-right"><?= e($trx['nama_kasir']) ?></td>
          </tr>
          <tr>
            <td class="py-px">Bayar</td>
            <td class="py-px text-right uppercase"><?= e($trx['metode']) ?></td>
          </tr>
        </tbody>
      </table>

      <div class="my-2.5 border-t border-dashed border-current/40"></div>

      <!-- Daftar barang -->
      <div class="space-y-1.5">
        <?php foreach ($detail as $d): ?>
          <div>
            <p class="leading-snug"><?= e($d['nama_produk']) ?></p>
            <div class="flex items-start justify-between gap-2 text-[0.625rem]">
              <span>
                <?= (int) $d['qty'] ?> x <?= e(rupiah((float) $d['harga_satuan'], false)) ?>
              </span>
              <span class="tabular-nums"><?= e(rupiah((float) $d['subtotal'], false)) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="my-2.5 border-t border-dashed border-current/40"></div>

      <!-- Angka-angka -->
      <table class="w-full">
        <tbody>
          <tr>
            <td class="py-px text-[0.6875rem]">Subtotal (<?= (int) $total_qty ?> item)</td>
            <td class="py-px text-right tabular-nums"><?= e(rupiah((float) $trx['subtotal'], false)) ?></td>
          </tr>
          <?php if ((float) $trx['diskon'] > 0): ?>
          <tr>
            <td class="py-px text-[0.6875rem]">Diskon</td>
            <td class="py-px text-right tabular-nums">-<?= e(rupiah((float) $trx['diskon'], false)) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ((float) $trx['pajak'] > 0): ?>
          <tr>
            <td class="py-px text-[0.6875rem]">Pajak</td>
            <td class="py-px text-right tabular-nums"><?= e(rupiah((float) $trx['pajak'], false)) ?></td>
          </tr>
          <?php endif; ?>
          <tr class="text-sm font-semibold">
            <td class="pt-1.5">TOTAL</td>
            <td class="pt-1.5 text-right tabular-nums"><?= e(rupiah((float) $trx['total'], false)) ?></td>
          </tr>
          <tr>
            <td class="py-px text-[0.6875rem]">Tunai</td>
            <td class="py-px text-right tabular-nums"><?= e(rupiah((float) $trx['bayar'], false)) ?></td>
          </tr>
          <tr>
            <td class="py-px text-[0.6875rem]">Kembali</td>
            <td class="py-px text-right tabular-nums"><?= e(rupiah((float) $trx['kembalian'], false)) ?></td>
          </tr>
        </tbody>
      </table>

      <div class="my-2.5 border-t border-dashed border-current/40"></div>

      <!-- Kaki struk -->
      <div class="text-center text-[0.625rem] leading-snug">
        <p>Terima kasih atas kunjungan Anda</p>
        <p>Barang yang sudah dibeli tidak dapat ditukar</p>
        <p class="mt-1.5">-- <?= e(date('d/m/Y H:i:s')) ?> --</p>
      </div>

    </div>
  </div>

  <p class="no-print mx-auto mt-4 max-w-[22rem] text-center text-[0.625rem] leading-relaxed text-muted-foreground">
    Struk diatur untuk kertas 58 dan 80 mm. Pada dialog cetak, pilih ukuran kertas
    yang sesuai dan atur margin ke <em>None</em> agar tidak terpotong.
  </p>

</div>

<?php if ($cetak_otomatis): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
</body>
</html>
