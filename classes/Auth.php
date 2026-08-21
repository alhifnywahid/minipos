<?php
declare(strict_types=1);

/**
 * Login, logout, dan penjagaan halaman berdasarkan role.
 *
 * Password diverifikasi dengan password_verify() terhadap hash bcrypt -
 * password asli tidak pernah disimpan di database.
 */
final class Auth
{
    public function __construct(private Database $db)
    {
    }

    /** Coba login. Mengembalikan pesan error, atau null bila berhasil. */
    public function login(string $username, string $password): ?string
    {
        if ($username === '' || $password === '') {
            return 'Username dan password wajib diisi.';
        }

        $user = $this->db->satu(
            'SELECT id, username, password, nama, role, aktif
             FROM users WHERE username = :u LIMIT 1',
            ['u' => $username]
        );

        // Pesan disengaja sama untuk username salah maupun password salah,
        // supaya penyerang tidak bisa menebak username mana yang ada.
        if ($user === null || !password_verify($password, $user['password'])) {
            return 'Username atau password salah.';
        }

        if ((int) $user['aktif'] !== 1) {
            return 'Akun ini sedang tidak aktif. Hubungi administrator.';
        }

        // Cegah session fixation: ganti ID session setelah login berhasil.
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'nama'  => $user['nama'],
            'role'  => $user['role'],
            'username' => $user['username'],
        ];
        $_SESSION['login_at'] = time();

        return null;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function sudahLogin(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    /** @return array{id:int,nama:string,role:string,username:string}|null */
    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public function nama(): string
    {
        return (string) ($_SESSION['user']['nama'] ?? '');
    }

    public function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? '');
    }

    public function adalahAdmin(): bool
    {
        return $this->role() === 'admin';
    }

    /** Wajib login. Bila belum, dialihkan ke halaman login. */
    public function wajibLogin(): void
    {
        if (!$this->sudahLogin()) {
            set_flash('warning', 'Silakan masuk terlebih dahulu.');
            redirect(base_url('login.php'));
        }
    }

    /** Wajib login DAN role admin. Kasir yang mencoba masuk akan ditolak. */
    public function wajibAdmin(): void
    {
        $this->wajibLogin();
        if (!$this->adalahAdmin()) {
            set_flash('danger', 'Halaman itu hanya untuk administrator.');
            redirect(base_url('kasir/index.php'));
        }
    }
}
