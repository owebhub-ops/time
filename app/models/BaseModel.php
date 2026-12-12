<?php
declare(strict_types=1);
namespace App\Models;

use App\Libraries\Database;

abstract class BaseModel
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected bool $timestamps = true;

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int|string $id): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ? LIMIT 1", [$id]);
    }

    public function all(string $orderBy = null, string $dir = 'ASC'): array
    {
        $orderBy = $orderBy ?? $this->primaryKey;
        return $this->db->fetchAll("SELECT * FROM {$this->table} ORDER BY {$orderBy} {$dir}");
    }

    public function create(array $data): int
    {
        $data = $this->filter($data);
        if ($this->timestamps) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = $data['created_at'];
        }
        return $this->db->insert($this->table, $data);
    }

    public function update(int|string $id, array $data): int
    {
        $data = $this->filter($data);
        if ($this->timestamps) $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->update($this->table, $data, "{$this->primaryKey} = ?", [$id]);
    }

    public function delete(int|string $id): int
    {
        return $this->db->delete($this->table, "{$this->primaryKey} = ?", [$id]);
    }

    public function paginate(int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $total = (int) ($this->db->fetch("SELECT COUNT(*) AS c FROM {$this->table}")['c'] ?? 0);
        $rows = $this->db->fetchAll(
            "SELECT * FROM {$this->table} LIMIT {$perPage} OFFSET {$offset}");
        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    protected function filter(array $data): array
    {
        if (!$this->fillable) return $data;
        return array_intersect_key($data, array_flip($this->fillable));
    }
}