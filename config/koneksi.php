<?php
declare(strict_types=1);

/**
 * Koneksi basis data - satu-satunya tempat kredensial dibaca.
 *
 * Kredensial TIDAK ditulis di file ini. Nilainya diambil dari
 * config/koneksi.local.php yang tidak diikutkan ke Git (lihat .gitignore),
 * sehingga password database tidak pernah bocor ke GitHub dan file ini bisa
 * dipakai apa adanya baik di localhost maupun di hosting.
 *
 * Cara pakai di hosting: salin koneksi.local.contoh.php menjadi
 * koneksi.local.php lalu isi dengan kredensial dari panel hosting.
 */

$file_lokal = __DIR__ . '/koneksi.local.php';

if (!is_file($file_lokal)) {
    http_response_code(500);
    exit(
        'Konfigurasi database belum ada. Salin config/koneksi.local.contoh.php '
        . 'menjadi config/koneksi.local.php lalu isi kredensialnya.'
    );
}

/** @var array{host:string,port?:string|int,nama:string,user:string,pass:string} $konfigurasi */
$konfigurasi = require $file_lokal;

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $konfigurasi['host'],
    (string) ($konfigurasi['port'] ?? 3306),
    $konfigurasi['nama']
);

try {
    $pdo = new PDO($dsn, $konfigurasi['user'], $konfigurasi['pass'], [
        // Setiap kegagalan query melempar exception, tidak diam-diam lolos.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Hasil fetch berupa array asosiatif.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Prepared statement asli di sisi server, bukan emulasi.
        // Ini yang membuat serangan SQL injection tidak mungkin terjadi.
        PDO::ATTR_EMULATE_PREPARES   => false,
        // Angka DECIMAL dikembalikan sebagai string agar tidak kehilangan presisi.
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);
} catch (PDOException $e) {
    // Pesan asli disimpan ke log, bukan ditampilkan ke pengunjung.
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Tidak dapat terhubung ke basis data. Hubungi administrator.');
}

return $pdo;
