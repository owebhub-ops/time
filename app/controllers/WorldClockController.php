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
        $siteRoot = rtrim($site, '/');
        $orgId = $siteRoot . '/#organization';
        $featuredCities = $cities->featured(12);
        $faqItems = [
            [
                'q' => 'How accurate are the timezone conversions?',
                'a' => 'Every conversion uses the IANA timezone database through PHP DateTimeZone on the server and Intl.DateTimeFormat in your browser — never fixed UTC offsets — so daylight saving transitions and historical changes are handled correctly.',
            ],
            [
                'q' => 'What happens to a local time that falls in a DST gap or fold?',
                'a' => 'A nonexistent time in a spring-forward gap (for example 02:30 in America/New_York on 2026-03-08) rolls forward to the first valid instant (03:30 EDT); an ambiguous time in a fall-back fold resolves to its first occurrence. Both cases are flagged in the result instead of being silently guessed.',
            ],
            [
                'q' => 'What counts as business hours in the meeting planner?',
                'a' => 'By default 09:00–18:00 local time ([start, end)) in each city, adjustable per plan. Hours from 22:00–07:00 count as night, the two hours either side of business hours count as borderline, and the planner highlights the best slots plus the closest window when nobody shares a common slot.',
            ],
            [
                'q' => 'Do I need an account to use OWH Time?',
                'a' => 'No. The world clock, converter and planner work immediately as a guest. An optional free account syncs your saved clocks and meeting plans across devices.',
            ],
        ];
        return $this->view('frontend/home', [
            'defaultCities' => $defaultCities,
            'featuredCities' => $featuredCities,
            'faqItems' => $faqItems,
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
                        'provider' => ['@id' => $orgId],
                        'isPartOf' => ['@id' => $siteRoot . '/#website'],
                    ],
                    [
                        '@type' => 'Service',
                        '@id' => $siteRoot . '/#service',
                        'name' => 'World clock, timezone converter and meeting planner',
                        'url' => $site,
                        'serviceType' => 'Timezone and scheduling utilities',
                        'description' => 'Live world clocks for 320 cities, DST-correct conversion between any IANA timezones with shareable permalinks, and a 24-hour meeting planner that finds business-hours overlap.',
                        'provider' => ['@id' => $orgId],
                        'areaServed' => 'Worldwide',
                        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                    ],
                    [
                        '@type' => 'ItemList',
                        '@id' => $siteRoot . '/#featured-cities',
                        'name' => 'Popular cities on OWH Time',
                        'numberOfItems' => count($featuredCities),
                        'itemListElement' => array_map(
                            static fn(array $c, int $i) => [
                                '@type' => 'ListItem',
                                'position' => $i + 1,
                                'name' => $c['name'],
                                'url' => base_url('city/' . $c['slug']),
                            ],
                            $featuredCities,
                            array_keys($featuredCities)
                        ),
                    ],
                    [
                        '@type' => 'FAQPage',
                        '@id' => $siteRoot . '/#faq',
                        'mainEntity' => array_map(
                            static fn(array $f) => [
                                '@type' => 'Question',
                                'name' => $f['q'],
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                            ],
                            $faqItems
                        ),
                    ],
                ],
            ],
        ]);
    }
}
