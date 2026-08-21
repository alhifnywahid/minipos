<?php
/**
 * CONTOH konfigurasi database.
 *
 * Salin file ini menjadi koneksi.local.php lalu sesuaikan isinya.
 * koneksi.local.php sengaja tidak diikutkan ke Git.
 *
 * Nilai untuk pengembangan di WSL/localhost:
 *   host 127.0.0.1 (JANGAN 'localhost' - di Linux itu memaksa unix socket)
 *
 * Nilai untuk InfinityFree / hosting gratis lain:
 *   host diambil dari panel, contoh 'sql123.infinityfree.com'
 *   nama & user berformat 'if0_12345678_pos' dan 'if0_12345678'
 */
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'nama' => 'pos_kasir',
    'user' => 'pos_user',
    'pass' => 'ISI-PASSWORD-DI-SINI',
];
