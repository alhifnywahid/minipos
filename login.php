<?php
declare(strict_types=1);

/**
 * Halaman login.
 * Sengaja tidak menyertakan header.php karena tampilannya berdiri sendiri
 * (tanpa sidebar) dan halaman ini boleh dibuka tanpa login.
 */

require_once __DIR__ . '/includes/bootstrap.php';

// Sudah login? langsung ke halaman sesuai role.
if ($auth->sudahLogin()) {
    redirect($auth->adalahAdmin() ? base_url('admin/index.php') : base_url('kasir/index.php'));
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $password = $_POST['password'] ?? '';

    if (!cek_csrf($_POST['_token'] ?? null)) {
        $error = 'Sesi Anda kedaluwarsa. Silakan coba lagi.';
    } else {
        $error = $auth->login($username, (string) $password) ?? '';

        if ($error === '') {
            set_flash('success', 'Selamat datang, ' . $auth->nama() . '.');
            redirect($auth->adalahAdmin() ? base_url('admin/index.php') : base_url('kasir/index.php'));
        }
    }
}

$flash = ambil_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk &middot; <?= e(POS_NAMA_TOKO) ?></title>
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

<div class="grid min-h-screen lg:grid-cols-2">

  <!-- Kolom kiri: sambutan -->
  <div class="relative hidden overflow-hidden border-r border-border bg-card lg:flex lg:flex-col lg:justify-between lg:p-10">
    <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-primary/10 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-32 -left-16 size-80 rounded-full bg-accent blur-3xl"></div>

    <div class="relative flex items-center gap-2.5">
      <span class="grid size-9 place-items-center rounded-md bg-primary text-sm font-semibold text-white">P</span>
      <span class="text-sm font-semibold"><?= e(POS_NAMA_TOKO) ?></span>
    </div>

    <div class="relative max-w-sm">
      <h2 class="text-2xl font-semibold leading-tight">
        Kasir, stok, dan laporan<br>dalam satu tempat.
      </h2>
      <p class="mt-3 text-xs leading-relaxed text-muted-foreground">
        Catat penjualan di depan pelanggan, pantau stok barang, dan lihat laporan
        harian - semuanya dari satu aplikasi.
      </p>

      <ul class="mt-6 space-y-2.5">
        <?php foreach ([
            'Keranjang belanja multi-item dengan penjagaan stok',
            'Struk siap cetak ukuran 58 dan 80 mm',
            'Laporan harian dan grafik penjualan 7 hari',
        ] as $poin): ?>
        <li class="flex items-start gap-2 text-xs text-muted-foreground">
          <svg class="mt-0.5 size-3.5 shrink-0 text-accent-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <?= e($poin) ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- Kolom kanan: formulir -->
  <div class="flex items-center justify-center p-6">
    <div class="w-full max-w-sm animate-in">

      <div class="mb-6 lg:hidden">
        <span class="grid size-9 place-items-center rounded-md bg-primary text-sm font-semibold text-white">P</span>
      </div>

      <h1 class="text-lg font-semibold">Masuk ke aplikasi</h1>
      <p class="mt-1 text-xs text-muted-foreground">
        Gunakan akun kasir atau administrator Anda.
      </p>

      <?php foreach ($flash as $f): ?>
        <div class="alert alert-<?= e($f['tipe']) ?> mt-4" role="status"><?= e($f['pesan']) ?></div>
      <?php endforeach; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger mt-4" role="alert">
          <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" class="mt-5 space-y-4" autocomplete="on">
        <?= csrf_field() ?>

        <div>
          <label class="label" for="username">Username</label>
          <input class="input input-lg<?= $error !== '' ? ' input-invalid' : '' ?>"
                 type="text" id="username" name="username"
                 value="<?= e($username) ?>"
                 placeholder="admin"
                 autocomplete="username" required autofocus>
        </div>

        <div>
          <label class="label" for="password">Password</label>
          <div class="relative">
            <input class="input input-lg pr-10<?= $error !== '' ? ' input-invalid' : '' ?>"
                   type="password" id="password" name="password"
                   placeholder="••••••••"
                   autocomplete="current-password" required>
            <button type="button" id="lihat-password"
                    class="absolute right-1 top-1 btn btn-ghost btn-icon size-9"
                    aria-label="Tampilkan password">
              <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-full">
          Masuk
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </button>
      </form>

      <!-- Akun demo: memudahkan asesor mencoba tanpa menghafal -->
      <div class="mt-6 rounded-lg bg-muted/60 p-3.5 ring-1 ring-border">
        <p class="text-[0.6875rem] font-medium uppercase tracking-wide text-muted-foreground">Akun demo</p>
        <div class="mt-2 grid gap-1.5 font-mono text-xs">
          <div class="flex items-center justify-between gap-2">
            <span>admin / admin123</span><span class="badge badge-primary">admin</span>
          </div>
          <div class="flex items-center justify-between gap-2">
            <span>kasir / kasir123</span><span class="badge badge-muted">kasir</span>
          </div>
        </div>
      </div>

      <p class="mt-6 text-center text-[0.6875rem] text-muted-foreground">
        <a class="underline underline-offset-2 hover:text-foreground" href="<?= e(base_url('uji-koneksi.php')) ?>">Uji koneksi basis data</a>
      </p>

    </div>
  </div>
</div>

<script>
document.getElementById('lihat-password').addEventListener('click', function () {
  var f = document.getElementById('password');
  f.type = f.type === 'password' ? 'text' : 'password';
  f.focus();
});
</script>
</body>
</html>
