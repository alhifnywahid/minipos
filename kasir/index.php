<?php
declare(strict_types=1);

/**
 * Terminal kasir - halaman transaksi baru.
 *
 * Kiri  : daftar produk + pencarian + input kode barang
 * Kanan : keranjang belanja yang tersimpan di $_SESSION
 *
 * Semua aksi keranjang (tambah/ubah/hapus) dikirim lewat POST ke
 * kasir/aksi-cart.php lalu kembali ke halaman ini. Pola POST-lalu-redirect
 * ini mencegah aksi terulang ketika halaman di-refresh.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

$produk_model = new Produk($db);

// --- Filter dari querystring ($_GET adalah variabel internal PHP) ---------
$cari        = get('cari');
$kategori_id = (int) get('kategori', '0');

$daftar_produk = $produk_model->daftar($cari, $kategori_id ?: null);
$daftar_kategori = $produk_model->kategori();

// Sesuaikan keranjang bila stok berubah sejak barang dimasukkan.
foreach ($cart->segarkanStok($db) as $peringatan) {
    set_flash('warning', $peringatan);
}

$ringkasan = $cart->ringkasan();

$judul    = 'Transaksi Baru';
$subjudul = 'Kasir: ' . $auth->nama();
$pakai_datatables = false;

require __DIR__ . '/../includes/header.php';
?>

<div class="grid gap-4 xl:grid-cols-[1fr_22rem]">

  <!-- ============================ KATALOG PRODUK ============================ -->
  <section class="min-w-0 space-y-4">

    <!-- Input kode barang: jalur tercepat, mendukung alat pemindai barcode -->
    <div class="card">
      <div class="card-body pt-0">
        <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>" class="flex flex-wrap items-end gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="tambah_kode">
          <div class="min-w-48 flex-1">
            <label class="label" for="kode">Kode barang</label>
            <input class="input input-lg font-mono" type="text" id="kode" name="kode"
                   placeholder="MNM001 lalu tekan Enter"
                   autocomplete="off" data-autofokus>
          </div>
          <div class="w-20">
            <label class="label" for="qty_kode">Qty</label>
            <input class="input input-lg text-center" type="number" id="qty_kode" name="qty"
                   value="1" min="1" step="1">
          </div>
          <button type="submit" class="btn btn-primary btn-lg">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Tambah
          </button>
        </form>
      </div>
    </div>

    <!-- Pencarian & filter kategori -->
    <div class="card">
      <div class="card-body pt-0">
        <form method="get" class="flex flex-wrap items-end gap-2">
          <div class="min-w-48 flex-1">
            <label class="label" for="cari">Cari produk</label>
            <div class="relative">
              <svg class="pointer-events-none absolute left-2.5 top-2.5 size-4 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
              <input class="input pl-8" type="search" id="cari" name="cari"
                     value="<?= e($cari) ?>" placeholder="nama atau kode produk">
            </div>
          </div>
          <div class="w-44">
            <label class="label" for="kategori">Kategori</label>
            <select class="select" id="kategori" name="kategori">
              <option value="0">Semua kategori</option>
              <?php foreach ($daftar_kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kategori_id === (int) $k['id'] ? 'selected' : '' ?>>
                  <?= e($k['nama']) ?> (<?= (int) $k['jumlah_produk'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-outline">Terapkan</button>
          <?php if ($cari !== '' || $kategori_id > 0): ?>
            <a href="<?= e(base_url('kasir/index.php')) ?>" class="btn btn-ghost">Reset</a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Hasil -->
    <div class="flex items-center justify-between px-1">
      <p class="text-xs text-muted-foreground">
        <?= e(angka(count($daftar_produk))) ?> produk ditemukan
        <?php if ($cari !== ''): ?>
          untuk pencarian &ldquo;<?= e($cari) ?>&rdquo;
        <?php endif; ?>
      </p>
    </div>

    <?php if ($daftar_produk === []): ?>
      <div class="card">
        <div class="card-body py-10 text-center">
          <svg class="mx-auto size-10 text-muted-foreground/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <p class="mt-3 text-sm font-medium">Tidak ada produk yang cocok</p>
          <p class="mt-1 text-xs text-muted-foreground">Coba kata kunci lain atau kosongkan filter kategori.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($daftar_produk as $p): ?>
          <?php
          $stok      = (int) $p['stok'];
          $stok_min  = (int) $p['stok_min'];
          $habis     = $stok < 1;
          $menipis   = !$habis && $stok <= $stok_min;
          $di_keranjang = $cart->items()[(int) $p['id']]['qty'] ?? 0;
          ?>
          <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>"
                class="card <?= $habis ? 'opacity-60' : '' ?> transition-shadow hover:ring-primary/25">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah">
            <input type="hidden" name="produk_id" value="<?= (int) $p['id'] ?>">
            <input type="hidden" name="qty" value="1">

            <div class="card-body space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <span class="font-mono text-[0.625rem] text-muted-foreground"><?= e($p['kode']) ?></span>
                <?php if ($habis): ?>
                  <span class="badge badge-danger">habis</span>
                <?php elseif ($menipis): ?>
                  <span class="badge badge-warning">sisa <?= $stok ?></span>
                <?php else: ?>
                  <span class="badge badge-muted">stok <?= e(angka($stok)) ?></span>
                <?php endif; ?>
              </div>

              <div>
                <p class="text-xs font-medium leading-snug"><?= e($p['nama']) ?></p>
                <p class="mt-0.5 text-[0.625rem] text-muted-foreground"><?= e($p['kategori'] ?? 'Tanpa kategori') ?></p>
              </div>

              <div class="flex items-end justify-between gap-2 pt-0.5">
                <span class="money text-sm font-semibold"><?= e(rupiah((float) $p['harga'])) ?></span>
                <button type="submit" class="btn btn-primary btn-sm" <?= $habis ? 'disabled' : '' ?>>
                  <?php if ($di_keranjang > 0): ?>
                    +1 &middot; <span class="font-mono"><?= (int) $di_keranjang ?></span>
                  <?php else: ?>
                    Tambah
                  <?php endif; ?>
                </button>
              </div>
            </div>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- ============================== KERANJANG ============================== -->
  <aside class="xl:sticky xl:top-[4.5rem] xl:self-start">
    <div class="card">

      <div class="card-header border-b border-border pb-3">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="card-title">Keranjang</div>
            <div class="card-desc">
              <?= (int) $ringkasan['baris'] ?> jenis &middot; <?= (int) $ringkasan['qty'] ?> barang
            </div>
          </div>
          <?php if (!$cart->kosong()): ?>
            <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>"
                  data-konfirmasi="Kosongkan seluruh keranjang?">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="kosongkan">
              <button type="submit" class="btn btn-danger btn-sm">Kosongkan</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($cart->kosong()): ?>
        <div class="card-body py-10 text-center">
          <svg class="mx-auto size-10 text-muted-foreground/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
          <p class="mt-3 text-xs font-medium">Keranjang masih kosong</p>
          <p class="mt-1 text-[0.6875rem] text-muted-foreground">
            Pilih produk di sebelah kiri atau ketik kode barangnya.
          </p>
        </div>
      <?php else: ?>

        <!-- Daftar item -->
        <div class="max-h-[26rem] overflow-y-auto">
          <ul class="divide-y divide-border/60">
            <?php foreach ($cart->items() as $item): ?>
              <li class="px-4 py-3">
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium"><?= e($item['nama']) ?></p>
                    <p class="mt-0.5 font-mono text-[0.625rem] text-muted-foreground">
                      <?= e($item['kode']) ?> &middot; <?= e(rupiah((float) $item['harga'])) ?>
                    </p>
                  </div>
                  <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="produk_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="btn btn-ghost btn-icon size-7 text-muted-foreground hover:text-destructive"
                            aria-label="Hapus <?= e($item['nama']) ?> dari keranjang">
                      <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </form>
                </div>

                <div class="mt-2 flex items-center justify-between gap-2">
                  <!-- Pengubah qty -->
                  <div class="flex items-center gap-1">
                    <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="ubah_qty">
                      <input type="hidden" name="produk_id" value="<?= (int) $item['id'] ?>">
                      <input type="hidden" name="qty" value="<?= (int) $item['qty'] - 1 ?>">
                      <button type="submit" class="btn btn-outline btn-icon size-7" aria-label="Kurangi jumlah">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/></svg>
                      </button>
                    </form>

                    <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="ubah_qty">
                      <input type="hidden" name="produk_id" value="<?= (int) $item['id'] ?>">
                      <input class="input h-7 w-14 px-1 text-center font-mono text-xs"
                             type="number" name="qty" value="<?= (int) $item['qty'] ?>"
                             min="1" max="<?= (int) $item['stok'] ?>" step="1"
                             onchange="this.form.submit()"
                             aria-label="Jumlah <?= e($item['nama']) ?>">
                    </form>

                    <form method="post" action="<?= e(base_url('kasir/aksi-cart.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="ubah_qty">
                      <input type="hidden" name="produk_id" value="<?= (int) $item['id'] ?>">
                      <input type="hidden" name="qty" value="<?= (int) $item['qty'] + 1 ?>">
                      <button type="submit" class="btn btn-outline btn-icon size-7"
                              aria-label="Tambah jumlah"
                              <?= (int) $item['qty'] >= (int) $item['stok'] ? 'disabled' : '' ?>>
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5v14"/></svg>
                      </button>
                    </form>
                  </div>

                  <span class="money text-xs font-semibold">
                    <?= e(rupiah($cart->subtotalBaris($item))) ?>
                  </span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Ringkasan angka -->
        <div class="border-t border-border px-4 pt-3">
          <dl class="space-y-1.5 text-xs">
            <div class="flex items-center justify-between">
              <dt class="text-muted-foreground">Subtotal</dt>
              <dd class="money"><?= e(rupiah($ringkasan['subtotal'])) ?></dd>
            </div>
            <?php if ($ringkasan['diskon'] > 0): ?>
            <div class="flex items-center justify-between text-accent-foreground">
              <dt>Diskon</dt>
              <dd class="money">&minus; <?= e(rupiah($ringkasan['diskon'])) ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($ringkasan['pajak'] > 0): ?>
            <div class="flex items-center justify-between">
              <dt class="text-muted-foreground">Pajak (<?= e((string) POS_PAJAK_PERSEN) ?>%)</dt>
              <dd class="money"><?= e(rupiah($ringkasan['pajak'])) ?></dd>
            </div>
            <?php endif; ?>
            <div class="flex items-center justify-between border-t border-border pt-2">
              <dt class="text-sm font-semibold">Total</dt>
              <dd class="money text-base font-semibold text-primary"><?= e(rupiah($ringkasan['total'])) ?></dd>
            </div>
          </dl>
        </div>

        <div class="card-footer pt-3">
          <a href="<?= e(base_url('kasir/bayar.php')) ?>" class="btn btn-primary btn-lg w-full">
            Lanjut ke Pembayaran
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </a>
        </div>

      <?php endif; ?>
    </div>
  </aside>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
