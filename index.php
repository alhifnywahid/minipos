<?php
declare(strict_types=1);

/**
 * Pintu depan aplikasi: arahkan ke halaman yang sesuai.
 */

require_once __DIR__ . '/includes/bootstrap.php';

if (!$auth->sudahLogin()) {
    redirect(base_url('login.php'));
}

redirect($auth->adalahAdmin() ? base_url('admin/index.php') : base_url('kasir/index.php'));
