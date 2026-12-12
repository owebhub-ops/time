<?php
declare(strict_types=1);

namespace App\Models;

final class SavedClock extends BaseModel
{
    protected string $table = 'saved_clocks';
    protected array $fillable = ['user_id', 'label', 'cities_json', 'display_format_12h'];

    /** @return array<int,array<string,mixed>> */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM saved_clocks WHERE user_id = ? ORDER BY updated_at DESC LIMIT 50',
            [$userId]
        );
    }

    /** Upsert the user's default clock list. */
    public function saveForUser(int $userId, string $label, array $citySlugs, bool $format12h): int
    {
        $existing = $this->db->fetch(
            'SELECT id FROM saved_clocks WHERE user_id = ? AND label = ? LIMIT 1',
            [$userId, $label]
        );
        $data = [
            'cities_json'       => json_encode(array_values($citySlugs)),
            'display_format_12h' => $format12h ? 1 : 0,
        ];
        if ($existing !== null) {
            $this->update((int) $existing['id'], $data);
            return (int) $existing['id'];
        }
        return $this->create(['user_id' => $userId, 'label' => $label] + $data);
    }
}
