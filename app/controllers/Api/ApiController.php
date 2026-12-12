<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Controllers\ConverterController;
use App\Repositories\CityRepository;
use App\Repositories\TimezoneRepository;
use App\Services\PlannerService;
use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * JSON API v1. Rate limited to 60 req/min/IP (config/time.php).
 * All timezone validation goes through TimezoneService::resolve().
 */
final class ApiController extends BaseController
{
    private function guardRateLimit(): ?string
    {
        $limit = (int) config('time.rate_limit.api_per_minute', 60);
        if ($this->rateLimited('api', $limit, 60)) {
            return $this->json(['error' => 'Rate limit exceeded (60 requests/minute).'], 429);
        }
        return null;
    }

    /** GET /api/v1/now?tz=Asia/Tokyo (comma list allowed) */
    public function now(): string
    {
        if (($limited = $this->guardRateLimit()) !== null) {
            return $limited;
        }
        $tzParam = trim((string) ($_GET['tz'] ?? 'UTC'));
        $names = array_values(array_filter(array_map('trim', explode(',', $tzParam))));
        $svc = new TimezoneService();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $results = [];
        foreach ($names as $name) {
            $canonical = TimezoneService::resolve($name);
            if ($canonical === null) {
                return $this->json(['error' => "Unknown timezone: {$name}"], 422);
            }
            $results[] = $svc->nowIn($canonical, $now);
        }

        return $this->json([
            'server_utc' => $now->format('Y-m-d H:i:s'),
            'server_ts'  => $now->getTimestamp(),
            'results'    => $results,
        ]);
    }

    /** GET /api/v1/convert?from=2026-06-15T15:00&from_tz=Asia/Kolkata&to=America/Los_Angeles,Europe/London */
    public function convert(): string
    {
        if (($limited = $this->guardRateLimit()) !== null) {
            return $limited;
        }
        $fromWall = (string) ($_GET['from'] ?? ($_GET['datetime'] ?? ''));
        $fromTzRaw = (string) ($_GET['from_tz'] ?? ($_GET['from_timezone'] ?? 'UTC'));
        $toRaw = (string) ($_GET['to'] ?? '');

        $cities = new CityRepository();
        $from = ConverterController::resolveToken($fromTzRaw, $cities);
        if ($from === null) {
            return $this->json(['error' => "Unknown source timezone: {$fromTzRaw}"], 422);
        }
        $tos = [];
        foreach (explode(',', $toRaw) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            $iana = ConverterController::resolveToken($token, $cities);
            if ($iana === null) {
                return $this->json(['error' => "Unknown target timezone: {$token}"], 422);
            }
            $tos[] = $iana;
        }
        if ($tos === []) {
            return $this->json(['error' => 'At least one target timezone (?to=) is required.'], 422);
        }

        try {
            $svc = new TimezoneService();
            $result = $svc->convertLocal($fromWall, $from, $tos);
        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }

        $this->logEvent(
            'INSERT INTO conversion_events (from_iana,to_ianas_json,source_ts,ip_hash,user_agent_hash) VALUES (?,?,?,?,?)',
            [$from, json_encode($tos), $result['source']['local'], $this->ipHash(),
                hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))]
        );

        return $this->json([
            'source'      => $result['source'],
            'results'     => $result['results'],
            'warnings'    => $result['warnings'],
            'ambiguous'   => $result['ambiguous'],
            'nonexistent' => $result['nonexistent'],
            'permalink'   => TimezoneService::buildPermalink($fromWall, $from, $tos),
        ]);
    }

    /** GET /api/v1/cities?q=tok&limit=20 */
    public function cities(): string
    {
        if (($limited = $this->guardRateLimit()) !== null) {
            return $limited;
        }
        $q = (string) ($_GET['q'] ?? '');
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 20)));
        $rows = (new CityRepository())->search($q, $limit);

        $out = array_map(static fn (array $c): array => [
            'slug'          => $c['slug'],
            'name'          => $c['name'],
            'country_code'  => $c['country_code'],
            'country_name'  => $c['country_name'],
            'iana_timezone' => $c['iana_timezone'],
            'latitude'      => $c['latitude'],
            'longitude'     => $c['longitude'],
            'population'    => $c['population'],
            'is_featured'   => (bool) $c['is_featured'],
        ], $rows);

        header('Cache-Control: public, max-age=3600');
        return $this->json(['count' => count($out), 'results' => $out]);
    }

    /** GET /api/v1/planner?cities=tokyo,london,nyc&start=9&end=18&date=2026-06-15 */
    public function planner(): string
    {
        if (($limited = $this->guardRateLimit()) !== null) {
            return $limited;
        }
        $cityParam = (string) ($_GET['cities'] ?? '');
        $slugs = array_values(array_filter(array_map('trim', explode(',', $cityParam))));
        if (count($slugs) < 2 || count($slugs) > 8) {
            return $this->json(['error' => 'Planner needs 2–8 cities (?cities=tokyo,london).'], 422);
        }
        $start = max(0, min(23, (int) ($_GET['start'] ?? 9)));
        $end = max(1, min(24, (int) ($_GET['end'] ?? 18)));
        if ($end <= $start) {
            return $this->json(['error' => 'Business end must be after start.'], 422);
        }

        $repo = new CityRepository();
        $cities = $repo->bySlugs($slugs);
        if (count($cities) !== count(array_unique($slugs))) {
            return $this->json(['error' => 'Unknown city slug in ?cities=.'], 422);
        }

        $ref = null;
        $dateParam = (string) ($_GET['date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam)) {
            $ref = DateTimeImmutable::createFromFormat('Y-m-d', $dateParam, new DateTimeZone('UTC')) ?: null;
        }

        try {
            $grid = (new PlannerService())->grid($cities, $start, $end, $ref);
        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }

        $this->logEvent(
            'INSERT INTO plan_events (slug,cities_json,slots_suggested) VALUES (?,?,?)',
            [null, json_encode(array_column($cities, 'slug')),
                json_encode(array_map(static fn (array $c): string => $c['utc_label'], $grid['best_slots']))]
        );

        return $this->json($grid);
    }

    /** GET /api/v1/timezones?q=&region= */
    public function timezones(): string
    {
        if (($limited = $this->guardRateLimit()) !== null) {
            return $limited;
        }
        $q = (string) ($_GET['q'] ?? '');
        $rows = (new TimezoneRepository())->search($q, 500);
        header('Cache-Control: public, max-age=3600');
        return $this->json(['count' => count($rows), 'results' => $rows]);
    }
}
