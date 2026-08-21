<?php
declare(strict_types=1);

/**
 * Manajemen pengguna: kasir dan administrator.
 *
 * Password selalu melalui password_hash() sebelum masuk basis data. Kolom
 * password di tabel users berukuran 255 karakter justru karena isinya hash,
 * bukan teks apa adanya.
 *
 * Ada tiga penjaga yang tidak boleh dilanggar:
 *   1. Akun sendiri tidak bisa dinonaktifkan atau dihapus dari halaman ini.
 *   2. Administrator terakhir tidak bisa dihapus atau diturunkan jadi kasir.
 *   3. Pengguna yang sudah punya transaksi hanya dinonaktifkan, tidak dihapus,
 *      karena foreign key transaksi.user_id memakai RESTRICT.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibAdmin();

/** Menghitung administrator yang masih aktif, dipakai oleh penjaga nomor 2. */
function jumlah_admin_aktif(Database $db, int $kecuali_id = 0): int
{
    return (int) $db->nilai(
        'SELECT COUNT(*) FROM users WHERE role = "admin" AND aktif = 1 AND id <> :id',
        ['id' => $kecuali_id]
    );
}

/* ------------------------------------------------------------ proses POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cek_csrf($_POST['_token'] ?? null)) {
        set_flash('danger', 'Sesi kedaluwarsa. Silakan ulangi.');
        redirect(base_url('admin/user.php'));
    }

    $aksi = post('aksi');
    $id   = (int) post('id');

    $sukses = false;
    $pesan  = 'Aksi tidak dikenali.';
    $balik  = base_url('admin/user.php');

    // --- Hapus / nonaktifkan --------------------------------------------
    if ($aksi === 'hapus') {
        $target = $db->satu('SELECT * FROM users WHERE id = :id', ['id' => $id]);

        if ($target === null) {
            $pesan = 'Pengguna tidak ditemukan.';
        } elseif ($id === $auth->id()) {
            $pesan = 'Anda tidak bisa menghapus akun yang sedang dipakai.';
        } elseif ($target['role'] === 'admin' && jumlah_admin_aktif($db, $id) < 1) {
            $pesan = 'Ini administrator terakhir. Angkat administrator lain lebih dahulu.';
        } else {
            $punya_transaksi = (int) $db->nilai(
                'SELECT COUNT(*) FROM transaksi WHERE user_id = :id',
                ['id' => $id]
            );

            if ($punya_transaksi > 0) {
                $db->eksekusi('UPDATE users SET aktif = 0 WHERE id = :id', ['id' => $id]);
                $sukses = true;
                $pesan  = 'Pengguna "' . $target['nama'] . '" dinonaktifkan karena sudah punya '
                        . angka($punya_transaksi) . ' transaksi. Riwayatnya tetap utuh.';
            } else {
                $db->eksekusi('DELETE FROM users WHERE id = :id', ['id' => $id]);
                $sukses = true;
                $pesan  = 'Pengguna "' . $target['nama'] . '" dihapus.';
            }
        }
    }

    // --- Ganti status aktif ---------------------------------------------
    elseif ($aksi === 'status') {
        $target = $db->satu('SELECT * FROM users WHERE id = :id', ['id' => $id]);

        if ($target === null) {
            $pesan = 'Pengguna tidak ditemukan.';
        } elseif ($id === $auth->id()) {
            $pesan = 'Anda tidak bisa menonaktifkan akun sendiri.';
        } elseif ((int) $target['aktif'] === 1 && $target['role'] === 'admin' && jumlah_admin_aktif($db, $id) < 1) {
            $pesan = 'Ini administrator aktif terakhir, statusnya tidak boleh dimatikan.';
        } else {
            $baru = (int) $target['aktif'] === 1 ? 0 : 1;
            $db->eksekusi('UPDATE users SET aktif = :a WHERE id = :id', ['a' => $baru, 'id' => $id]);
            $sukses = true;
            $pesan  = 'Pengguna "' . $target['nama'] . '" sekarang ' . ($baru === 1 ? 'aktif' : 'nonaktif') . '.';
        }
    }

    // --- Simpan (tambah atau ubah) ---------------------------------------
    else {
        $username = strtolower(trim(post('username')));
        $nama     = trim(post('nama'));
        $role     = post('role') === 'admin' ? 'admin' : 'kasir';
        $password = post('password');
        $ulangi   = post('password2');

        $salah = null;

        if ($username === '') {
            $salah = 'Username wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
            $salah = 'Username 3–50 karakter, hanya huruf kecil, angka, titik, dan garis bawah.';
        } elseif ($nama === '') {
            $salah = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($nama) > 100) {
            $salah = 'Nama lengkap maksimal 100 karakter.';
        } elseif ($id < 1 && $password === '') {
            $salah = 'Password wajib diisi untuk pengguna baru.';
        } elseif ($password !== '' && mb_strlen($password) < 6) {
            $salah = 'Password minimal 6 karakter.';
        } elseif ($password !== $ulangi) {
            $salah = 'Ulangi password tidak sama dengan password.';
        }

        // Penjaga: administrator terakhir tidak boleh diturunkan jadi kasir.
        if ($salah === null && $id > 0 && $role === 'kasir') {
            $lama = $db->satu('SELECT role FROM users WHERE id = :id', ['id' => $id]);
            if ($lama !== null && $lama['role'] === 'admin' && jumlah_admin_aktif($db, $id) < 1) {
                $salah = 'Ini administrator terakhir, perannya tidak boleh diturunkan.';
            }
        }

        if ($salah !== null) {
            $pesan = $salah;
            $balik = base_url('admin/user.php' . ($id > 0 ? '?edit=' . $id : ''));
        } else {
            try {
                if ($id > 0) {
                    if ($password === '') {
                        // Password dibiarkan seperti semula bila kolomnya kosong.
                        $db->eksekusi(
                            'UPDATE users SET username = :u, nama = :n, role = :r WHERE id = :id',
                            ['u' => $username, 'n' => $nama, 'r' => $role, 'id' => $id]
                        );
                    } else {
                        $db->eksekusi(
                            'UPDATE users SET username = :u, nama = :n, role = :r, password = :p WHERE id = :id',
                            [
                                'u'  => $username,
                                'n'  => $nama,
                                'r'  => $role,
                                'p'  => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                                'id' => $id,
                            ]
                        );
                    }
                    $sukses = true;
                    $pesan  = 'Pengguna "' . $nama . '" diperbarui.';
                } else {
                    $db->eksekusi(
                        'INSERT INTO users (username, password, nama, role) VALUES (:u, :p, :n, :r)',
                        [
                            'u' => $username,
                            'p' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                            'n' => $nama,
                            'r' => $role,
                        ]
                    );
                    $sukses = true;
                    $pesan  = 'Pengguna "' . $nama . '" ditambahkan sebagai ' . $role . '.';
                }
            } catch (PDOException $ex) {
                // 23000 = pelanggaran UNIQUE pada kolom username.
                if ($ex->getCode() === '23000') {
                    $pesan = 'Username "' . $username . '" sudah dipakai.';
                } else {
                    error_log('admin/user.php: ' . $ex->getMessage());
                    $pesan = 'Data pengguna gagal disimpan.';
                }
                $balik = base_url('admin/user.php' . ($id > 0 ? '?edit=' . $id : ''));
            }
        }
    }

    set_flash($sukses ? 'success' : 'danger', $pesan);
    redirect($sukses ? base_url('admin/user.php') : $balik);
}

/* -------------------------------------------------------------- tampilkan */
$daftar = $db->semua(
    'SELECT u.id, u.username, u.nama, u.role, u.aktif, u.created_at,
            COUNT(t.id)          AS jumlah_transaksi,
            COALESCE(SUM(t.total), 0) AS total_penjualan,
            MAX(t.waktu)         AS transaksi_terakhir
     FROM users u
     LEFT JOIN transaksi t ON t.user_id = u.id
     GROUP BY u.id, u.username, u.nama, u.role, u.aktif, u.created_at
     ORDER BY u.role ASC, u.nama ASC'
);

$edit_id = (int) get('edit', '0');
$edit    = $edit_id > 0 ? $db->satu('SELECT * FROM users WHERE id = :id', ['id' => $edit_id]) : null;

if ($edit_id > 0 && $edit === null) {
    set_flash('danger', 'Pengguna yang ingin diubah tidak ditemukan.');
    redirect(base_url('admin/user.php'));
}

$jumlah_admin = 0;
$jumlah_kasir = 0;
foreach ($daftar as $u) {
    if ($u['role'] === 'admin') {
        $jumlah_admin++;
    } else {
        $jumlah_kasir++;
    }
}

$judul    = 'Kelola Pengguna';
$subjudul = angka($jumlah_admin) . ' administrator · ' . angka($jumlah_kasir) . ' kasir';

require __DIR__ . '/../includes/header.php';
?>

<div class="grid gap-4 xl:grid-cols-[1fr_21rem]">

  <!-- =============================== DAFTAR =============================== -->
  <section class="min-w-0">
    <div class="card">
      <div class="card-header border-b border-border pb-3">
        <div class="card-title">Daftar Pengguna</div>
        <div class="card-desc">Jumlah transaksi tiap pengguna ikut ditampilkan</div>
      </div>

      <div class="card-body pt-0">
        <div class="table-wrap ring-0">
          <table class="table">
            <thead>
              <tr>
                <th>Nama / Username</th>
                <th>Peran</th>
                <th class="text-right">Transaksi</th>
                <th class="text-right">Total Penjualan</th>
                <th>Terakhir Transaksi</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftar as $u): ?>
                <?php
                $ini_saya = (int) $u['id'] === $auth->id();
                $nonaktif = (int) $u['aktif'] !== 1;
                ?>
                <tr class="<?= $nonaktif ? 'opacity-55' : '' ?>">
                  <td>
                    <div class="flex items-center gap-2.5">
                      <span class="grid size-8 shrink-0 place-items-center rounded-full text-[0.6875rem] font-semibold
                                   <?= $u['role'] === 'admin' ? 'bg-primary/12 text-primary' : 'bg-muted text-muted-foreground' ?>">
                        <?= e(mb_strtoupper(mb_substr($u['nama'], 0, 2))) ?>
                      </span>
                      <span class="min-w-0">
                        <span class="block truncate font-medium">
                          <?= e($u['nama']) ?>
                          <?php if ($ini_saya): ?>
                            <span class="badge badge-primary ml-1">Anda</span>
                          <?php endif; ?>
                        </span>
                        <span class="block truncate font-mono text-[0.625rem] text-muted-foreground">
                          @<?= e($u['username']) ?>
                        </span>
                      </span>
                    </div>
                  </td>
                  <td>
                    <span class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : 'badge-muted' ?>">
                      <?= e($u['role']) ?>
                    </span>
                  </td>
                  <td class="table-num"><?= e(angka((int) $u['jumlah_transaksi'])) ?></td>
                  <td class="table-num"><?= e(rupiah((float) $u['total_penjualan'])) ?></td>
                  <td class="whitespace-nowrap text-[0.6875rem] text-muted-foreground">
                    <?= $u['transaksi_terakhir'] !== null ? e(tanggal_id($u['transaksi_terakhir'], true)) : '–' ?>
                  </td>
                  <td>
                    <span class="badge <?= $nonaktif ? 'badge-danger' : 'badge-success' ?>">
                      <?= $nonaktif ? 'nonaktif' : 'aktif' ?>
                    </span>
                  </td>
                  <td class="text-right">
                    <div class="inline-flex gap-1">
                      <a class="btn btn-ghost btn-icon size-7" title="Ubah"
                         href="<?= e(base_url('admin/user.php?edit=' . (int) $u['id'])) ?>">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
                      </a>

                      <?php if (!$ini_saya): ?>
                        <form method="post" class="inline"
                              data-konfirmasi="<?= $nonaktif ? 'Aktifkan' : 'Nonaktifkan' ?> pengguna &quot;<?= e($u['nama']) ?>&quot;?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="status">
                          <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                          <button type="submit" class="btn btn-ghost btn-icon size-7"
                                  title="<?= $nonaktif ? 'Aktifkan' : 'Nonaktifkan' ?>">
                            <?php if ($nonaktif): ?>
                              <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            <?php else: ?>
                              <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                            <?php endif; ?>
                          </button>
                        </form>

                        <form method="post" class="inline"
                              data-konfirmasi="Hapus pengguna &quot;<?= e($u['nama']) ?>&quot;? Bila sudah punya transaksi, akun hanya dinonaktifkan.">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                          <button type="submit" title="Hapus"
                                  class="btn btn-ghost btn-icon size-7 text-muted-foreground hover:text-destructive">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <!-- ================================ FORM ================================ -->
  <aside class="space-y-4 xl:sticky xl:top-[4.5rem] xl:self-start">
    <form method="post" class="card" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <?php if ($edit !== null): ?>
        <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
      <?php endif; ?>

      <div class="card-header border-b border-border pb-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="card-title"><?= $edit !== null ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></div>
            <div class="card-desc"><?= $edit !== null ? '@' . e($edit['username']) : 'Akun kasir atau administrator baru' ?></div>
          </div>
          <?php if ($edit !== null): ?>
            <a href="<?= e(base_url('admin/user.php')) ?>" class="btn btn-ghost btn-sm">Batal</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="card-body space-y-3">
        <div>
          <label class="label" for="username">Username <span class="text-destructive">*</span></label>
          <input class="input font-mono" type="text" id="username" name="username" required maxlength="50"
                 pattern="[a-z0-9_.]{3,50}" autocomplete="off"
                 value="<?= e($edit['username'] ?? '') ?>" placeholder="kasir2">
          <p class="mt-1 text-[0.625rem] text-muted-foreground">Huruf kecil, angka, titik, garis bawah. Minimal 3 karakter.</p>
        </div>

        <div>
          <label class="label" for="nama">Nama lengkap <span class="text-destructive">*</span></label>
          <input class="input" type="text" id="nama" name="nama" required maxlength="100"
                 value="<?= e($edit['nama'] ?? '') ?>" placeholder="Siti Aminah">
        </div>

        <div>
          <label class="label" for="role">Peran</label>
          <select class="select" id="role" name="role">
            <option value="kasir" <?= ($edit['role'] ?? 'kasir') === 'kasir' ? 'selected' : '' ?>>
              Kasir - hanya transaksi &amp; riwayat sendiri
            </option>
            <option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
              Administrator - akses penuh
            </option>
          </select>
        </div>

        <div class="rounded-md bg-muted/50 p-3 ring-1 ring-border">
          <div>
            <label class="label" for="password">
              Password <?= $edit !== null ? '' : '<span class="text-destructive">*</span>' ?>
            </label>
            <input class="input" type="password" id="password" name="password" minlength="6"
                   autocomplete="new-password" <?= $edit !== null ? '' : 'required' ?>
                   placeholder="<?= $edit !== null ? 'kosongkan bila tidak diubah' : 'minimal 6 karakter' ?>">
          </div>
          <div class="mt-2.5">
            <label class="label" for="password2">Ulangi password</label>
            <input class="input" type="password" id="password2" name="password2" minlength="6"
                   autocomplete="new-password" placeholder="ulangi password di atas">
          </div>
          <p class="mt-2 text-[0.625rem] leading-relaxed text-muted-foreground">
            Password yang sudah tersimpan tidak bisa dilihat kembali. Bila pengguna lupa
            passwordnya, buatkan password baru di kolom ini.
          </p>
        </div>
      </div>

      <div class="card-footer border-t border-border pt-3">
        <button type="submit" class="btn btn-primary w-full">
          <?= $edit !== null ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
        </button>
      </div>
    </form>

    <div class="alert alert-warning">
      <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4M12 17h.01"/></svg>
      <div>
        <p class="font-medium">Aturan pengaman</p>
        <ul class="mt-1 space-y-0.5 text-[0.6875rem] opacity-80">
          <li>Akun sendiri tidak bisa dihapus atau dinonaktifkan.</li>
          <li>Administrator aktif terakhir tidak bisa dihapus atau diturunkan.</li>
          <li>Pengguna yang punya transaksi hanya dinonaktifkan supaya riwayat tetap utuh.</li>
        </ul>
      </div>
    </div>
  </aside>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
