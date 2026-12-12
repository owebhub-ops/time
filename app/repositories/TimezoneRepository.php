<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Timezone directory data. Live values (abbreviation/offset/DST) are always
 * computed from PHP's IANA database at request time — the `timezones` table
 * is a seeded snapshot used for admin display only, never for live math.
 */
final class TimezoneRepository
{
    private readonly TimezoneService $tz;

    public function __construct(?TimezoneService $tz = null)
    {
        $this->tz = $tz ?? new TimezoneService();
    }

    /** @return array<int,array<string,mixed>> */
    public function all(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $out = [];
        foreach (TimezoneService::identifiers() as $iana) {
            $snap = $this->tz->snapshot($now, $iana);
            $out[] = [
                'iana_name'                 => $iana,
                'abbreviation'              => $snap['abbreviation'],
                'current_utc_offset_minutes' => $snap['offset_minutes'],
                'offset'                    => $snap['offset'],
                'observes_dst'              => $this->tz->observesDst($iana, $now),
                'region'                    => str_contains($iana, '/') ? explode('/', $iana)[0] : $iana,
            ];
        }
        return $out;
    }

    public function info(string $iana): ?array
    {
        $canonical = TimezoneService::resolve($iana);
        if ($canonical === null) {
            return null;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $snap = $this->tz->snapshot($now, $canonical);
        return [
            'iana_name'                 => $canonical,
            'abbreviation'              => $snap['abbreviation'],
            'current_utc_offset_minutes' => $snap['offset_minutes'],
            'offset'                    => $snap['offset'],
            'is_dst'                    => $snap['is_dst'],
            'observes_dst'              => $this->tz->observesDst($canonical, $now),
            'region'                    => str_contains($canonical, '/') ? explode('/', $canonical)[0] : $canonical,
            'next_dst_change'           => $this->tz->nextDstChange($canonical, $now),
            'dst_schedule'              => $this->tz->dstSchedule($canonical, $now, 3),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function search(string $q, int $limit = 20): array
    {
        $q = strtolower(trim($q));
        $all = $this->all();
        if ($q === '') {
            return array_slice($all, 0, $limit);
        }
        $hits = array_values(array_filter($all, static function (array $t) use ($q): bool {
            return str_contains(strtolower($t['iana_name']), $q)
                || str_contains(strtolower((string) $t['abbreviation']), $q)
                || str_contains(strtolower((string) $t['region']), $q);
        }));
        usort($hits, static fn (array $a, array $b): int => strcmp($a['iana_name'], $b['iana_name']));
        return array_slice($hits, 0, max(1, $limit));
    }

    /** @return string[] Distinct regions (Africa, America, Asia, …). */
    public function regions(): array
    {
        $regions = [];
        foreach (TimezoneService::identifiers() as $iana) {
            $regions[str_contains($iana, '/') ? explode('/', $iana)[0] : $iana] = true;
        }
        $list = array_keys($regions);
        sort($list);
        return $list;
    }
}
