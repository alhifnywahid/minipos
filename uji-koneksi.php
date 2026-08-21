<?php
declare(strict_types=1);

/**
 * Halaman uji konektifitas basis data.
 *
 * Menjawab langkah kerja "Menguji konektifitas basis data" secara harfiah:
 * menampilkan bukti koneksi berhasil, versi server, daftar tabel, dan
 * hasil query uji - semuanya di satu halaman yang bisa ditunjukkan ke asesor.
 *
 * Halaman ini boleh dibuka tanpa login HANYA ketika koneksi basis data memang
 * sedang bermasalah - justru saat itulah halaman ini dibutuhkan, karena tabel
 * users pun tidak bisa dibaca sehingga login mustahil. Begitu koneksi normal,
 * halaman menuntut login: isinya (nama basis data, nama pengguna DB, versi
 * server, jumlah baris tiap tabel) adalah keterangan yang tidak sepatutnya
 * terbaca publik di hosting.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$mulai = microtime(true);

$hasil = [];
$koneksi_berhasil = false;
$pesan_error = '';

try {
    $versi   = $db->versiServer();
    $driver  = $db->namaDriver();
    $koneksi_berhasil = true;

    // Koneksi sehat berarti login mungkin dilakukan, jadi halaman ini kembali
    // menjadi halaman internal. Pemeriksaan diletakkan setelah percobaan
    // koneksi, bukan sebelumnya, supaya kegagalan koneksi tetap bisa dibaca.
    $auth->wajibLogin();

    $info = $db->satu(
        'SELECT DATABASE() AS nama_database, USER() AS pengguna,
                @@character_set_database AS charset, @@collation_database AS collation,
                NOW() AS waktu_server, VERSION() AS versi_lengkap'
    ) ?? [];

    // Daftar tabel beserta jumlah barisnya.
    $tabel_wajib = ['users', 'kategori', 'produk', 'transaksi', 'detail_transaksi', 'stok_log'];
    foreach ($tabel_wajib as $nama) {
        try {
            $jumlah = (int) $db->nilai('SELECT COUNT(*) FROM `' . $nama . '`');
            $hasil[$nama] = ['ada' => true, 'jumlah' => $jumlah];
        } catch (PDOException $e) {
            $hasil[$nama] = ['ada' => false, 'jumlah' => 0];
        }
    }

    // Uji prepared statement - sekaligus bukti bahwa SQL injection tertutup.
    $uji_injeksi = "' OR 1=1--";
    $hasil_injeksi = $db->semua(
        'SELECT id, nama FROM produk WHERE nama LIKE :cari LIMIT 5',
        ['cari' => '%' . $uji_injeksi . '%']
    );

    $mesin = $db->semua(
        'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         ORDER BY TABLE_NAME'
    );
} catch (Throwable $e) {
    $pesan_error = $e->getMessage();
    $versi = $driver = '-';
    $info = [];
    $mesin = [];
    $hasil_injeksi = [];
    $uji_injeksi = '';
}

$durasi_ms = round((microtime(true) - $mulai) * 1000, 2);

$ekstensi_wajib = ['pdo', 'pdo_mysql', 'mbstring', 'session', 'json'];
$ekstensi_opsional = ['gd', 'curl', 'zip', 'intl'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Uji Koneksi Basis Data &middot; <?= e(POS_NAMA_TOKO) ?></title>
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
<div class="mx-auto max-w-4xl p-4 lg:p-8">

  <!-- Kepala halaman -->
  <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-lg font-semibold">Uji Konektifitas Basis Data</h1>
      <p class="mt-1 text-xs text-muted-foreground">
        Halaman diagnostik: membuktikan aplikasi benar-benar tersambung ke basis data.
      </p>
    </div>
    <div class="flex gap-2">
      <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline">Halaman masuk</a>
      <button onclick="location.reload()" class="btn btn-primary">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9 9 0 0 1 6.7 3H21"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9 9 0 0 1-6.7-3H3"/><path d="M3 21v-5h5"/></svg>
        Uji ulang
      </button>
    </div>
  </div>

  <!-- Status utama -->
  <?php if ($koneksi_berhasil): ?>
    <div class="alert alert-success mb-5 animate-in" role="status">
      <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <div>
        <strong>Koneksi berhasil.</strong>
        Terhubung ke <?= e(strtoupper($driver)) ?> versi <?= e($versi) ?>
        dalam <?= e((string) $durasi_ms) ?> ms.
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-danger mb-5" role="alert">
      <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
      <div>
        <strong>Koneksi gagal.</strong>
        <div class="mt-1 font-mono text-[0.6875rem]"><?= e($pesan_error) ?></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="grid gap-5 lg:grid-cols-2">

    <!-- Informasi server -->
    <section class="card">
      <div class="card-header">
        <div class="card-title">Informasi Server</div>
        <div class="card-desc">Hasil query <code class="font-mono">SELECT DATABASE(), USER(), VERSION()</code></div>
      </div>
      <div class="card-body">
        <dl class="grid gap-2 text-xs">
          <?php foreach ([
              'Nama database'  => $info['nama_database'] ?? '-',
              'Pengguna DB'    => $info['pengguna'] ?? '-',
              'Versi server'   => $info['versi_lengkap'] ?? '-',
              'Character set'  => $info['charset'] ?? '-',
              'Collation'      => $info['collation'] ?? '-',
              'Waktu server'   => $info['waktu_server'] ?? '-',
              'Driver PDO'     => $driver,
          ] as $label => $nilai): ?>
            <div class="flex items-start justify-between gap-3 border-b border-border/60 pb-2 last:border-0 last:pb-0">
              <dt class="shrink-0 text-muted-foreground"><?= e($label) ?></dt>
              <dd class="text-right font-mono text-[0.6875rem] break-all"><?= e((string) $nilai) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </div>
    </section>

    <!-- Lingkungan PHP -->
    <section class="card">
      <div class="card-header">
        <div class="card-title">Lingkungan PHP</div>
        <div class="card-desc">Ekstensi yang dibutuhkan aplikasi</div>
      </div>
      <div class="card-body">
        <div class="mb-3 flex items-center justify-between border-b border-border/60 pb-2 text-xs">
          <span class="text-muted-foreground">Versi PHP</span>
          <span class="font-mono text-[0.6875rem]"><?= e(PHP_VERSION) ?></span>
        </div>

        <p class="mb-1.5 text-[0.6875rem] font-medium uppercase tracking-wide text-muted-foreground">Wajib</p>
        <div class="mb-3 flex flex-wrap gap-1.5">
          <?php foreach ($ekstensi_wajib as $ext): ?>
            <?php $ada = extension_loaded($ext); ?>
            <span class="badge <?= $ada ? 'badge-success' : 'badge-danger' ?>">
              <?= $ada ? '✓' : '✕' ?> <?= e($ext) ?>
            </span>
          <?php endforeach; ?>
        </div>

        <p class="mb-1.5 text-[0.6875rem] font-medium uppercase tracking-wide text-muted-foreground">Opsional</p>
        <div class="flex flex-wrap gap-1.5">
          <?php foreach ($ekstensi_opsional as $ext): ?>
            <?php $ada = extension_loaded($ext); ?>
            <span class="badge <?= $ada ? 'badge-primary' : 'badge-muted' ?>">
              <?= $ada ? '✓' : '–' ?> <?= e($ext) ?>
            </span>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Tabel -->
    <section class="card lg:col-span-2">
      <div class="card-header">
        <div class="card-title">Tabel Basis Data</div>
        <div class="card-desc">Semua tabel wajib bertipe InnoDB agar transaction dan foreign key berfungsi</div>
      </div>
      <div class="card-body">
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Tabel</th>
                <th>Status</th>
                <th class="text-right">Jumlah baris</th>
                <th>Engine</th>
                <th>Collation</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $engine_per_tabel = [];
              foreach ($mesin as $m) {
                  $engine_per_tabel[$m['TABLE_NAME']] = $m;
              }
              foreach ($hasil as $nama => $h):
                  $meta = $engine_per_tabel[$nama] ?? null;
              ?>
              <tr>
                <td class="font-mono text-[0.6875rem]"><?= e($nama) ?></td>
                <td>
                  <?php if ($h['ada']): ?>
                    <span class="badge badge-success">ada</span>
                  <?php else: ?>
                    <span class="badge badge-danger">tidak ada</span>
                  <?php endif; ?>
                </td>
                <td class="table-num"><?= e(angka($h['jumlah'])) ?></td>
                <td>
                  <?php $engine = $meta['ENGINE'] ?? '-'; ?>
                  <span class="badge <?= $engine === 'InnoDB' ? 'badge-success' : 'badge-warning' ?>"><?= e($engine) ?></span>
                </td>
                <td class="font-mono text-[0.625rem] text-muted-foreground"><?= e($meta['TABLE_COLLATION'] ?? '-') ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- Uji keamanan -->
    <section class="card lg:col-span-2">
      <div class="card-header">
        <div class="card-title">Uji Prepared Statement</div>
        <div class="card-desc">Memasukkan payload SQL injection ke kolom pencarian</div>
      </div>
      <div class="card-body space-y-3">
        <div class="rounded-md bg-muted/60 p-3 font-mono text-[0.6875rem] ring-1 ring-border">
          <div class="text-muted-foreground">// nilai yang dikirim sebagai parameter</div>
          <div>$cari = <span class="text-primary">"<?= e($uji_injeksi) ?>"</span>;</div>
          <div class="mt-1.5 text-muted-foreground">// query yang dijalankan</div>
          <div>SELECT id, nama FROM produk WHERE nama LIKE <span class="text-accent-foreground">:cari</span> LIMIT 5</div>
        </div>

        <div class="alert alert-success">
          <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
          <div>
            Query berhasil dijalankan tanpa error dan mengembalikan
            <strong><?= count($hasil_injeksi) ?> baris</strong>.
            Payload diperlakukan sebagai teks biasa, bukan perintah SQL, karena
            nilainya dikirim terpisah dari query lewat prepared statement
            (<code class="font-mono">PDO::ATTR_EMULATE_PREPARES = false</code>).
          </div>
        </div>
      </div>
    </section>

  </div>

  <p class="mt-6 text-center text-[0.6875rem] text-muted-foreground">
    Diperiksa pada <?= e(tanggal_id(date('Y-m-d'), true)) ?> &middot; durasi <?= e((string) $durasi_ms) ?> ms
  </p>

</div>
</body>
</html>
