<?php
declare(strict_types=1);

/**
 * PHPUnit mirror of tests/run_tests.php (the no-Composer standalone runner).
 * Run with: vendor/bin/phpunit tests/TimezoneServiceTest.php  (when PHPUnit is installed)
 * The authoritative, dependency-free runner is tests/run_tests.php.
 */

use App\Services\GeoService;
use App\Services\PlannerService;
use App\Services\TimezoneService;
use PHPUnit\Framework\TestCase;

final class TimezoneServiceTest extends TestCase
{
    private TimezoneService $tz;
    private PlannerService $planner;

    protected function setUp(): void
    {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__));
        }
        require_once BASE_PATH . '/config/autoload.php';
        $this->tz = new TimezoneService();
        $this->planner = new PlannerService($this->tz);
    }

    private function utc(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone('UTC'));
    }

    public function testSpringForwardGapIsDetected(): void
    {
        $r = $this->tz->convertLocal('2026-03-08T02:30', 'America/New_York', ['America/Los_Angeles']);
        self::assertTrue($r['nonexistent']);
        self::assertSame('2026-03-08 03:30:00', $r['source']['local']);
        self::assertSame('23:30', $r['results'][0]['time']);
        self::assertSame('(prev day)', $r['results'][0]['day_label']);
    }

    public function testFallBackFoldIsAmbiguousAndUsesFirstOccurrence(): void
    {
        $r = $this->tz->convertLocal('2026-11-01T01:30', 'America/New_York', ['America/Los_Angeles']);
        self::assertTrue($r['ambiguous']);
        self::assertSame('EDT', $r['source']['abbreviation']);
        self::assertSame('22:30', $r['results'][0]['time']);
    }

    public function testIstPstBusinessOverlapIsEmptyWithClosestWindow(): void
    {
        self::assertSame([], $this->tz->businessOverlap(['Asia/Kolkata', 'America/Los_Angeles'], 9, 18, $this->utc('2026-06-15')));
        $g = $this->planner->grid([
            ['slug' => 'delhi', 'name' => 'Delhi', 'iana_timezone' => 'Asia/Kolkata'],
            ['slug' => 'la', 'name' => 'Los Angeles', 'iana_timezone' => 'America/Los_Angeles'],
        ], 9, 18, $this->utc('2026-06-15'));
        self::assertNotNull($g['closest_window']);
    }

    public function testTokyoLondonNewYorkHasNoCommonSlot(): void
    {
        $g = $this->planner->grid([
            ['slug' => 'tokyo', 'name' => 'Tokyo', 'iana_timezone' => 'Asia/Tokyo'],
            ['slug' => 'london', 'name' => 'London', 'iana_timezone' => 'Europe/London'],
            ['slug' => 'nyc', 'name' => 'New York', 'iana_timezone' => 'America/New_York'],
        ], 9, 18, $this->utc('2026-06-15'));
        self::assertFalse($g['has_common']);
        self::assertNotNull($g['closest_window']);
        self::assertCount(3, $g['best_slots']);
    }

    public function testRoundTrip(): void
    {
        $wall = TimezoneService::formatWall($this->tz->parseLocal('2026-06-15T15:00', 'Asia/Kolkata')['datetime']);
        self::assertSame('2026-06-15T15:00', $wall);
        self::assertSame($wall, TimezoneService::formatWall($this->tz->parseLocal($wall, 'Asia/Kolkata')['datetime']));
    }

    public function testPermalinkParsing(): void
    {
        $plain = TimezoneService::parsePermalink('2026-06-15T15:00@Asia/Kolkata/to/America/Los_Angeles,Europe/London');
        $encoded = TimezoneService::parsePermalink('2026-06-15T15%3A00%40Asia%2FKolkata%2Fto%2FAmerica%2FLos_Angeles%2CEurope%2FLondon');
        self::assertSame($plain, $encoded);
        self::assertSame('Asia/Kolkata', $plain['from_iana']);
    }

    public function testLondonNewYorkOverlapAndSunTimes(): void
    {
        $overlap = $this->tz->businessOverlap(['Europe/London', 'America/New_York'], 9, 18, $this->utc('2026-06-15'));
        self::assertSame('13:00', $overlap[0]['start_utc']);
        $sun = GeoService::sunTimes(51.5074, -0.1278, 'Europe/London', $this->utc('2026-06-21'));
        self::assertNotEmpty($sun['sunrise']);
        self::assertNotEmpty($sun['sunset']);
    }
}
