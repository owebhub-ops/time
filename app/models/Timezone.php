<?php
declare(strict_types=1);

namespace App\Models;

final class Timezone extends BaseModel
{
    protected string $table = 'timezones';
    protected bool $timestamps = false; // table has updated_at only (DB-managed)
    protected array $fillable = [
        'iana_name', 'abbreviation', 'current_utc_offset_minutes', 'observes_dst', 'region',
    ];

    public function findByIana(string $iana): ?array
    {
        return $this->db->fetch('SELECT * FROM timezones WHERE iana_name = ? LIMIT 1', [$iana]);
    }
}
