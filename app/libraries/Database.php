<?php
declare(strict_types=1);
namespace App\Libraries;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $cfg = config('database');
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['driver'],
            $cfg['host'],
            $cfg['port'],
            $cfg['database'],
            $cfg['charset']
        );

        try {
            $this->pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $cfg['options']);
        } catch (PDOException $e) {
            $this->log($e);
            throw new RuntimeException('Database connection failed', 0, $e);
        }
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** Execute prepared query; return PDOStatement */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->log($e, $sql, $params);
            throw $e;
        }
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function insert(string $table, array $data): int
    {
        $cols = implode(',', array_keys($data));
        $ph = implode(',', array_fill(0, count($data), '?'));
        $this->query("INSERT INTO {$table} ({$cols}) VALUES ({$ph})", array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = implode(',', array_map(fn($k) => "{$k}=?", array_keys($data)));
        return $this->execute(
            "UPDATE {$table} SET {$set} WHERE {$where}",
            [...array_values($data), ...$whereParams]
        );
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->execute("DELETE FROM {$table} WHERE {$where}", $params);
    }

    /** Run closure in transaction; rollback on exception */
    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction())
                $this->pdo->rollBack();
            throw $e;
        }
    }

    private function log(\Throwable $e, string $sql = '', array $params = []): void
    {
        $line = sprintf(
            "[%s] DB ERROR: %s | SQL: %s | Params: %s\n",
            date('Y-m-d H:i:s'),
            $e->getMessage(),
            $sql,
            json_encode($params)
        );
        @file_put_contents(dirname(__DIR__, 2) . '/storage/logs/db.log', $line, FILE_APPEND);
    }

    private function __clone()
    {
    }
    public function __wakeup()
    {
        throw new RuntimeException('Cannot unserialize singleton');
    }
}