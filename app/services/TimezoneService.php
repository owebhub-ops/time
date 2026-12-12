<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

/**
 * Authoritative timezone logic for OWH Time.
 *
 * Rules (non-negotiable):
 *  - NEVER hand-compute offsets. Everything goes through PHP's IANA tz
 *    database (DateTimeZone / DateTimeImmutable::setTimezone()).
 *  - IANA names are validated against DateTimeZone::listIdentifiers()
 *    before they ever reach a DateTimeZone constructor.
 *  - DST gaps (spring-forward) and folds (fall-back) are detected by
 *    round-tripping candidate instants, never by guessing.
 */
final class TimezoneService
{
    /** @var string[]|null */
    private static ?array $identifiers = null;
    /** @var array<string,string>|null lowercase name => canonical name */
    private static ?array $canonicalMap = null;

    /** @return string[] Every IANA identifier PHP knows about. */
    public static function identifiers(): array
    {
        if (self::$identifiers === null) {
            self::$identifiers = DateTimeZone::listIdentifiers();
            self::$canonicalMap = [];
            foreach (self::$identifiers as $name) {
                self::$canonicalMap[strtolower($name)] = $name;
            }
        }
        return self::$identifiers;
    }

    /**
     * Resolve a user-supplied timezone name to its canonical IANA form.
     * Accepts any case ("asia/tokyo", "ASIA/TOKYO") and spaces for underscores.
     */
    public static function resolve(?string $iana): ?string
    {
        if ($iana === null) {
            return null;
        }
        $candidate = trim(str_replace(' ', '_', trim($iana)));
        if ($candidate === '') {
            return null;
        }
        self::identifiers(); // populate maps
        if (in_array($candidate, self::$identifiers, true)) {
            return $candidate;
        }
        return self::$canonicalMap[strtolower($candidate)] ?? null;
    }

    public static function isValid(?string $iana): bool
    {
        return self::resolve($iana) !== null;
    }

    public static function zone(string $iana): DateTimeZone
    {
        $canonical = self::resolve($iana);
        if ($canonical === null) {
            throw new InvalidArgumentException("Unknown timezone: {$iana}");
        }
        return new DateTimeZone($canonical);
    }

    private static function local(DateTimeImmutable $instant, string $iana): DateTimeImmutable
    {
        return $instant->setTimezone(self::zone($iana));
    }

    /** Full snapshot of an instant in a timezone. Never does offset math by hand. */
    public function snapshot(DateTimeImmutable $instant, string $iana): array
    {
        $canonical = self::resolve($iana) ?? throw new InvalidArgumentException("Unknown timezone: {$iana}");
        $local = self::local($instant, $canonical);

        return [
            'iana'         => $canonical,
            'abbreviation' => $local->format('T'),
            'offset_minutes' => intdiv($local->getOffset(), 60),
            'offset'       => self::formatOffset(intdiv($local->getOffset(), 60)),
            'is_dst'       => $local->format('I') === '1',
            'local'        => $local->format('Y-m-d H:i:s'),
            'date'         => $local->format('Y-m-d'),
            'time'         => $local->format('H:i'),
            'time_12h'     => $local->format('g:i A'),
            'weekday'      => $local->format('l'),
            'timestamp'    => $instant->getTimestamp(),
        ];
    }

    /** "Now" in a timezone (optionally at a given instant, for tests). */
    public function nowIn(string $iana, ?DateTimeImmutable $at = null): array
    {
        return $this->snapshot($at ?? new DateTimeImmutable('now', new DateTimeZone('UTC')), $iana);
    }

    public static function formatOffset(int $minutes): string
    {
        $sign = $minutes < 0 ? '-' : '+';
        $abs = abs($minutes);
        return sprintf('%s%02d:%02d', $sign, intdiv($abs, 60), $abs % 60);
    }

    /** Validate + normalize a wall-clock string: "2026-06-15T15:00[:SS]" or with a space. */
    public static function normalizeWallTime(string $local): string
    {
        $local = trim($local);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/', $local, $m)) {
            throw new InvalidArgumentException("Invalid datetime (expected YYYY-MM-DDTHH:MM): {$local}");
        }
        [, $y, $mo, $d, $h, $mi] = $m;
        $s = $m[6] ?? '00';
        if (!checkdate((int) $mo, (int) $d, (int) $y) || (int) $h > 23 || (int) $mi > 59 || (int) $s > 59) {
            throw new InvalidArgumentException("Invalid calendar datetime: {$local}");
        }
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $y, $mo, $d, $h, $mi, $s);
    }

    /**
     * Parse a local wall time in a timezone, detecting DST edge cases.
     *
     * Detection: a wall time is real iff some UTC-offset that the zone uses
     * within ±1 day of it maps the wall time back onto itself.
     *  - 0 candidates  => the time falls in the spring-forward gap (nonexistent).
     *  - 2 candidates  => fall-back fold (ambiguous); we use the FIRST
     *                     occurrence (the DST one, earlier timestamp).
     *
     * @return array{datetime:DateTimeImmutable, requested:string, ambiguous:bool, nonexistent:bool, warnings:string[]}
     */
    public function parseLocal(string $local, string $iana): array
    {
        $canonical = self::resolve($iana) ?? throw new InvalidArgumentException("Unknown timezone: {$iana}");
        $tz = new DateTimeZone($canonical);
        $wall = self::normalizeWallTime($local);
        $wallUtcTs = (new DateTimeImmutable($wall, new DateTimeZone('UTC')))->getTimestamp();

        $offsets = [];
        foreach ([$wallUtcTs - 86400, $wallUtcTs, $wallUtcTs + 86400] as $probeTs) {
            $probe = (new DateTimeImmutable('@' . $probeTs))->setTimezone($tz);
            $offsets[$probe->getOffset()] = true;
        }

        $candidates = [];
        foreach (array_keys($offsets) as $offset) {
            $ts = $wallUtcTs - $offset;
            $dt = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
            if ($dt->format('Y-m-d H:i:s') === $wall) {
                $candidates[] = $dt;
            }
        }
        usort($candidates, static fn (DateTimeImmutable $a, DateTimeImmutable $b): int => $a->getTimestamp() <=> $b->getTimestamp());

        if ($candidates !== []) {
            $ambiguous = count($candidates) > 1;
            $warnings = [];
            if ($ambiguous) {
                $first = $candidates[0];
                $warnings[] = sprintf(
                    'Ambiguous time: %s occurs twice in %s (clocks fall back). Using the first occurrence (%s, UTC%s).',
                    $wall, $canonical, $first->format('T'), self::formatOffset(intdiv($first->getOffset(), 60))
                );
            }
            return [
                'datetime'    => $candidates[0],
                'requested'   => $wall,
                'ambiguous'   => $ambiguous,
                'nonexistent' => false,
                'warnings'    => $warnings,
            ];
        }

        // Nonexistent (gap): PHP's native construction rolls forward past the gap.
        $resolved = new DateTimeImmutable($wall, $tz);
        return [
            'datetime'    => $resolved,
            'requested'   => $wall,
            'ambiguous'   => false,
            'nonexistent' => true,
            'warnings'    => [sprintf(
                'Nonexistent time: %s does not occur in %s (clocks spring forward over it). Resolved to %s (%s, UTC%s).',
                $wall, $canonical, $resolved->format('Y-m-d H:i:s'), $resolved->format('T'),
                self::formatOffset(intdiv($resolved->getOffset(), 60))
            )],
        ];
    }

    /**
     * Convert a wall time from one timezone to many.
     *
     * @param string[] $toIanas
     * @return array{source:array, results:array<int,array>, warnings:string[], ambiguous:bool, nonexistent:bool}
     */
    public function convertLocal(string $local, string $fromIana, array $toIanas): array
    {
        $parsed = $this->parseLocal($local, $fromIana);
        $source = $this->snapshot($parsed['datetime'], $fromIana);

        $results = [];
        foreach ($toIanas as $to) {
            $canonical = self::resolve((string) $to);
            if ($canonical === null) {
                continue;
            }
            $row = $this->snapshot($parsed['datetime'], $canonical);
            $row['day_diff'] = self::dayDiff($source['date'], $row['date']);
            $row['day_label'] = self::dayLabel($row['day_diff']);
            $row['offset_diff_minutes'] = $row['offset_minutes'] - $source['offset_minutes'];
            $row['display'] = $row['time_12h'] . ' ' . $row['abbreviation'];
            $results[] = $row;
        }

        return [
            'source'      => $source,
            'results'     => $results,
            'warnings'    => $parsed['warnings'],
            'ambiguous'   => $parsed['ambiguous'],
            'nonexistent' => $parsed['nonexistent'],
        ];
    }

    /** Convert an instant (e.g. "now") to many timezones. */
    public function convertInstant(DateTimeImmutable $instant, array $toIanas, ?string $sourceDate = null): array
    {
        $results = [];
        foreach ($toIanas as $to) {
            $row = $this->snapshot($instant, (string) $to);
            if ($sourceDate !== null) {
                $row['day_diff'] = self::dayDiff($sourceDate, $row['date']);
                $row['day_label'] = self::dayLabel($row['day_diff']);
            }
            $results[] = $row;
        }
        return $results;
    }

    public static function dayDiff(string $fromDate, string $toDate): int
    {
        $a = new DateTimeImmutable($fromDate, new DateTimeZone('UTC'));
        $b = new DateTimeImmutable($toDate, new DateTimeZone('UTC'));
        return intdiv($b->getTimestamp() - $a->getTimestamp(), 86400);
    }

    public static function dayLabel(int $diff): string
    {
        return match (true) {
            $diff === 0 => '',
            $diff === -1 => '(prev day)',
            $diff === 1 => '(next day)',
            $diff < -1 => '(' . $diff . ' days)',
            default => '(+' . $diff . ' days)',
        };
    }

    /** Wall-time string suitable for permalinks / round-trips: 2026-06-15T15:00 */
    public static function formatWall(DateTimeImmutable $dt): string
    {
        return $dt->format('Y-m-d\TH:i') . ($dt->format('s') !== '00' ? $dt->format(':s') : '');
    }

    /**
     * Next UTC-offset change (DST transition) at or after $from.
     *
     * @return array{at:string,timestamp:int,offset_before:int,offset_after:int,type:string,label:string}|null
     */
    public function nextDstChange(string $iana, ?DateTimeImmutable $from = null): ?array
    {
        $changes = $this->dstSchedule($iana, $from, 1);
        return $changes[0] ?? null;
    }

    /** @return array<int,array{at:string,timestamp:int,offset_before:int,offset_after:int,type:string,label:string}> */
    public function dstSchedule(string $iana, ?DateTimeImmutable $from = null, int $limit = 3): array
    {
        $canonical = self::resolve($iana) ?? throw new InvalidArgumentException("Unknown timezone: {$iana}");
        $tz = new DateTimeZone($canonical);
        $from ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $start = $from->getTimestamp();
        $out = [];

        try {
            $transitions = $tz->getTransitions($start, $start + 800 * 86400);
        } catch (Throwable) {
            return [];
        }
        if ($transitions === false || $transitions === []) {
            return [];
        }
        // Element 0 = state at $start; elements 1..n = transitions.
        for ($i = 1, $n = count($transitions); $i < $n && count($out) < $limit; $i++) {
            $before = (int) $transitions[$i - 1]['offset'];
            $after = (int) $transitions[$i]['offset'];
            if ($after === $before) {
                continue;
            }
            $forward = $after > $before;
            $out[] = [
                'at'             => gmdate('Y-m-d H:i', (int) $transitions[$i]['ts']) . ' UTC',
                'timestamp'      => (int) $transitions[$i]['ts'],
                'offset_before'  => intdiv($before, 60),
                'offset_after'   => intdiv($after, 60),
                'type'           => $forward ? 'spring-forward' : 'fall-back',
                'label'          => $forward ? 'Clocks go forward' : 'Clocks go back',
            ];
        }
        return $out;
    }

    public function observesDst(string $iana, ?DateTimeImmutable $ref = null): bool
    {
        $canonical = self::resolve($iana);
        if ($canonical === null) {
            return false;
        }
        $ref ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $this->dstSchedule($canonical, new DateTimeImmutable($ref->format('Y') . '-01-01 00:00:00', new DateTimeZone('UTC')), 1) !== [];
    }

    /**
     * Classify a local hour of day against business hours.
     * business: [start, end) · borderline: [start-2, start) or [end, end+2) ·
     * night: [22, 24) or [0, 7) · otherwise outside.
     */
    public static function businessStatus(float $localHour, int $start = 9, int $end = 18): string
    {
        if ($localHour >= $start && $localHour < $end) {
            return 'business';
        }
        if (($localHour >= $start - 2 && $localHour < $start) || ($localHour >= $end && $localHour < $end + 2)) {
            return 'borderline';
        }
        if ($localHour >= 22 || $localHour < 7) {
            return 'night';
        }
        return 'outside';
    }

    /**
     * UTC ranges (absolute timestamps) in which ALL given zones are inside
     * their local business hours, searched around $ref (default: now).
     * Handles half/quarter-hour offsets (+05:30, +05:45, +08:45…) because it
     * works on instants, not on hour arithmetic.
     *
     * @param string[] $ianas
     * @return array<int,array{start_ts:int,end_ts:int,start_utc:string,end_utc:string}>
     */
    public function businessOverlap(array $ianas, int $start = 9, int $end = 18, ?DateTimeImmutable $ref = null): array
    {
        $zones = [];
        foreach (array_unique($ianas) as $iana) {
            $canonical = self::resolve((string) $iana)
                ?? throw new InvalidArgumentException("Unknown timezone: {$iana}");
            $zones[] = $canonical;
        }
        if ($zones === []) {
            return [];
        }
        if ($end <= $start) {
            throw new InvalidArgumentException('Business end must be after start.');
        }

        $ref ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $anchor = new DateTimeImmutable($ref->format('Y-m-d') . ' 00:00:00', new DateTimeZone('UTC'));

        $intersection = null;
        foreach ($zones as $iana) {
            $intervals = $this->businessIntervals($iana, $start, $end, $anchor);
            $intersection = $intersection === null ? $intervals : self::intersectIntervals($intersection, $intervals);
            if ($intersection === []) {
                break;
            }
        }

        $ranges = [];
        foreach ($intersection ?? [] as [$s, $e]) {
            if ($e <= $anchor->getTimestamp() || $s >= $anchor->getTimestamp() + 86400) {
                continue; // keep only ranges overlapping the anchor UTC day
            }
            $ranges[] = [
                'start_ts'  => $s,
                'end_ts'    => $e,
                'start_utc' => gmdate('H:i', $s),
                'end_utc'   => gmdate('H:i', $e),
            ];
        }
        return $ranges;
    }

    /** @return array<int,array{0:int,1:int}> [start_ts,end_ts) business intervals around $anchor */
    private function businessIntervals(string $iana, int $start, int $end, DateTimeImmutable $anchor): array
    {
        $tz = new DateTimeZone($iana);
        $firstLocalDate = $anchor->setTimezone($tz)->modify('-2 days')->format('Y-m-d');
        $day = new DateTimeImmutable($firstLocalDate . ' 00:00:00', new DateTimeZone('UTC'));
        $out = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $day->modify("+{$i} days")->format('Y-m-d');
            $s = $this->parseLocal($date . ' ' . sprintf('%02d:00:00', $start), $iana)['datetime']->getTimestamp();
            $eDate = $end >= 24 ? $day->modify('+' . ($i + 1) . ' days')->format('Y-m-d') : $date;
            $eHour = $end >= 24 ? 0 : $end;
            $e = $this->parseLocal($eDate . ' ' . sprintf('%02d:00:00', $eHour), $iana)['datetime']->getTimestamp();
            if ($e > $s) {
                $out[] = [$s, $e];
            }
        }
        // Fold back over any DST weirdness at boundaries is unnecessary: intervals
        // are derived from real instants, so they are correct by construction.
        return $out;
    }

    /**
     * @param array<int,array{0:int,1:int}> $a
     * @param array<int,array{0:int,1:int}> $b
     * @return array<int,array{0:int,1:int}>
     */
    private static function intersectIntervals(array $a, array $b): array
    {
        $out = [];
        $i = $j = 0;
        $na = count($a);
        $nb = count($b);
        while ($i < $na && $j < $nb) {
            $s = max($a[$i][0], $b[$j][0]);
            $e = min($a[$i][1], $b[$j][1]);
            if ($e > $s) {
                $out[] = [$s, $e];
            }
            if ($a[$i][1] < $b[$j][1]) {
                $i++;
            } else {
                $j++;
            }
        }
        return $out;
    }

    // ── Permalinks ────────────────────────────────────────────────

    /** /convert/2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London */
    public static function buildPermalink(string $localWall, string $fromIana, array $toIanas): string
    {
        $canonicalFrom = self::resolve($fromIana) ?? throw new InvalidArgumentException("Unknown timezone: {$fromIana}");
        $tos = [];
        foreach ($toIanas as $to) {
            $c = self::resolve((string) $to);
            if ($c !== null) {
                $tos[] = $c;
            }
        }
        $wall = self::formatWall(new DateTimeImmutable(self::normalizeWallTime($localWall)));
        return '/convert/' . $wall . '@' . $canonicalFrom . '/to/' . implode(',', $tos);
    }

    /**
     * Parse the part after /convert/ — handles both plain slashes and
     * URL-encoded (%2F, %40, %2C) forms, plus a legacy "local@section" split.
     *
     * @return array{local:string,from_iana:?string,to_ianas:string[],invalid:string[]}
     */
    public static function parsePermalink(string $rest): array
    {
        $rest = rawurldecode(trim($rest, '/'));
        $invalid = [];

        $toPos = strrpos($rest, '/to/');
        if ($toPos === false) {
            throw new InvalidArgumentException('Permalink must contain /to/ : ' . $rest);
        }
        $left = substr($rest, 0, $toPos);
        $right = substr($rest, $toPos + 4);

        $atPos = strrpos($left, '@');
        if ($atPos === false) {
            throw new InvalidArgumentException('Permalink must contain @timezone : ' . $rest);
        }
        $localRaw = substr($left, 0, $atPos);
        $fromRaw = substr($left, $atPos + 1);

        $local = self::normalizeWallTime($localRaw); // throws on garbage
        $from = self::resolve($fromRaw);
        if ($from === null) {
            $invalid[] = $fromRaw;
        }

        $tos = [];
        foreach (explode(',', $right) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            $c = self::resolve($token);
            if ($c === null) {
                $invalid[] = $token;
            } else {
                $tos[] = $c;
            }
        }

        return [
            'local'     => substr($local, 0, 19),
            'from_iana' => $from,
            'to_ianas'  => array_values(array_unique($tos)),
            'invalid'   => $invalid,
        ];
    }
}
