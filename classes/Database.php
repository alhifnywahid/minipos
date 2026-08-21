<?php
declare(strict_types=1);

/**
 * Pembungkus PDO agar query rutin jadi satu baris.
 *
 * Memakai pola Singleton: satu koneksi dipakai bersama seluruh aplikasi,
 * sehingga transaction yang dibuka di satu class terlihat oleh class lain.
 */
final class Database
{
    private static ?self $instance = null;

    private function __construct(private PDO $pdo)
    {
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            $pdo = require __DIR__ . '/../config/koneksi.php';
            self::$instance = new self($pdo);
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Jalankan query dengan prepared statement.
     *
     * @param array<string|int, mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Ambil satu baris, atau null bila tidak ada. */
    public function satu(string $sql, array $params = []): ?array
    {
        $baris = $this->query($sql, $params)->fetch();
        return $baris === false ? null : $baris;
    }

    /** Ambil semua baris. */
    public function semua(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** Ambil satu nilai dari kolom pertama. */
    public function nilai(string $sql, array $params = []): mixed
    {
        $hasil = $this->query($sql, $params)->fetchColumn();
        return $hasil === false ? null : $hasil;
    }

    /** Jalankan INSERT/UPDATE/DELETE, kembalikan jumlah baris terpengaruh. */
    public function eksekusi(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function idTerakhir(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    public function mulaiTransaksi(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /** Versi server database - dipakai halaman uji koneksi. */
    public function versiServer(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    }

    public function namaDriver(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
