<?php
/**
 * Kerangka halaman bagian atas: <head>, sidebar, dan topbar.
 *
 * Sebelum menyertakan file ini, halaman wajib menyiapkan:
 *   $judul      - judul halaman
 *   $auth, $db  - dari bootstrap.php
 * Opsional:
 *   $subjudul   - keterangan kecil di bawah judul
 *   $aksi_html  - tombol di kanan judul
 *   $pakai_datatables, $pakai_chartjs - muat library bila true
 */

declare(strict_types=1);

if (!isset($auth) || !$auth->sudahLogin()) {
    redirect(base_url('login.php'));
}

$judul    = $judul    ?? 'POS Kasir Mini';
$subjudul = $subjudul ?? '';
$aksi_html = $aksi_html ?? '';
$user     = $auth->user();
$is_admin = $auth->adalahAdmin();

// Notifikasi stok menipis ditampilkan sebagai lencana di menu produk.
$jumlah_stok_menipis = (int) $db->nilai(
    'SELECT COUNT(*) FROM produk WHERE aktif = 1 AND stok <= stok_min'
);
?>
<!DOCTYPE html>
<html lang="id" class="">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#fafafa">
<title><?= e($judul) ?> &middot; <?= e(POS_NAMA_TOKO) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
<?php if (!empty($pakai_datatables)): ?>
<link rel="stylesheet" href="<?= e(base_url('assets/vendor/datatables/datatables.tailwind.css')) ?>">
<?php endif; ?>
<script>
// Terapkan tema sebelum halaman dilukis agar tidak ada kedipan putih.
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

<div class="flex min-h-screen">

  <!-- ================= SIDEBAR ================= -->
  <aside id="sidebar"
         class="fixed inset-y-0 left-0 z-40 w-60 -translate-x-full border-r border-sidebar-border bg-sidebar
                transition-transform duration-200 lg:translate-x-0 no-print">
    <div class="flex h-full flex-col">

      <!-- Merek -->
      <div class="flex h-14 shrink-0 items-center gap-2.5 border-b border-sidebar-border px-4">
        <span class="grid size-8 place-items-center rounded-md bg-primary text-sm font-semibold text-white">P</span>
        <div class="min-w-0">
          <div class="truncate text-xs font-semibold leading-tight"><?= e(POS_NAMA_TOKO) ?></div>
          <div class="truncate text-[0.625rem] text-muted-foreground">Kasir &amp; Persediaan</div>
        </div>
      </div>

      <!-- Menu -->
      <nav class="flex-1 overflow-y-auto px-2 pb-4">
        <div class="nav-section">Kasir</div>
        <a href="<?= e(base_url('kasir/index.php')) ?>" class="nav-link<?= menu_aktif('index') && str_contains($_SERVER['SCRIPT_NAME'], 'kasir') ? ' nav-link-active' : '' ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
          Transaksi Baru
        </a>
        <a href="<?= e(base_url('kasir/riwayat.php')) ?>" class="nav-link<?= menu_aktif('riwayat') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l4 2"/></svg>
          Riwayat Transaksi
        </a>

        <?php if ($is_admin): ?>
        <div class="nav-section">Administrasi</div>
        <a href="<?= e(base_url('admin/index.php')) ?>" class="nav-link<?= menu_aktif('index') && str_contains($_SERVER['SCRIPT_NAME'], 'admin') ? ' nav-link-active' : '' ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
          Dashboard
        </a>
        <a href="<?= e(base_url('admin/produk.php')) ?>" class="nav-link<?= menu_aktif('produk') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
          <span class="flex-1">Produk</span>
          <?php if ($jumlah_stok_menipis > 0): ?>
            <span class="badge badge-warning"><?= $jumlah_stok_menipis ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= e(base_url('admin/kategori.php')) ?>" class="nav-link<?= menu_aktif('kategori') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
          Kategori
        </a>
        <a href="<?= e(base_url('admin/laporan.php')) ?>" class="nav-link<?= menu_aktif('laporan') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
          Laporan
        </a>
        <a href="<?= e(base_url('admin/user.php')) ?>" class="nav-link<?= menu_aktif('user') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          Pengguna
        </a>
        <?php endif; ?>

        <div class="nav-section">Sistem</div>
        <a href="<?= e(base_url('uji-koneksi.php')) ?>" class="nav-link<?= menu_aktif('uji-koneksi') ?>">
          <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
          Uji Koneksi DB
        </a>
      </nav>

      <!-- Identitas pengguna -->
      <div class="shrink-0 border-t border-sidebar-border p-2">
        <div class="flex items-center gap-2.5 rounded-md px-2 py-2">
          <span class="grid size-8 shrink-0 place-items-center rounded-full bg-accent text-xs font-semibold text-accent-foreground">
            <?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?>
          </span>
          <div class="min-w-0 flex-1">
            <div class="truncate text-xs font-medium"><?= e($user['nama']) ?></div>
            <div class="truncate text-[0.625rem] capitalize text-muted-foreground"><?= e($user['role']) ?></div>
          </div>
          <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-ghost btn-icon" title="Keluar" aria-label="Keluar">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
          </a>
        </div>
      </div>

    </div>
  </aside>

  <!-- Latar gelap saat sidebar terbuka di layar kecil -->
  <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-black/40 lg:hidden no-print"></div>

  <!-- ================= KONTEN ================= -->
  <div class="flex min-w-0 flex-1 flex-col lg:ml-60">

    <!-- Topbar -->
    <header class="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 border-b border-border bg-background/90 px-4 backdrop-blur no-print">
      <button id="sidebar-toggle" class="btn btn-ghost btn-icon lg:hidden" aria-label="Buka menu">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>

      <div class="min-w-0 flex-1">
        <h1 class="truncate text-sm font-semibold leading-tight"><?= e($judul) ?></h1>
        <?php if ($subjudul !== ''): ?>
          <p class="truncate text-xs text-muted-foreground"><?= e($subjudul) ?></p>
        <?php endif; ?>
      </div>

      <?php if ($aksi_html !== ''): ?>
        <div class="flex shrink-0 items-center gap-2"><?= $aksi_html ?></div>
      <?php endif; ?>

      <button id="tema-toggle" class="btn btn-ghost btn-icon" aria-label="Ganti tema terang/gelap" title="Ganti tema">
        <svg class="size-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        <svg class="hidden size-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/></svg>
      </button>
    </header>

    <!-- Isi halaman -->
    <main class="min-w-0 flex-1 p-4 lg:p-6">

      <?php $flash = ambil_flash(); ?>
      <?php if ($flash !== []): ?>
        <div class="mb-4 space-y-2">
          <?php foreach ($flash as $f): ?>
            <div class="alert alert-<?= e($f['tipe']) ?> animate-in" role="status">
              <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <?php if ($f['tipe'] === 'success'): ?>
                  <path d="M20 6 9 17l-5-5"/>
                <?php elseif ($f['tipe'] === 'danger'): ?>
                  <circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>
                <?php else: ?>
                  <circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>
                <?php endif; ?>
              </svg>
              <span class="flex-1"><?= e($f['pesan']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
