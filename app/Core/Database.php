<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        $driver = $config['driver'] ?? 'mysql';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'sqlite') {
            $database = $config['database'] ?? ':memory:';
            if ($database !== ':memory:' && !is_dir(dirname($database))) {
                @mkdir(dirname($database), 0775, true);
            }
            $dsn = 'sqlite:' . $database;
            self::$pdo = new PDO($dsn, null, null, $options + [PDO::ATTR_TIMEOUT => 5]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA journal_mode = WAL');
        } else {
            $host = $config['host'] ?? '127.0.0.1';
            $port = (int) ($config['port'] ?? 3306);
            $database = $config['database'] ?? '';
            $username = $config['username'] ?? '';
            $password = $config['password'] ?? '';
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $username, $password, $options + [PDO::ATTR_TIMEOUT => 5]);
            self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        if (self::driver() === 'mysql') {
            self::$pdo->exec("SET time_zone = '+08:00'");
        } else {
            self::$pdo->exec("PRAGMA busy_timeout = 5000");
        }
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new RuntimeException('Database is not connected.');
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::$pdo?->getAttribute(PDO::ATTR_DRIVER_NAME) ?? 'mysql';
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function first(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = [], mixed $default = null): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? $default : $value;
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        self::assertIdentifier($table);
        foreach ($columns as $column) {
            self::assertIdentifier($column);
        }
        if ($columns === []) {
            throw new RuntimeException('Insert data cannot be empty.');
        }
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $quoted = implode(', ', array_map(static fn (string $column): string => "`{$column}`", $columns));
        $sql = "INSERT INTO `{$table}` ({$quoted}) VALUES ({$placeholders})";
        self::run($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        self::assertIdentifier($table);
        if ($data === []) {
            return 0;
        }
        foreach (array_keys($data) as $column) {
            self::assertIdentifier($column);
        }
        $sets = implode(', ', array_map(static fn (string $column): string => "`{$column}` = ?", array_keys($data)));
        $sql = "UPDATE `{$table}` SET {$sets} WHERE {$where}";
        return self::execute($sql, array_merge(array_values($data), $whereParams));
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        self::assertIdentifier($table);
        return self::execute("DELETE FROM `{$table}` WHERE {$where}", $params);
    }

    private static function assertIdentifier(string $name): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new RuntimeException('Invalid database identifier: ' . $name);
        }
    }

    public static function transaction(callable $callback): mixed
    {
        self::pdo()->beginTransaction();
        try {
            $result = $callback();
            self::pdo()->commit();
            return $result;
        } catch (Throwable $e) {
            if (self::pdo()->inTransaction()) {
                self::pdo()->rollBack();
            }
            throw $e;
        }
    }

    public static function tableExists(string $table): bool
    {
        try {
            if (self::driver() === 'sqlite') {
                return (bool) self::value(
                    "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?",
                    [$table]
                );
            }
            return (bool) self::value(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                [$table]
            );
        } catch (PDOException) {
            return false;
        }
    }
}
