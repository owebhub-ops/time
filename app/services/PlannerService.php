<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Meeting-planner algorithm.
 *
 * The grid is anchored on UTC midnights. Every cell is computed from a real
 * PHP DateTimeImmutable instant converted with setTimezone(), so DST rules,
 * half-hour offsets and cross-day dates are correct by construction — there
 * is no offset arithmetic anywhere in this class.
 */
final class PlannerService
{
    public function __construct(private readonly TimezoneService $tz = new TimezoneService())
    {
    }

    /**
     * @param array<int,array{slug:string,name:string,iana_timezone?:string,iana?:string}> $cities
     * @return array{
     *   anchor_date:string, business_start:int, business_end:int,
     *   cities:array<int,array{slug:string,name:string,iana:string}>,
     *   columns:array<int,array>, best_slots:array<int,array>,
     *   overlap_ranges:array<int,array>, closest_window:?array, has_common:bool
     * }
     */
    public function grid(array $cities, int $businessStart = 9, int $businessEnd = 18, ?DateTimeImmutable $ref = null): array
    {
        if ($cities === []) {
            throw new InvalidArgumentException('Planner needs at least one city.');
        }
        if ($businessEnd <= $businessStart) {
            throw new InvalidArgumentException('Business end must be after start.');
        }

        $normalized = [];
        foreach ($cities as $city) {
            $ianaRaw = $city['iana_timezone'] ?? $city['iana'] ?? throw new InvalidArgumentException('City is missing a timezone.');
            $iana = TimezoneService::resolve((string) $ianaRaw)
                ?? throw new InvalidArgumentException("Unknown timezone: {$ianaRaw}");
            $normalized[] = [
                'slug' => (string) ($city['slug'] ?? $iana),
                'name' => (string) ($city['name'] ?? $iana),
                'iana' => $iana,
            ];
        }

        $ref ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $anchor = new DateTimeImmutable($ref->format('Y-m-d') . ' 00:00:00', new DateTimeZone('UTC'));
        $anchorTs = $anchor->getTimestamp();

        $columns = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $instant = new DateTimeImmutable('@' . ($anchorTs + $hour * 3600));
            $perCity = [];
            $businessCount = $borderlineCount = $nightCount = 0;
            foreach ($normalized as $city) {
                $snap = $this->tz->snapshot($instant, $city['iana']);
                $localHour = (float) $snap['local'][11] * 10 + (float) $snap['local'][12]
                    + ((float) $snap['local'][14] * 10 + (float) $snap['local'][15]) / 60;
                $status = TimezoneService::businessStatus($localHour, $businessStart, $businessEnd);
                $businessCount += $status === 'business' ? 1 : 0;
                $borderlineCount += $status === 'borderline' ? 1 : 0;
                $nightCount += $status === 'night' ? 1 : 0;
                $perCity[] = $snap + [
                    'slug'        => $city['slug'],
                    'status'      => $status,
                    'is_business' => $status === 'business',
                    'local_hour'  => $localHour,
                ];
            }
            $columns[] = [
                'utc_hour'         => $hour,
                'utc_label'        => sprintf('%02d:00', $hour),
                'per_city'         => $perCity,
                'business_count'   => $businessCount,
                'borderline_count' => $borderlineCount,
                'night_count'      => $nightCount,
                'outside_count'    => count($normalized) - $businessCount - $borderlineCount - $nightCount,
                'all_business'     => $businessCount === count($normalized),
                'score'            => $businessCount * 10 + $borderlineCount * 3 - $nightCount * 5
                    - (count($normalized) - $businessCount - $borderlineCount - $nightCount),
            ];
        }

        $ranked = $columns;
        usort($ranked, static function (array $a, array $b): int {
            return $b['business_count'] <=> $a['business_count']
                ?: $b['borderline_count'] <=> $a['borderline_count']
                ?: $a['night_count'] <=> $b['night_count']
                ?: $b['score'] <=> $a['score']
                ?: $a['utc_hour'] <=> $b['utc_hour'];
        });
        $bestSlots = array_slice($ranked, 0, 3);

        $ianas = array_column($normalized, 'iana');
        $ranges = $this->tz->businessOverlap($ianas, $businessStart, $businessEnd, $anchor);
        $overlapRanges = [];
        foreach ($ranges as $range) {
            $overlapRanges[] = $range + [
                'label' => $this->describeRange($range['start_ts'], $range['end_ts'], $normalized),
            ];
        }

        return [
            'anchor_date'    => $anchor->format('Y-m-d'),
            'business_start' => $businessStart,
            'business_end'   => $businessEnd,
            'cities'         => $normalized,
            'columns'        => $columns,
            'best_slots'     => $bestSlots,
            'overlap_ranges' => $overlapRanges,
            'closest_window' => $overlapRanges === [] ? $this->closestWindow($normalized, $businessStart, $businessEnd, $anchorTs) : null,
            'has_common'     => $overlapRanges !== [],
        ];
    }

    /** "06:00–07:00 UTC (Tokyo 15:00, London 06:00, New York 01:00)" */
    public function describeRange(int $startTs, int $endTs, array $normalizedCities): string
    {
        $parts = [];
        foreach ($normalizedCities as $city) {
            $snap = $this->tz->snapshot(new DateTimeImmutable('@' . $startTs), $city['iana']);
            $parts[] = $city['name'] . ' ' . $snap['time'];
        }
        return gmdate('H:i', $startTs) . '–' . gmdate('H:i', $endTs) . ' UTC (' . implode(', ', $parts) . ')';
    }

    /**
     * Best 60-minute window (30-minute steps) when no common business slot
     * exists. Maximises business count, then minimises night-time count.
     */
    private function closestWindow(array $normalized, int $businessStart, int $businessEnd, int $anchorTs): ?array
    {
        $best = null;
        for ($step = 0; $step < 48; $step++) {
            $ts = $anchorTs + $step * 1800;
            $instant = new DateTimeImmutable('@' . $ts);
            $business = $borderline = $night = 0;
            $times = [];
            foreach ($normalized as $city) {
                $snap = $this->tz->snapshot($instant, $city['iana']);
                $localHour = (float) $snap['local'][11] * 10 + (float) $snap['local'][12]
                    + ((float) $snap['local'][14] * 10 + (float) $snap['local'][15]) / 60;
                $status = TimezoneService::businessStatus($localHour, $businessStart, $businessEnd);
                $business += $status === 'business' ? 1 : 0;
                $borderline += $status === 'borderline' ? 1 : 0;
                $night += $status === 'night' ? 1 : 0;
                $times[] = ['slug' => $city['slug'], 'name' => $city['name'], 'iana' => $city['iana'],
                    'time' => $snap['time'], 'status' => $status, 'date' => $snap['date']];
            }
            $score = $business * 100 + $borderline * 10 - $night * 25;
            if ($best === null || $score > $best['score']) {
                $best = [
                    'start_ts'     => $ts,
                    'end_ts'       => $ts + 3600,
                    'start_utc'    => gmdate('H:i', $ts),
                    'end_utc'      => gmdate('H:i', $ts + 3600),
                    'business_count' => $business,
                    'night_count'  => $night,
                    'score'        => $score,
                    'per_city'     => $times,
                    'label'        => $this->describeRange($ts, $ts + 3600, $normalized),
                ];
            }
        }
        return $best;
    }
}
