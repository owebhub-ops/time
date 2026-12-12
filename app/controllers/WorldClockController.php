<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\TimeHelper;
use App\Repositories\CityRepository;
use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;

final class WorldClockController extends BaseController
{
    public function index(): string
    {
        $cities = new CityRepository();
        $tz = new TimezoneService();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $defaultSlugs = (array) config('time.defaults.home_cities', ['tokyo', 'london', 'new-york', 'delhi']);
        $defaultCities = [];
        foreach ($cities->bySlugs($defaultSlugs) as $city) {
            $snap = $tz->nowIn($city['iana_timezone'], $now);
            $localHour = (int) $snap['local'][11] * 10 + (int) $snap['local'][12];
            $defaultCities[] = $city + [
                'now'           => $snap,
                'flag'          => TimeHelper::flag($city['country_code']),
                'status'        => TimezoneService::businessStatus((float) $localHour),
                'offset_label'  => TimeHelper::offsetFromSnapshot($snap),
            ];
        }

        $site = base_url('/');
        return $this->view('frontend/home', [
            'defaultCities' => $defaultCities,
            'featuredCities' => $cities->featured(12),
            'serverNowUtc'   => $now->format('Y-m-d H:i:s'),
            'title'           => 'World Clock & Timezone Converter — What time is it around the world?',
            'metaDescription' => 'Live world clocks, an instant timezone converter and a meeting planner for distributed teams. Every timezone, every meeting, one click.',
            'metaKeywords'    => 'world clock, time zone converter, what time is it, meeting planner time zones, ist to pst',
            'canonical'       => $site,
            'ogType'          => 'website',
            'jsonLd'          => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebApplication',
                        '@id' => $site . '#app',
                        'name' => 'OWH Time',
                        'url' => $site,
                        'applicationCategory' => 'UtilitiesApplication',
                        'operatingSystem' => 'Any',
                        'browserRequirements' => 'Requires JavaScript for live clocks',
                        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                        'description' => 'World clock, timezone converter and meeting planner for corporate teams.',
                    ],
                    [
                        '@type' => 'WebSite',
                        '@id' => $site . '#website',
                        'url' => $site,
                        'name' => 'OWH Time',
                        'potentialAction' => [
                            '@type' => 'SearchAction',
                            'target' => base_url('search') . '?q={search_term_string}',
                            'query-input' => 'required name=search_term_string',
                        ],
                    ],
                ],
            ],
        ]);
    }
}
