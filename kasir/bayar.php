<?php
declare(strict_types=1);

/**
 * Halaman pembayaran: masukkan diskon, uang bayar, dan metode pembayaran.
 *
 * Saat form dikirim, Transaksi::simpan() menjalankan seluruh proses di dalam
 * satu database transaction, lalu kasir dialihkan ke halaman struk.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

// Keranjang kosong tidak ada yang bisa dibayar.
if ($cart->kosong()) {
    set_flash('warning', 'Keranjang masih kosong. Pilih produk terlebih dahulu.');
    redirect(base_url('kasir/index.php'));
}

// Pastikan stok masih mencukupi sebelum kasir menerima uang.
foreach ($cart->segarkanStok($db) as $peringatan) {
    set_flash('warning', $peringatan);
}

if ($cart->kosong()) {
    redirect(base_url('kasir/index.php'));
}

$transaksi_model = new Transaksi($db);
$error = '';

/* ----------------------------------------------------- proses pembayaran */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf($_POST['_token'] ?? null)) {
        $error = 'Sesi kedaluwarsa. Silakan ulangi.';
    } else {
        // Angka diterima apa adanya lalu dibersihkan dari pemisah ribuan.
        $diskon = (float) preg_replace('/[^0-9]/', '', post('diskon', '0'));
        $bayar  = (float) preg_replace('/[^0-9]/', '', post('bayar', '0'));
        $metode = post('metode', 'cash');

        $cart->setDiskon($diskon);

        [$sukses, $pesan, $transaksi_id] = $transaksi_model->simpan(
            $cart,
            $auth->id(),
            $bayar,
            $metode
        );

        if ($sukses) {
            $cart->bersihkan();
            set_flash('success', $pesan);
            redirect(base_url('kasir/struk.php?id=' . $transaksi_id));
        }

        $error = $pesan;
    }
}

$ringkasan = $cart->ringkasan();

// Saran nominal uang: pembulatan ke atas yang biasa dipakai kasir.
$saran = [];
foreach ([1000, 5000, 10000, 20000, 50000, 100000] as $pecahan) {
    $nilai = (int) (ceil($ringkasan['total'] / $pecahan) * $pecahan);
    if ($nilai >= $ringkasan['total']) {
        $saran[$nilai] = true;
    }
}
$saran = array_slice(array_keys($saran), 0, 4);

$judul    = 'Pembayaran';
$subjudul = (int) $ringkasan['baris'] . ' jenis barang · total ' . rupiah($ringkasan['total']);
$aksi_html = '<a href="' . e(base_url('kasir/index.php')) . '" class="btn btn-outline">Kembali ke keranjang</a>';

require __DIR__ . '/../includes/header.php';
?>

<div class="grid gap-4 lg:grid-cols-[1fr_20rem]">

  <!-- ======================== RINCIAN & FORM BAYAR ======================== -->
  <section class="min-w-0 space-y-4">

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert">
        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Rincian barang -->
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Rincian Barang</div>
        <div class="card-desc">Periksa kembali sebelum menerima pembayaran</div>
      </div>
      <div class="card-body pt-0">
        <div class="table-wrap ring-0">
          <table class="table">
            <thead>
              <tr>
                <th class="w-10">#</th>
                <th>Produk</th>
                <th class="text-right">Harga</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; foreach ($cart->items() as $item): ?>
              <tr>
                <td class="text-muted-foreground"><?= $no++ ?></td>
                <td>
                  <div class="font-medium"><?= e($item['nama']) ?></div>
                  <div class="font-mono text-[0.625rem] text-muted-foreground"><?= e($item['kode']) ?></div>
                </td>
                <td class="table-num"><?= e(rupiah((float) $item['harga'])) ?></td>
                <td class="text-center font-mono"><?= (int) $item['qty'] ?></td>
                <td class="table-num font-medium"><?= e(rupiah($cart->subtotalBaris($item))) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Form pembayaran -->
    <form method="post" id="form-bayar" class="card">
      <?= csrf_field() ?>

      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Pembayaran</div>
        <div class="card-desc">Masukkan diskon bila ada, lalu nominal uang yang diterima</div>
      </div>

      <div class="card-body space-y-4">

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label" for="diskon">Diskon (Rp)</label>
            <input class="input input-lg text-right font-mono" type="text" inputmode="numeric"
                   id="diskon" name="diskon"
                   value="<?= $ringkasan['diskon'] > 0 ? e(angka($ringkasan['diskon'])) : '' ?>"
                   placeholder="0">
            <p class="mt-1 text-[0.625rem] text-muted-foreground">Kosongkan bila tidak ada diskon.</p>
          </div>

          <div>
            <label class="label" for="metode">Metode pembayaran</label>
            <select class="select input-lg" id="metode" name="metode">
              <option value="cash">Tunai (Cash)</option>
              <option value="qris">QRIS</option>
              <option value="debit">Kartu Debit</option>
            </select>
          </div>
        </div>

        <div>
          <label class="label" for="bayar">Uang diterima (Rp)</label>
          <input class="input input-lg text-right font-mono text-lg" type="text" inputmode="numeric"
                 id="bayar" name="bayar" placeholder="0" data-autofokus autocomplete="off">

          <?php if ($saran !== []): ?>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <?php foreach ($saran as $nilai): ?>
              <button type="button" class="btn btn-outline btn-sm font-mono" data-nominal="<?= (int) $nilai ?>">
                <?= e(angka($nilai)) ?>
              </button>
            <?php endforeach; ?>
            <button type="button" class="btn btn-secondary btn-sm" data-nominal="<?= (int) ceil($ringkasan['total']) ?>">
              Uang pas
            </button>
          </div>
          <?php endif; ?>
        </div>

        <!-- Kembalian dihitung langsung di layar oleh JavaScript,
             tapi angka yang disimpan tetap dihitung ulang di PHP. -->
        <div id="kotak-kembalian" class="rounded-lg bg-muted/60 p-4 ring-1 ring-border">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-muted-foreground">Kembalian</span>
            <span id="teks-kembalian" class="money text-xl font-semibold">Rp 0</span>
          </div>
          <p id="pesan-kurang" class="mt-1 hidden text-xs text-destructive">
            Uang yang diterima masih kurang dari total.
          </p>
        </div>

      </div>

      <div class="card-footer border-t border-border pt-3">
        <button type="submit" id="tombol-simpan" class="btn btn-primary btn-lg w-full">
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          Simpan Transaksi &amp; Cetak Struk
        </button>
      </div>
    </form>
  </section>

  <!-- ============================== RINGKASAN ============================== -->
  <aside class="lg:sticky lg:top-[4.5rem] lg:self-start">
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Ringkasan</div>
        <div class="card-desc"><?= (int) $ringkasan['qty'] ?> barang · <?= (int) $ringkasan['baris'] ?> jenis</div>
      </div>
      <div class="card-body">
        <dl class="space-y-2 text-xs">
          <div class="flex items-center justify-between">
            <dt class="text-muted-foreground">Subtotal</dt>
            <dd class="money" data-subtotal="<?= e((string) $ringkasan['subtotal']) ?>"><?= e(rupiah($ringkasan['subtotal'])) ?></dd>
          </div>
          <div class="flex items-center justify-between text-accent-foreground">
            <dt>Diskon</dt>
            <dd class="money" id="ringkas-diskon">&minus; <?= e(rupiah($ringkasan['diskon'])) ?></dd>
          </div>
          <?php if (POS_PAJAK_PERSEN > 0): ?>
          <div class="flex items-center justify-between">
            <dt class="text-muted-foreground">Pajak <?= e((string) POS_PAJAK_PERSEN) ?>%</dt>
            <dd class="money" id="ringkas-pajak"><?= e(rupiah($ringkasan['pajak'])) ?></dd>
          </div>
          <?php endif; ?>
          <div class="flex items-center justify-between border-t border-border pt-2.5">
            <dt class="text-sm font-semibold">Total</dt>
            <dd class="money text-lg font-semibold text-primary" id="ringkas-total"><?= e(rupiah($ringkasan['total'])) ?></dd>
          </div>
        </dl>
      </div>
    </div>
  </aside>

</div>

<script>
(function () {
  'use strict';

  var PAJAK    = <?= (float) POS_PAJAK_PERSEN ?>;
  var subtotal = parseFloat(document.querySelector('[data-subtotal]').dataset.subtotal) || 0;

  var fDiskon = document.getElementById('diskon');
  var fBayar  = document.getElementById('bayar');
  var elKembalian = document.getElementById('teks-kembalian');
  var elKurang    = document.getElementById('pesan-kurang');
  var elTotal     = document.getElementById('ringkas-total');
  var elDiskon    = document.getElementById('ringkas-diskon');
  var elPajak     = document.getElementById('ringkas-pajak');
  var tombol      = document.getElementById('tombol-simpan');

  function angkaSaja(teks) {
    return parseFloat(String(teks).replace(/[^0-9]/g, '')) || 0;
  }

  function rupiah(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
  }

  function hitung() {
    var diskon = Math.min(angkaSaja(fDiskon.value), subtotal);
    var pajak  = PAJAK > 0 ? Math.round((subtotal - diskon) * PAJAK / 100) : 0;
    var total  = subtotal - diskon + pajak;
    var bayar  = angkaSaja(fBayar.value);
    var kembali = bayar - total;

    elDiskon.textContent = '− ' + rupiah(diskon);
    if (elPajak) { elPajak.textContent = rupiah(pajak); }
    elTotal.textContent = rupiah(total);

    if (fBayar.value === '') {
      elKembalian.textContent = rupiah(0);
      elKembalian.className = 'money text-xl font-semibold';
      elKurang.classList.add('hidden');
      tombol.disabled = false;
      return;
    }

    if (kembali < 0) {
      elKembalian.textContent = '− ' + rupiah(Math.abs(kembali));
      elKembalian.className = 'money text-xl font-semibold text-destructive';
      elKurang.classList.remove('hidden');
      tombol.disabled = true;
    } else {
      elKembalian.textContent = rupiah(kembali);
      elKembalian.className = 'money text-xl font-semibold text-accent-foreground';
      elKurang.classList.add('hidden');
      tombol.disabled = false;
    }
  }

  // Tampilkan pemisah ribuan sambil mengetik.
  function formatSambilMengetik(field) {
    field.addEventListener('input', function () {
      var n = angkaSaja(field.value);
      field.value = n === 0 ? '' : n.toLocaleString('id-ID');
      hitung();
    });
  }

  formatSambilMengetik(fDiskon);
  formatSambilMengetik(fBayar);

  document.querySelectorAll('[data-nominal]').forEach(function (b) {
    b.addEventListener('click', function () {
      fBayar.value = parseInt(b.dataset.nominal, 10).toLocaleString('id-ID');
      hitung();
      fBayar.focus();
    });
  });

  hitung();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
