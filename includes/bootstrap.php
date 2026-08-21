<?php
declare(strict_types=1);

/**
 * Titik masuk bersama: dipanggil paling atas di setiap halaman.
 * Mengatur session, memuat helper dan seluruh class, lalu menyiapkan
 * objek $db, $auth, dan $cart yang siap dipakai.
 */

// --- Pengaturan aplikasi -------------------------------------------------
const POS_NAMA_TOKO   = 'POS Kasir Mini';
const POS_ALAMAT_TOKO = 'Jl. Merdeka No. 17, Bandung';
const POS_TELP_TOKO   = '0812-3456-7890';
const POS_PAJAK_PERSEN = 0;   // 0 = tanpa pajak; ubah ke 11 untuk PPN 11%

// --- Zona waktu & pelaporan error ---------------------------------------
date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

// Di hosting produksi, pesan error tidak boleh tampil ke pengunjung.
$mode_pengembangan = in_array(
    $_SERVER['SERVER_NAME'] ?? '',
    ['localhost', '127.0.0.1'],
    true
);
ini_set('display_errors', $mode_pengembangan ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// --- Session yang aman --------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,                        // tidak bisa dibaca JavaScript
        'samesite' => 'Lax',                       // tidak dikirim dari situs lain
        'secure'   => !empty($_SERVER['HTTPS']),   // hanya lewat HTTPS bila tersedia
    ]);
    session_start();
}

// --- Muat helper & class -----------------------------------------------
require_once __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// --- Objek yang dipakai di seluruh aplikasi ----------------------------
$db   = Database::instance();
$auth = new Auth($db);
$cart = new Cart();
