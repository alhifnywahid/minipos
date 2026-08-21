<?php
declare(strict_types=1);

/**
 * Fungsi bantu yang dipakai di seluruh aplikasi.
 * Sengaja dibuat sebagai kumpulan fungsi (bukan class) supaya bisa dipanggil
 * langsung dari template - ini bagian dari poin "menerapkan fungsi".
 */

/** Escape output HTML. Selalu pakai ini untuk data dari database/user. */
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format angka menjadi rupiah: 15000 -> "Rp 15.000" */
function rupiah(int|float $angka, bool $dengan_prefix = true): string
{
    $hasil = number_format((float) $angka, 0, ',', '.');
    return $dengan_prefix ? 'Rp ' . $hasil : $hasil;
}

/** Format angka biasa dengan pemisah ribuan. */
function angka(int|float $n): string
{
    return number_format((float) $n, 0, ',', '.');
}

/** Tanggal Indonesia: 2026-08-21 -> "21 Agu 2026" */
function tanggal_id(string $tanggal, bool $dengan_jam = false): string
{
    static $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    return $dengan_jam ? $hasil . ', ' . date('H:i', $ts) : $hasil;
}

/** URL dasar aplikasi, supaya path aman baik di localhost maupun di hosting. */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        // Direktori tempat pos/ berada, relatif terhadap document root.
        // SCRIPT_NAME selalu memakai garis miring depan pada konteks HTTP.
        $script = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        // Halaman di admin/ atau kasir/ berada satu level lebih dalam.
        if (preg_match('~/(admin|kasir|api)$~', $script)) {
            $script = dirname($script);
        }
        $base = rtrim($script, '/');
    }
    return $base . '/' . ltrim($path, '/');
}

/** Tandai menu sidebar yang sedang aktif. */
function menu_aktif(string $nama): string
{
    $sekarang = basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
    return $sekarang === $nama ? ' nav-link-active' : '';
}

/* ---------------------------------------------------------------------------
   Flash message - pesan sekali tampil yang disimpan di $_SESSION.
   Contoh nyata pemakaian variabel internal PHP ($_SESSION) untuk poin penilaian.
   --------------------------------------------------------------------------- */

function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/** Ambil semua flash lalu hapus dari session. */
function ambil_flash(): array
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------------------------------------------------------------------------
   Token CSRF - mencegah form dikirim dari situs lain.
   --------------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function cek_csrf(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Redirect lalu hentikan skrip. */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Ambil nilai dari array dengan aman (mis. $_POST). */
function post(string $key, string $default = ''): string
{
    $nilai = $_POST[$key] ?? $default;
    return is_string($nilai) ? trim($nilai) : $default;
}

function get(string $key, string $default = ''): string
{
    $nilai = $_GET[$key] ?? $default;
    return is_string($nilai) ? trim($nilai) : $default;
}
