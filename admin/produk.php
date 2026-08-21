<?php
declare(strict_types=1);

/**
 * CRUD produk: daftar, tambah, ubah, hapus, plus unggah gambar.
 *
 * Satu halaman menangani daftar sekaligus form. Ketika ada ?edit=<id>,
 * form terisi data produk tersebut; tanpa itu, form berarti tambah baru.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibAdmin();

$produk_model = new Produk($db);

/* ------------------------------------------------------------ proses POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf($_POST['_token'] ?? null)) {
        set_flash('danger', 'Sesi kedaluwarsa. Silakan ulangi.');
        redirect(base_url('admin/produk.php'));
    }

    $aksi = post('aksi');

    if ($aksi === 'hapus') {
        [$sukses, $pesan] = $produk_model->hapus((int) post('id'));
        set_flash($sukses ? 'success' : 'danger', $pesan);
        redirect(base_url('admin/produk.php'));
    }

    // --- Simpan (tambah atau ubah) ---------------------------------------
    $id = (int) post('id');

    $data = [
        'kode'        => post('kode'),
        'nama'        => post('nama'),
        'kategori_id' => (int) post('kategori_id'),
        'harga'       => (float) preg_replace('/[^0-9]/', '', post('harga', '0')),
        'stok'        => (int) post('stok', '0'),
        'stok_min'    => (int) post('stok_min', '5'),
        'gambar'      => '',
    ];

    // --- Unggah gambar (opsional) ----------------------------------------
    $berkas = $_FILES['gambar'] ?? null;
    if ($berkas !== null && ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $maks = 2 * 1024 * 1024;   // 2 MB
        $jenis_boleh = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        // Tipe diperiksa dari isi berkas, bukan dari nama atau header kiriman.
        $tipe = mime_content_type($berkas['tmp_name']) ?: '';

        if ($berkas['size'] > $maks) {
            set_flash('danger', 'Ukuran gambar maksimal 2 MB.');
            redirect(base_url('admin/produk.php' . ($id > 0 ? '?edit=' . $id : '')));
        }

        if (!isset($jenis_boleh[$tipe])) {
            set_flash('danger', 'Gambar harus berformat JPG, PNG, atau WEBP.');
            redirect(base_url('admin/produk.php' . ($id > 0 ? '?edit=' . $id : '')));
        }

        // Nama berkas dibuat sendiri, tidak memakai nama asli dari pengguna.
        $nama_berkas = 'p' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $jenis_boleh[$tipe];
        $tujuan = __DIR__ . '/../assets/img/produk/' . $nama_berkas;

        if (move_uploaded_file($berkas['tmp_name'], $tujuan)) {
            $data['gambar'] = $nama_berkas;
        } else {
            set_flash('warning', 'Gambar gagal diunggah, data produk tetap disimpan.');
        }
    }

    if ($id > 0) {
        [$sukses, $pesan] = $produk_model->ubah($id, $data);
    } else {
        [$sukses, $pesan] = $produk_model->tambah($data);
    }

    set_flash($sukses ? 'success' : 'danger', $pesan);
    redirect(base_url('admin/produk.php' . ($sukses ? '' : ($id > 0 ? '?edit=' . $id : ''))));
}

/* -------------------------------------------------------------- tampilkan */
$edit_id = (int) get('edit', '0');
$edit    = $edit_id > 0 ? $produk_model->cariId($edit_id) : null;

if ($edit_id > 0 && $edit === null) {
    set_flash('danger', 'Produk yang ingin diubah tidak ditemukan.');
    redirect(base_url('admin/produk.php'));
}

$cari        = get('cari');
$kategori_id = (int) get('kategori', '0');

$daftar    = $produk_model->daftar($cari, $kategori_id ?: null, false);
$kategori  = $produk_model->kategori();
$riwayat   = $edit !== null ? $produk_model->riwayatStok((int) $edit['id'], 10) : [];

$judul    = 'Kelola Produk';
$subjudul = angka(count($daftar)) . ' produk terdaftar';
$pakai_datatables = true;

require __DIR__ . '/../includes/header.php';
?>

<div class="grid gap-4 xl:grid-cols-[1fr_22rem]">

  <!-- =============================== DAFTAR =============================== -->
  <section class="min-w-0 space-y-4">

    <!-- Filter -->
    <div class="card">
      <div class="card-body pt-0">
        <form method="get" class="flex flex-wrap items-end gap-2">
          <div class="min-w-40 flex-1">
            <label class="label" for="cari">Cari</label>
            <input class="input" type="search" id="cari" name="cari" value="<?= e($cari) ?>"
                   placeholder="nama atau kode produk">
          </div>
          <div class="w-40">
            <label class="label" for="kategori">Kategori</label>
            <select class="select" id="kategori" name="kategori">
              <option value="0">Semua</option>
              <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kategori_id === (int) $k['id'] ? 'selected' : '' ?>>
                  <?= e($k['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">Cari</button>
          <?php if ($cari !== '' || $kategori_id > 0): ?>
            <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-ghost">Reset</a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Tabel produk -->
    <div class="card">
      <div class="card-body pt-0">
        <?php if ($daftar === []): ?>
          <div class="py-10 text-center">
            <p class="text-sm font-medium">Belum ada produk</p>
            <p class="mt-1 text-xs text-muted-foreground">Tambahkan produk pertama lewat form di sebelah kanan.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap ring-0">
            <table class="table" data-datatable>
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Nama Produk</th>
                  <th>Kategori</th>
                  <th class="text-right">Harga</th>
                  <th class="text-right">Stok</th>
                  <th>Status</th>
                  <th class="text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftar as $p): ?>
                  <?php
                  $stok    = (int) $p['stok'];
                  $menipis = $stok <= (int) $p['stok_min'];
                  $nonaktif = (int) $p['aktif'] !== 1;
                  ?>
                  <tr class="<?= $nonaktif ? 'opacity-55' : '' ?>">
                    <td class="font-mono text-[0.6875rem]"><?= e($p['kode']) ?></td>
                    <td class="font-medium"><?= e($p['nama']) ?></td>
                    <td class="text-muted-foreground"><?= e($p['kategori'] ?? '–') ?></td>
                    <td class="table-num"><?= e(rupiah((float) $p['harga'])) ?></td>
                    <td class="table-num">
                      <?php if ($stok < 1): ?>
                        <span class="badge badge-danger">habis</span>
                      <?php elseif ($menipis): ?>
                        <span class="badge badge-warning"><?= e(angka($stok)) ?></span>
                      <?php else: ?>
                        <?= e(angka($stok)) ?>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="badge <?= $nonaktif ? 'badge-muted' : 'badge-success' ?>">
                        <?= $nonaktif ? 'nonaktif' : 'aktif' ?>
                      </span>
                    </td>
                    <td class="text-right">
                      <div class="inline-flex gap-1">
                        <a class="btn btn-ghost btn-icon size-7" title="Ubah"
                           href="<?= e(base_url('admin/produk.php?edit=' . (int) $p['id'])) ?>">
                          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
                        </a>
                        <form method="post" class="inline"
                              data-konfirmasi="Hapus produk &quot;<?= e($p['nama']) ?>&quot;?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                          <button type="submit" class="btn btn-ghost btn-icon size-7 text-muted-foreground hover:text-destructive" title="Hapus">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                          </button>
                        </form>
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
  </section>

  <!-- ================================ FORM ================================ -->
  <aside class="space-y-4 xl:sticky xl:top-[4.5rem] xl:self-start">
    <form method="post" enctype="multipart/form-data" class="card">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <?php if ($edit !== null): ?>
        <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
      <?php endif; ?>

      <div class="card-header border-b border-border pb-3">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="card-title"><?= $edit !== null ? 'Ubah Produk' : 'Tambah Produk' ?></div>
            <div class="card-desc">
              <?= $edit !== null ? e($edit['nama']) : 'Isi data produk baru' ?>
            </div>
          </div>
          <?php if ($edit !== null): ?>
            <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-ghost btn-sm">Batal</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="card-body space-y-3">
        <div>
          <label class="label" for="kode">Kode produk <span class="text-destructive">*</span></label>
          <input class="input font-mono" type="text" id="kode" name="kode" required maxlength="30"
                 value="<?= e($edit['kode'] ?? '') ?>" placeholder="MNM001">
          <p class="mt-1 text-[0.625rem] text-muted-foreground">Harus unik - tidak boleh sama dengan produk lain.</p>
        </div>

        <div>
          <label class="label" for="nama">Nama produk <span class="text-destructive">*</span></label>
          <input class="input" type="text" id="nama" name="nama" required maxlength="120"
                 value="<?= e($edit['nama'] ?? '') ?>" placeholder="Air Mineral 600ml">
        </div>

        <div>
          <label class="label" for="kategori_id">Kategori</label>
          <select class="select" id="kategori_id" name="kategori_id">
            <option value="0">- tanpa kategori -</option>
            <?php foreach ($kategori as $k): ?>
              <option value="<?= (int) $k['id'] ?>"
                      <?= (int) ($edit['kategori_id'] ?? 0) === (int) $k['id'] ? 'selected' : '' ?>>
                <?= e($k['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="label" for="harga">Harga jual (Rp) <span class="text-destructive">*</span></label>
          <input class="input text-right font-mono" type="text" inputmode="numeric" id="harga" name="harga" required
                 value="<?= $edit !== null ? e(angka((float) $edit['harga'])) : '' ?>" placeholder="0">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="label" for="stok">Stok <span class="text-destructive">*</span></label>
            <input class="input text-right font-mono" type="number" id="stok" name="stok" required min="0" step="1"
                   value="<?= e((string) ($edit['stok'] ?? 0)) ?>">
          </div>
          <div>
            <label class="label" for="stok_min">Batas minimum</label>
            <input class="input text-right font-mono" type="number" id="stok_min" name="stok_min" min="0" step="1"
                   value="<?= e((string) ($edit['stok_min'] ?? 5)) ?>">
          </div>
        </div>

        <div>
          <label class="label" for="gambar">Gambar produk</label>
          <input class="input h-auto py-1.5 text-xs file:mr-2 file:rounded file:border-0 file:bg-secondary file:px-2 file:py-1 file:text-xs"
                 type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
          <p class="mt-1 text-[0.625rem] text-muted-foreground">Opsional. JPG/PNG/WEBP, maksimal 2 MB.</p>
          <?php if (!empty($edit['gambar'])): ?>
            <div class="mt-2 flex items-center gap-2 rounded-md bg-muted/60 p-2 ring-1 ring-border">
              <img class="size-10 rounded object-cover"
                   src="<?= e(base_url('assets/img/produk/' . $edit['gambar'])) ?>" alt="">
              <span class="truncate font-mono text-[0.625rem] text-muted-foreground"><?= e($edit['gambar']) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card-footer border-t border-border pt-3">
        <button type="submit" class="btn btn-primary w-full">
          <?= $edit !== null ? 'Simpan Perubahan' : 'Tambah Produk' ?>
        </button>
      </div>
    </form>

    <!-- Jejak pergerakan stok produk yang sedang diubah -->
    <?php if ($edit !== null && $riwayat !== []): ?>
    <div class="card">
      <div class="card-header">
        <div class="card-title">Jejak Stok</div>
        <div class="card-desc">10 pergerakan stok terakhir untuk produk ini</div>
      </div>
      <div class="card-body">
        <ul class="space-y-2">
          <?php foreach ($riwayat as $r): ?>
            <li class="flex items-start justify-between gap-2 border-b border-border/60 pb-2 text-xs last:border-0 last:pb-0">
              <div class="min-w-0">
                <span class="badge <?= $r['tipe'] === 'masuk' ? 'badge-success' : 'badge-danger' ?>">
                  <?= $r['tipe'] === 'masuk' ? '+' : '−' ?><?= (int) $r['jumlah'] ?>
                </span>
                <p class="mt-1 truncate text-[0.625rem] text-muted-foreground"><?= e($r['keterangan'] ?? '') ?></p>
              </div>
              <span class="shrink-0 text-[0.625rem] text-muted-foreground"><?= e(tanggal_id($r['waktu'], true)) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>
  </aside>

</div>

<script>
// Pemisah ribuan otomatis pada kolom harga.
(function () {
  var f = document.getElementById('harga');
  if (!f) { return; }
  f.addEventListener('input', function () {
    var n = parseFloat(f.value.replace(/[^0-9]/g, '')) || 0;
    f.value = n === 0 ? '' : n.toLocaleString('id-ID');
  });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
