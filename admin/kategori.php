<?php
declare(strict_types=1);

/**
 * CRUD kategori produk.
 *
 * Kategori sengaja dibuat sederhana: satu tabel dua kolom. Yang penting di sini
 * adalah relasinya - kategori tidak boleh dihapus selama masih dipakai produk,
 * supaya data produk lama tidak kehilangan kelompoknya.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibAdmin();

$produk_model = new Produk($db);

/* ------------------------------------------------------------ proses POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf($_POST['_token'] ?? null)) {
        set_flash('danger', 'Sesi kedaluwarsa. Silakan ulangi.');
        redirect(base_url('admin/kategori.php'));
    }

    $aksi = post('aksi');
    $id   = (int) post('id');

    switch ($aksi) {
        case 'tambah':
            [$sukses, $pesan] = $produk_model->tambahKategori(post('nama'));
            break;

        case 'ubah':
            [$sukses, $pesan] = $produk_model->ubahKategori($id, post('nama'));
            break;

        case 'hapus':
            [$sukses, $pesan] = $produk_model->hapusKategori($id);
            break;

        default:
            [$sukses, $pesan] = [false, 'Aksi tidak dikenali.'];
    }

    set_flash($sukses ? 'success' : 'danger', $pesan);
    redirect(base_url('admin/kategori.php' . (!$sukses && $aksi === 'ubah' ? '?edit=' . $id : '')));
}

/* -------------------------------------------------------------- tampilkan */
$daftar  = $produk_model->kategori();
$edit_id = (int) get('edit', '0');

$edit = null;
foreach ($daftar as $k) {
    if ((int) $k['id'] === $edit_id) {
        $edit = $k;
        break;
    }
}

$total_produk = 0;
foreach ($daftar as $k) {
    $total_produk += (int) $k['jumlah_produk'];
}

$judul    = 'Kelola Kategori';
$subjudul = angka(count($daftar)) . ' kategori · ' . angka($total_produk) . ' produk aktif terkelompok';

require __DIR__ . '/../includes/header.php';
?>

<div class="grid gap-4 lg:grid-cols-[1fr_20rem]">

  <!-- =============================== DAFTAR =============================== -->
  <section class="min-w-0">
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Daftar Kategori</div>
        <div class="card-desc">Kategori yang belum punya produk tetap ditampilkan</div>
      </div>

      <div class="card-body pt-0">
        <?php if ($daftar === []): ?>
          <div class="py-10 text-center">
            <p class="text-sm font-medium">Belum ada kategori</p>
            <p class="mt-1 text-xs text-muted-foreground">Tambahkan kategori lewat form di sebelah kanan.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap ring-0">
            <table class="table">
              <thead>
                <tr>
                  <th class="w-10 text-right">#</th>
                  <th>Nama Kategori</th>
                  <th class="text-right">Produk Aktif</th>
                  <th class="text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftar as $i => $k): ?>
                  <?php $jumlah = (int) $k['jumlah_produk']; ?>
                  <tr class="<?= $edit_id === (int) $k['id'] ? 'bg-accent/60' : '' ?>">
                    <td class="table-num text-muted-foreground"><?= $i + 1 ?></td>
                    <td class="font-medium"><?= e($k['nama']) ?></td>
                    <td class="table-num">
                      <?php if ($jumlah === 0): ?>
                        <span class="badge badge-muted">kosong</span>
                      <?php else: ?>
                        <a class="text-primary underline-offset-2 hover:underline"
                           href="<?= e(base_url('admin/produk.php?kategori=' . (int) $k['id'])) ?>">
                          <?= e(angka($jumlah)) ?>
                        </a>
                      <?php endif; ?>
                    </td>
                    <td class="text-right">
                      <div class="inline-flex gap-1">
                        <a class="btn btn-ghost btn-icon size-7" title="Ubah nama"
                           href="<?= e(base_url('admin/kategori.php?edit=' . (int) $k['id'])) ?>">
                          <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
                        </a>
                        <form method="post" class="inline"
                              data-konfirmasi="Hapus kategori &quot;<?= e($k['nama']) ?>&quot;?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                          <button type="submit" title="Hapus"
                                  class="btn btn-ghost btn-icon size-7 text-muted-foreground hover:text-destructive">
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
  <aside class="space-y-4 lg:sticky lg:top-[4.5rem] lg:self-start">
    <form method="post" class="card">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="<?= $edit !== null ? 'ubah' : 'tambah' ?>">
      <?php if ($edit !== null): ?>
        <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
      <?php endif; ?>

      <div class="card-header border-b border-border pb-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="card-title"><?= $edit !== null ? 'Ubah Kategori' : 'Tambah Kategori' ?></div>
            <div class="card-desc"><?= $edit !== null ? e($edit['nama']) : 'Kelompok baru untuk produk' ?></div>
          </div>
          <?php if ($edit !== null): ?>
            <a href="<?= e(base_url('admin/kategori.php')) ?>" class="btn btn-ghost btn-sm">Batal</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="card-body">
        <label class="label" for="nama">Nama kategori <span class="text-destructive">*</span></label>
        <input class="input" type="text" id="nama" name="nama" required maxlength="60" data-autofokus
               value="<?= e($edit['nama'] ?? '') ?>" placeholder="Minuman">
        <p class="mt-1 text-[0.625rem] text-muted-foreground">
          Maksimal 60 karakter dan tidak boleh sama dengan kategori yang sudah ada.
        </p>
      </div>

      <div class="card-footer border-t border-border pt-3">
        <button type="submit" class="btn btn-primary w-full">
          <?= $edit !== null ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
        </button>
      </div>
    </form>

    <div class="alert alert-info">
      <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
      <div>
        <p class="font-medium">Kategori terpakai tidak bisa dihapus</p>
        <p class="mt-0.5 text-[0.6875rem] opacity-80">
          Pindahkan dulu produknya ke kategori lain, baru kategori lamanya bisa dihapus.
        </p>
      </div>
    </div>
  </aside>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
