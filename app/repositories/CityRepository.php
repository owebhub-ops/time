<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Libraries\Database;
use Throwable;

/**
 * City data access: DB first (seeded `cities` table), transparent fallback
 * to app/data/cities.php so every page works before the DB is imported.
 * Results are file-cached for 1 hour (storage/cache/cities.json).
 */
final class CityRepository
{
    /** @var array<int,array<string,mixed>>|null */
    private static ?array $memo = null;

    /** @return array<int,array<string,mixed>> */
    public function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $cities = $this->fromDatabase() ?? $this->fromFileCache() ?? $this->fromSeedData();
        self::$memo = $cities;
        return $cities;
    }

    public function count(): int
    {
        return count($this->all());
    }

    public function bySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        foreach ($this->all() as $city) {
            if ($city['slug'] === $slug) {
                return $city;
            }
        }
        return null;
    }

    /** @return array<int,array<string,mixed>> Featured first, then population. */
    public function featured(int $limit = 12): array
    {
        $rows = array_values(array_filter($this->all(), static fn (array $c): bool => !empty($c['is_featured'])));
        usort($rows, static fn (array $a, array $b): int => ((int) ($b['population'] ?? 0)) <=> ((int) ($a['population'] ?? 0)));
        return array_slice($rows, 0, $limit);
    }

    /** @return array<int,array<string,mixed>> */
    public function bySlugs(array $slugs): array
    {
        $out = [];
        foreach ($slugs as $slug) {
            $city = $this->bySlug((string) $slug);
            if ($city !== null) {
                $out[] = $city;
            }
        }
        return $out;
    }

    /** @return array<int,array<string,mixed>> Cities sharing an IANA zone. */
    public function byTimezone(string $iana): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $c): bool => strcasecmp((string) $c['iana_timezone'], $iana) === 0
        ));
    }

    /**
     * @return array<int,array<string,mixed>>
     * Ranked: name-prefix matches, then slug/iana matches, featured, population.
     */
    public function search(string $q, int $limit = 20): array
    {
        $q = strtolower(trim($q));
        if ($q === '') {
            return $this->featured($limit);
        }
        $scored = [];
        foreach ($this->all() as $city) {
            $name = strtolower((string) $city['name']);
            $haystacks = [
                $name,
                strtolower((string) $city['slug']),
                strtolower((string) $city['country_name']),
                strtolower((string) $city['iana_timezone']),
            ];
            $score = null;
            if (str_starts_with($name, $q)) {
                $score = 100;
            } elseif (str_contains($name, $q)) {
                $score = 60;
            } elseif (str_contains($haystacks[1], $q) || str_contains($haystacks[3], $q)) {
                $score = 40;
            } elseif (str_contains($haystacks[2], $q)) {
                $score = 20;
            }
            if ($score === null) {
                continue;
            }
            if (!empty($city['is_featured'])) {
                $score += 5;
            }
            $scored[] = [$score, (int) ($city['population'] ?? 0), $city];
        }
        usort($scored, static fn (array $a, array $b): int => $b[0] <=> $a[0] ?: $b[1] <=> $a[1]);
        return array_slice(array_map(static fn (array $r): array => $r[2], $scored), 0, max(1, $limit));
    }

    public static function clearCache(): void
    {
        self::$memo = null;
        $file = self::cacheFile();
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function cacheFile(): string
    {
        return dirname(__DIR__, 2) . '/storage/cache/cities.json';
    }

    private function fromDatabase(): ?array
    {
        try {
            $rows = Database::getInstance()->fetchAll(
                'SELECT id,slug,name,country_code,country_name,iana_timezone,latitude,longitude,population,is_featured,business_start,business_end FROM cities ORDER BY name ASC'
            );
        } catch (Throwable) {
            return null;
        }
        if ($rows === []) {
            return null;
        }
        $normalized = array_map(static fn (array $r): array => [
            'id'              => isset($r['id']) ? (int) $r['id'] : null,
            'slug'            => (string) $r['slug'],
            'name'            => (string) $r['name'],
            'country_code'    => (string) $r['country_code'],
            'country_name'    => (string) $r['country_name'],
            'iana_timezone'   => (string) $r['iana_timezone'],
            'latitude'        => $r['latitude'] !== null ? (float) $r['latitude'] : null,
            'longitude'       => $r['longitude'] !== null ? (float) $r['longitude'] : null,
            'population'      => $r['population'] !== null ? (int) $r['population'] : null,
            'is_featured'     => (bool) $r['is_featured'],
            'business_start'  => (int) ($r['business_start'] ?? 9),
            'business_end'    => (int) ($r['business_end'] ?? 18),
        ], $rows);
        $this->writeFileCache($normalized);
        return $normalized;
    }

    private function fromFileCache(): ?array
    {
        $file = self::cacheFile();
        if (!is_file($file) || time() - (int) @filemtime($file) > 3600) {
            return null;
        }
        $raw = @file_get_contents($file);
        $data = $raw !== false ? json_decode($raw, true) : null;
        return is_array($data) && $data !== [] ? $data : null;
    }

    private function fromSeedData(): array
    {
        $file = dirname(__DIR__) . '/data/cities.php';
        $data = is_file($file) ? require $file : [];
        $cities = is_array($data) ? $data : [];
        $this->writeFileCache($cities);
        return $cities;
    }

    private function writeFileCache(array $cities): void
    {
        $dir = dirname(self::cacheFile());
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(self::cacheFile(), json_encode($cities), LOCK_EX);
    }
}
