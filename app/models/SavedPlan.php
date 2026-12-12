<?php
declare(strict_types=1);

namespace App\Models;

final class SavedPlan extends BaseModel
{
    protected string $table = 'saved_plans';
    protected bool $timestamps = false; // created_at only (+ expires_at)
    protected array $fillable = ['user_id', 'slug', 'cities_json', 'hours_start', 'hours_end', 'notes', 'expires_at'];

    public function findBySlug(string $slug): ?array
    {
        $row = $this->db->fetch('SELECT * FROM saved_plans WHERE slug = ? LIMIT 1', [$slug]);
        if ($row !== null && !empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            return null;
        }
        return $row;
    }

    /** @return array<int,array<string,mixed>> */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM saved_plans WHERE user_id = ? ORDER BY created_at DESC LIMIT 100',
            [$userId]
        );
    }

    /** Random short shareable slug, checked against the table. */
    public function generateUniqueSlug(int $length = 8): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $slug = '';
            $bytes = random_bytes($length);
            for ($i = 0; $i < $length; $i++) {
                $slug .= $alphabet[ord($bytes[$i]) % strlen($alphabet)];
            }
            if ($this->db->fetch('SELECT id FROM saved_plans WHERE slug = ? LIMIT 1', [$slug]) === null) {
                return $slug;
            }
        }
        return bin2hex(random_bytes(6));
    }
}
