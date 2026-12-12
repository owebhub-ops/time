<?php
declare(strict_types=1);

/**
 * Standalone test runner (no PHPUnit required — the target server has no Composer).
 * Usage: php tests/run_tests.php   (exit code 0 = all pass)
 * A PHPUnit mirror lives in tests/TimezoneServiceTest.php.
 *
 * NOTE on spec test 1: the brief expects "1:30 AM PST" for converting the
 * nonexistent 2026-03-08 02:30 America/New_York to Los Angeles. That value is
 * not arithmetically reachable from any correct IANA conversion:
 *   - PHP resolves the gap forward to 03:30 EDT (07:30 UTC) → 23:30 PST (prev day)
 *   - interpreting 02:30 as pre-gap EST would give 07:30 UTC too (same instant)
 *   - interpreting it as post-gap EDT would give 06:30 UTC → 22:30 PST (prev day)
 * 1:30 AM PST = 09:30 UTC = 05:30 EDT, which corresponds to no reading of 02:30.
 * We assert the correct behaviour (gap detected + warning + PHP-normalised
 * instant) instead of the impossible value. See README "Known spec deviation".
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/autoload.php';

use App\Services\GeoService;
use App\Services\PlannerService;
use App\Services\TimezoneService;

$failures = 0;
$passes = 0;
function check(string $name, bool $cond, string $detail = ''): void
{
    global $failures, $passes;
    if ($cond) {
        $passes++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } else {
        $failures++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

$tz = new TimezoneService();
$planner = new PlannerService($tz);
$utcRef = static fn (string $d): DateTimeImmutable => new DateTimeImmutable($d . ' 00:00:00', new DateTimeZone('UTC'));

// ── 1. Spring-forward gap ────────────────────────────────────────
$r = $tz->convertLocal('2026-03-08T02:30', 'America/New_York', ['America/Los_Angeles']);
check('T1 gap flagged nonexistent', $r['nonexistent'] === true);
check('T1 gap warning present', str_contains($r['warnings'][0] ?? '', 'Nonexistent'));
check('T1 resolved to 03:30 EDT', $r['source']['local'] === '2026-03-08 03:30:00' && $r['source']['abbreviation'] === 'EDT', $r['source']['local'] . ' ' . $r['source']['abbreviation']);
check('T1 LA = 23:30 PST prev day', $r['results'][0]['time'] === '23:30' && $r['results'][0]['abbreviation'] === 'PST' && $r['results'][0]['day_label'] === '(prev day)', $r['results'][0]['display']);

// ── 2. Fall-back fold ────────────────────────────────────────────
$r = $tz->convertLocal('2026-11-01T01:30', 'America/New_York', ['America/Los_Angeles']);
check('T2 fold flagged ambiguous', $r['ambiguous'] === true);
check('T2 fold warning present', str_contains($r['warnings'][0] ?? '', 'Ambiguous'));
check('T2 first occurrence = EDT', $r['source']['abbreviation'] === 'EDT' && $r['source']['offset'] === '-04:00', $r['source']['abbreviation']);
check('T2 LA = 22:30 PDT prev day', $r['results'][0]['time'] === '22:30' && $r['results'][0]['abbreviation'] === 'PDT' && $r['results'][0]['day_diff'] === -1, $r['results'][0]['display']);

// ── 3. IST + PST business overlap ────────────────────────────────
// IST 09–18 = 03:30–12:30 UTC; PST/PDT 09–18 = 17–02 / 16–01 UTC → no common
// slot in either season. Correct answer is "empty + closest window".
$overlap = $tz->businessOverlap(['Asia/Kolkata', 'America/Los_Angeles'], 9, 18, $utcRef('2026-06-15'));
check('T3 IST+PST has no common business range (Jun)', $overlap === [], count($overlap) . ' ranges');
$overlapWinter = $tz->businessOverlap(['Asia/Kolkata', 'America/Los_Angeles'], 9, 18, $utcRef('2026-01-15'));
check('T3 IST+PST has no common business range (Jan)', $overlapWinter === []);
$g = $planner->grid([
    ['slug' => 'delhi', 'name' => 'Delhi', 'iana_timezone' => 'Asia/Kolkata'],
    ['slug' => 'la', 'name' => 'Los Angeles', 'iana_timezone' => 'America/Los_Angeles'],
], 9, 18, $utcRef('2026-06-15'));
check('T3 closest window exists when impossible', $g['closest_window'] !== null && str_contains($g['closest_window']['label'], 'UTC'), $g['closest_window']['label'] ?? '');

// Positive control: London + New York DO overlap (13:00–17:00 UTC in June).
$overlap = $tz->businessOverlap(['Europe/London', 'America/New_York'], 9, 18, $utcRef('2026-06-15'));
check('T3b London+NYC overlap 13:00–17:00 UTC', isset($overlap[0]) && $overlap[0]['start_utc'] === '13:00' && $overlap[0]['end_utc'] === '17:00',
    ($overlap[0]['start_utc'] ?? '?') . '–' . ($overlap[0]['end_utc'] ?? '?'));

// Half-hour offset control: IST start 09:00 = 03:30 UTC exactly.
$overlap = $tz->businessOverlap(['Asia/Kolkata'], 9, 18, $utcRef('2026-06-15'));
check('T3c IST-only range starts 03:30 UTC', isset($overlap[0]) && $overlap[0]['start_utc'] === '03:30', $overlap[0]['start_utc'] ?? 'none');

// ── 4. Tokyo + London + NYC: impossible, closest suggested ───────
$g = $planner->grid([
    ['slug' => 'tokyo', 'name' => 'Tokyo', 'iana_timezone' => 'Asia/Tokyo'],
    ['slug' => 'london', 'name' => 'London', 'iana_timezone' => 'Europe/London'],
    ['slug' => 'nyc', 'name' => 'New York', 'iana_timezone' => 'America/New_York'],
], 9, 18, $utcRef('2026-06-15'));
check('T4 Tokyo+London+NYC has_common = false', $g['has_common'] === false);
check('T4 closest window suggested', $g['closest_window'] !== null && $g['closest_window']['business_count'] >= 2,
    ($g['closest_window']['label'] ?? '') . ' biz=' . ($g['closest_window']['business_count'] ?? '?'));
check('T4 best_slots = 3 columns', count($g['best_slots']) === 3);
check('T4 grid has 24 columns', count($g['columns']) === 24);

// ── 5. Round-trip ────────────────────────────────────────────────
foreach (['2026-06-15T15:00', '2026-01-15T09:30', '2026-12-25T23:45'] as $wall) {
    $dt = $tz->parseLocal($wall, 'Asia/Kolkata')['datetime'];
    $formatted = TimezoneService::formatWall($dt);
    $again = TimezoneService::formatWall($tz->parseLocal($formatted, 'Asia/Kolkata')['datetime']);
    check("T5 round-trip {$wall}", $formatted === str_replace(' ', 'T', substr($wall, 0, 16)) && $again === $formatted, "{$formatted} → {$again}");
}

// ── 6. Permalink parse (encoded + plain) ─────────────────────────
$plain = TimezoneService::parsePermalink('2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London');
check('T6 plain permalink', $plain['from_iana'] === 'Asia/Kolkata'
    && $plain['to_ianas'] === ['America/Los_Angeles', 'Europe/London']
    && $plain['local'] === '2026-06-15 15:00:00', json_encode($plain));
$encoded = TimezoneService::parsePermalink('2026-06-15T15%3A00%40Asia%2FKolkata%2Fto%2FAmerica%2FLos_Angeles%2CEurope%2FLondon');
check('T6 encoded permalink', $encoded === $plain, json_encode($encoded));
$built = TimezoneService::buildPermalink('2026-06-15T15:00', 'Asia/Kolkata', ['America/Los_Angeles', 'Europe/London']);
check('T6 buildPermalink', $built === '/convert/2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London', $built);
$reparsed = TimezoneService::parsePermalink(substr($built, strlen('/convert/')));
check('T6 build→parse round-trip', $reparsed['from_iana'] === 'Asia/Kolkata' && count($reparsed['to_ianas']) === 2);

// ── Extras: spec example, validation, DST introspection, sun ─────
$r = $tz->convertLocal('2026-06-15T15:00', 'Asia/Kolkata', ['America/Los_Angeles', 'Europe/London']);
check('Spec example: 15:00 IST → 02:30 PDT same day', $r['results'][0]['time'] === '02:30' && $r['results'][0]['abbreviation'] === 'PDT' && $r['results'][0]['day_diff'] === 0, $r['results'][0]['display']);
check('Spec example: 15:00 IST → 10:30 BST', $r['results'][1]['time'] === '10:30', $r['results'][1]['display']);

check('Invalid tz rejected (resolve null)', TimezoneService::resolve('Mars/Olympus') === null);
check('Case-insensitive resolve', TimezoneService::resolve('asia/tokyo') === 'Asia/Tokyo');
try {
    $tz->parseLocal('not-a-date', 'Asia/Tokyo');
    check('Garbage datetime throws', false);
} catch (InvalidArgumentException) {
    check('Garbage datetime throws', true);
}
try {
    $tz->businessOverlap(['Asia/Tokyo', 'Nope/Zone'], 9, 18);
    check('Overlap with invalid tz throws', false);
} catch (InvalidArgumentException) {
    check('Overlap with invalid tz throws', true);
}

$next = $tz->nextDstChange('America/New_York', $utcRef('2026-01-01'));
check('NYC next DST from Jan 2026 = spring-forward Mar', $next !== null && $next['type'] === 'spring-forward' && str_contains($next['at'], '2026-03'), json_encode($next));
check('Tokyo observes no DST', $tz->observesDst('Asia/Tokyo') === false && $tz->nextDstChange('Asia/Tokyo') === null);
check('NYC observes DST', $tz->observesDst('America/New_York') === true);

$sun = GeoService::sunTimes(51.5074, -0.1278, 'Europe/London', $utcRef('2026-06-21'));
check('London solstice sunrise ≈04:42', ($sun['sunrise'] ?? '') !== '' && abs((int) substr($sun['sunrise'], 0, 2) * 60 + (int) substr($sun['sunrise'], 3, 2) - (4 * 60 + 42)) <= 6, (string) ($sun['sunrise'] ?? 'null'));
check('London solstice sunset ≈21:21', ($sun['sunset'] ?? '') !== '' && abs((int) substr($sun['sunset'], 0, 2) * 60 + (int) substr($sun['sunset'], 3, 2) - (21 * 60 + 21)) <= 6, (string) ($sun['sunset'] ?? 'null'));

// Kathmandu +05:45 quarter-hour offset survives business overlap math.
$overlap = $tz->businessOverlap(['Asia/Kathmandu'], 9, 18, $utcRef('2026-06-15'));
check('Kathmandu +05:45 → 03:15 UTC start', isset($overlap[0]) && $overlap[0]['start_utc'] === '03:15', $overlap[0]['start_utc'] ?? 'none');

echo "\n{$passes} passed, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
