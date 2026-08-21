<?php
declare(strict_types=1);

/** Keluar dari aplikasi lalu kembali ke halaman login. */

require_once __DIR__ . '/includes/bootstrap.php';

$auth->logout();

// Session baru khusus untuk menampung pesan perpisahan.
session_start();
set_flash('info', 'Anda sudah keluar dari aplikasi.');

redirect(base_url('login.php'));
