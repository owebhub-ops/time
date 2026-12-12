<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Services\GeoService;
use App\Services\TimezoneService;

/** Small view-facing helpers for time display. Logic lives in the services. */
final class TimeHelper
{
    public static function flag(string $countryCode): string
    {
        return GeoService::flagEmoji($countryCode);
    }

    public static function offsetLabel(int $minutes): string
    {
        if ($minutes === 0) {
            return 'UTC';
        }
        return 'UTC' . TimezoneService::formatOffset($minutes);
    }

    /** Human label + icon class per business-hours status (color is never the only signal). */
    public static function statusMeta(string $status): array
    {
        return match ($status) {
            'business'   => ['label' => 'Business hours', 'icon' => '●', 'class' => 'business'],
            'borderline' => ['label' => 'Edge of business hours', 'icon' => '◐', 'class' => 'borderline'],
            'night'      => ['label' => 'Nighttime', 'icon' => '🌙', 'class' => 'night'],
            default      => ['label' => 'Outside business hours', 'icon' => '○', 'class' => 'outside'],
        };
    }

    /** "UTC+05:30" / "UTC−08:00" from a snapshot array. */
    public static function offsetFromSnapshot(array $snap): string
    {
        return self::offsetLabel((int) ($snap['offset_minutes'] ?? 0));
    }

    /** Slugify a city name the way seed data does. */
    public static function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = str_replace(["'", '’'], '', $value);
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($transliterated) && $transliterated !== '') {
            $value = $transliterated;
        }
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
        return trim($value, '-');
    }
}
