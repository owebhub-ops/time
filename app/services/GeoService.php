<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Presentation/geography helpers: flag emoji and approximate sun times.
 * Sunrise/sunset uses the standard Almanac-for-Computers algorithm and is
 * accurate to a few minutes — always labelled "approx." in the UI.
 */
final class GeoService
{
    /** ISO country code -> flag emoji (regional indicator symbols). */
    public static function flagEmoji(?string $countryCode): string
    {
        $code = strtoupper(trim((string) $countryCode));
        if (strlen($code) !== 2 || !ctype_alpha($code)) {
            return '';
        }
        $points = [];
        foreach (str_split($code) as $letter) {
            $points[] = 127397 + ord($letter); // regional indicator block offset
        }
        return implode('', array_map(static fn (int $cp): string => mb_chr($cp, 'UTF-8'), $points));
    }

    /**
     * @return array{sunrise:?string,sunset:?string,approx:bool,note:string}
     */
    public static function sunTimes(float $lat, float $lng, string $iana, ?DateTimeImmutable $date = null): array
    {
        $date ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $tz = TimezoneService::zone($iana);
        $localDate = $date->setTimezone($tz);
        $dayOfYear = (int) $localDate->format('z') + 1;
        // Offset (hours) at local noon that day — a real tzdb lookup, no math on offsets.
        $noonTs = (new DateTimeImmutable($localDate->format('Y-m-d') . ' 12:00:00', $tz))->getTimestamp();
        $offsetHours = ((new DateTimeImmutable('@' . $noonTs))->setTimezone($tz)->getOffset()) / 3600;

        $sunrise = self::solarEvent($lat, $lng, $dayOfYear, true, $offsetHours);
        $sunset = self::solarEvent($lat, $lng, $dayOfYear, false, $offsetHours);

        return [
            'sunrise' => $sunrise,
            'sunset'  => $sunset,
            'approx'  => true,
            'note'    => 'Approximate',
        ];
    }

    private static function solarEvent(float $lat, float $lng, int $dayOfYear, bool $sunrise, float $offsetHours): ?string
    {
        $lngHour = $lng / 15;
        $t = $dayOfYear + (($sunrise ? 6 : 18) - $lngHour) / 24;

        $meanAnomaly = 0.9856 * $t - 3.289;
        $trueLongitude = $meanAnomaly
            + 1.916 * sin(deg2rad($meanAnomaly))
            + 0.020 * sin(deg2rad(2 * $meanAnomaly))
            + 282.634;
        $trueLongitude = self::normalize360($trueLongitude);

        $rightAscension = rad2deg(atan(0.91764 * tan(deg2rad($trueLongitude))));
        $rightAscension = self::normalize360($rightAscension);
        // Quadrant correction
        $rightAscension += 90 * floor($trueLongitude / 90) - 90 * floor($rightAscension / 90);
        $rightAscension /= 15;

        $sinDec = 0.39782 * sin(deg2rad($trueLongitude));
        $cosDec = cos(asin($sinDec));
        // Zenith angle at sunrise/sunset is 90.833° (refraction + solar disc).
        $cosH = (cos(deg2rad(90.833)) - ($sinDec * sin(deg2rad($lat)))) / ($cosDec * cos(deg2rad($lat)));
        if ($cosH > 1 || $cosH < -1) {
            return null; // polar day / polar night
        }
        $hourAngle = $sunrise
            ? 360 - rad2deg(acos($cosH))
            : rad2deg(acos($cosH));
        $hourAngle /= 15;

        $localMeanTime = $hourAngle + $rightAscension - 0.06571 * $t - 6.622;
        $ut = $localMeanTime - $lngHour;
        $local = $ut + $offsetHours;
        $local = fmod(fmod($local, 24) + 24, 24);

        $h = (int) floor($local);
        $m = (int) round(($local - $h) * 60);
        if ($m === 60) {
            $h = ($h + 1) % 24;
            $m = 0;
        }
        return sprintf('%02d:%02d', $h, $m);
    }

    private static function normalize360(float $deg): float
    {
        $deg = fmod($deg, 360);
        return $deg < 0 ? $deg + 360 : $deg;
    }
}
