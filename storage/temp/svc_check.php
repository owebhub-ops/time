<?php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/config/autoload.php';

use App\Services\TimezoneService;
use App\Services\PlannerService;
use App\Services\GeoService;

$tz = new TimezoneService();
$planner = new PlannerService($tz);
function show(string $label, mixed $v): void { echo "== $label ==\n"; print_r($v); }

// TEST 1 gap
$r = $tz->convertLocal('2026-03-08T02:30', 'America/New_York', ['America/Los_Angeles']);
show('T1 gap warnings', $r['warnings']);
show('T1 source', $r['source']);
show('T1 LA', $r['results']);

// TEST 2 fold
$r = $tz->convertLocal('2026-11-01T01:30', 'America/New_York', ['America/Los_Angeles']);
show('T2 fold warnings', $r['warnings']);
show('T2 source', $r['source']);
show('T2 LA', $r['results']);

// TEST 3 IST+PST overlap
show('T3 IST+PST overlap (2026-06-15)', $tz->businessOverlap(['Asia/Kolkata','America/Los_Angeles'], 9, 18, new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('UTC'))));

// TEST 4 Tokyo+London+NYC
$g = $planner->grid([
    ['slug'=>'tokyo','name'=>'Tokyo','iana_timezone'=>'Asia/Tokyo'],
    ['slug'=>'london','name'=>'London','iana_timezone'=>'Europe/London'],
    ['slug'=>'nyc','name'=>'New York','iana_timezone'=>'America/New_York'],
], 9, 18, new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('UTC')));
show('T4 has_common', $g['has_common']);
show('T4 overlap', $g['overlap_ranges']);
show('T4 closest', $g['closest_window']['label'] ?? null);
show('T4 best slots hours', array_map(fn($c)=>$c['utc_label'].' biz='.$c['business_count'], $g['best_slots']));

// small overlap example: London+NYC should have common
$g2 = $planner->grid([
    ['slug'=>'london','name'=>'London','iana_timezone'=>'Europe/London'],
    ['slug'=>'nyc','name'=>'New York','iana_timezone'=>'America/New_York'],
], 9, 18, new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('UTC')));
show('London+NYC overlap', $g2['overlap_ranges']);

// TEST 5 round trip
$dt = $tz->parseLocal('2026-06-15T15:00', 'Asia/Kolkata')['datetime'];
$wall = TimezoneService::formatWall($dt);
$dt2 = $tz->parseLocal($wall, 'Asia/Kolkata')['datetime'];
echo "T5 roundtrip: $wall == " . TimezoneService::formatWall($dt2) . ' ' . ($wall === TimezoneService::formatWall($dt2) ? 'PASS' : 'FAIL') . "\n";

// TEST 6 permalink
show('T6 plain', TimezoneService::parsePermalink('2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London'));
show('T6 encoded', TimezoneService::parsePermalink('2026-06-15T15%3A00%40Asia%2FKolkata%2Fto%2FAmerica%2FLos_Angeles%2CEurope%2FLondon'));
echo "build: " . TimezoneService::buildPermalink('2026-06-15T15:00', 'Asia/Kolkata', ['America/Los_Angeles','Europe/London']) . "\n";

// DST next change + sun times
show('NYC next DST', $tz->nextDstChange('America/New_York'));
show('Tokyo next DST (expect null)', $tz->nextDstChange('Asia/Tokyo'));
show('Tokyo sun', GeoService::sunTimes(35.6762, 139.6503, 'Asia/Tokyo', new DateTimeImmutable('2026-06-21')));
show('London sun', GeoService::sunTimes(51.5074, -0.1278, 'Europe/London', new DateTimeImmutable('2026-06-21')));
show('spec example 3pm IST', $tz->convertLocal('2026-06-15T15:00', 'Asia/Kolkata', ['America/Los_Angeles','Europe/London','Europe/Paris'])['results']);
