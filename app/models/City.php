<?php
declare(strict_types=1);

namespace App\Models;

final class City extends BaseModel
{
    protected string $table = 'cities';
    protected array $fillable = [
        'slug', 'name', 'country_code', 'country_name', 'iana_timezone',
        'latitude', 'longitude', 'population', 'is_featured',
        'business_start', 'business_end',
    ];
}
