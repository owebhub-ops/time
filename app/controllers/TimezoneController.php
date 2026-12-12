<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CityRepository;
use App\Repositories\TimezoneRepository;
use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;

final class TimezoneController extends BaseController
{
    /** GET /timezone/{iana:.+} — e.g. /timezone/Asia/Tokyo or /timezone/asia/tokyo */
    public function show(string $iana): string
    {
        $canonical = TimezoneService::resolve(rawurldecode($iana));
        $repo = new TimezoneRepository();

        if ($canonical === null) {
            http_response_code(404);
            return $this->view('frontend/timezone', [
                'info' => null, 'snap' => null, 'cities' => [], 'allRegions' => $repo->regions(),
                'title' => 'Timezone not found — OWH Time',
                'metaDescription' => 'That IANA timezone is not recognised.',
                'canonical' => base_url('timezone/' . $iana),
                'robots' => 'noindex',
            ]);
        }

        $info = $repo->info($canonical);
        $snap = (new TimezoneService())->nowIn($canonical, new DateTimeImmutable('now', new DateTimeZone('UTC')));
        $cities = (new CityRepository())->byTimezone($canonical);

        return $this->view('frontend/timezone', [
            'info' => $info,
            'snap' => $snap,
            'cities' => $cities,
            'allRegions' => $repo->regions(),
            'title' => "{$canonical} Timezone — UTC Offset, Abbreviation & DST",
            'metaDescription' => "{$canonical} timezone: currently {$snap['abbreviation']} (UTC{$snap['offset']}). "
                . ($info['observes_dst'] ? 'Observes daylight saving time.' : 'Does not observe daylight saving time.'),
            'metaKeywords' => strtolower("{$canonical} timezone, {$canonical} utc offset, {$canonical} dst"),
            'canonical' => base_url('timezone/' . $canonical),
            'ogType' => 'website',
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => base_url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => $canonical, 'item' => base_url('timezone/' . $canonical)],
                        ],
                    ],
                    [
                        '@type' => 'Thing',
                        '@id' => base_url('timezone/' . $canonical) . '#tz',
                        'name' => $canonical,
                        'description' => "IANA timezone {$canonical}, currently {$snap['abbreviation']} (UTC{$snap['offset']}).",
                    ],
                ],
            ],
        ]);
    }
}
