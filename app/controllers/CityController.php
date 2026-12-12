<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\TimeHelper;
use App\Libraries\Database;
use App\Repositories\CityRepository;
use App\Services\GeoService;
use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class CityController extends BaseController
{
    public function index(): string
    {
        $cities = (new CityRepository())->all();
        $grouped = [];
        foreach ($cities as $city) {
            $grouped[$city['iana_timezone']][] = $city;
        }

        return $this->view('frontend/cities', [
            'cities'  => $cities,
            'count'   => count($cities),
            'title'   => 'Cities by Timezone — World Clock Directory',
            'metaDescription' => 'Browse ' . count($cities) . ' city clocks with live local time, UTC offset and DST status.',
            'metaKeywords'    => 'world clock cities, time in each city, timezone directory',
            'canonical'       => base_url('cities'),
            'ogType'          => 'website',
        ]);
    }

    public function show(string $slug): string
    {
        $repo = new CityRepository();
        $city = $repo->bySlug($slug);
        if ($city === null) {
            http_response_code(404);
            return $this->view('errors/404', [
                'title' => 'City not found — OWH Time',
                'metaDescription' => 'That city is not in the directory (yet).',
                'canonical' => base_url('city/' . $slug),
                'robots' => 'noindex',
            ], null);
        }

        $tz = new TimezoneService();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $snap = $tz->nowIn($city['iana_timezone'], $now);
        $nextDst = $tz->nextDstChange($city['iana_timezone'], $now);
        $dstSchedule = $tz->dstSchedule($city['iana_timezone'], $now, 2);
        $observes = $tz->observesDst($city['iana_timezone'], $now);

        $sun = ($city['latitude'] !== null && $city['longitude'] !== null)
            ? GeoService::sunTimes((float) $city['latitude'], (float) $city['longitude'], $city['iana_timezone'], $now)
            : ['sunrise' => null, 'sunset' => null, 'approx' => true, 'note' => 'Approximate'];

        // Popular conversions from this city (at a sample 09:00 local today).
        $popular = [];
        $targets = array_values(array_unique(array_filter(
            (array) config('time.popular_targets', ['new-york', 'london', 'delhi']),
            static fn (string $s): bool => $s !== $slug
        )));
        foreach ($repo->bySlugs($targets) as $target) {
            $conv = $tz->convertLocal(
                (new DateTimeImmutable('now', new DateTimeZone($city['iana_timezone'])))->format('Y-m-d') . 'T09:00',
                $city['iana_timezone'],
                [$target['iana_timezone']]
            );
            if (isset($conv['results'][0])) {
                $popular[] = ['city' => $target, 'result' => $conv['results'][0]];
            }
        }

        // Head-to-head "now" difference vs the popular targets.
        $nowWallInCity = $now->setTimezone(new DateTimeZone($city['iana_timezone']))->format('Y-m-d\TH:i');
        $nowConversions = $tz->convertLocal(
            $nowWallInCity,
            $city['iana_timezone'],
            array_column($repo->bySlugs($targets), 'iana_timezone')
        )['results'] ?? [];

        $sameTz = array_values(array_filter(
            $repo->byTimezone($city['iana_timezone']),
            static fn (array $c): bool => $c['slug'] !== $slug
        ));

        $holidays = $this->upcomingHolidays((string) $city['country_code']);

        $name = (string) $city['name'];
        $url = base_url('city/' . $slug);
        $dstText = $observes
            ? ($nextDst !== null
                ? "Yes — next change {$nextDst['at']}: {$nextDst['label']} (UTC{$this->fmtOffset($nextDst['offset_before'])} → UTC{$this->fmtOffset($nextDst['offset_after'])})."
                : 'Yes.')
            : 'No, ' . $name . ' does not observe daylight saving time.';

        return $this->view('frontend/city', [
            'city'        => $city,
            'snap'        => $snap,
            'flag'        => TimeHelper::flag($city['country_code']),
            'offsetLabel' => TimeHelper::offsetFromSnapshot($snap),
            'nextDst'     => $nextDst,
            'dstSchedule' => $dstSchedule,
            'observesDst' => $observes,
            'sun'         => $sun,
            'popular'     => $popular,
            'nowConversions' => $nowConversions,
            'sameTz'      => $sameTz,
            'holidays'    => $holidays,
            'title'           => "Time in {$name} ({$snap['abbreviation']}) — {$name} Timezone & UTC Offset",
            'metaDescription' => "What time is it in {$name} right now? {$name} is in {$city['iana_timezone']} ({$snap['abbreviation']}, UTC{$snap['offset']}). {$dstText}",
            'metaKeywords'    => strtolower("time in {$name}, {$name} timezone, what time is it in {$name}"),
            'canonical'       => $url,
            'ogType'          => 'website',
            'jsonLd'          => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Place',
                        '@id' => $url . '#place',
                        'name' => $name,
                        'address' => [
                            '@type' => 'PostalAddress',
                            'addressCountry' => (string) $city['country_name'],
                            'addressLocality' => $name,
                        ],
                        ...($city['latitude'] !== null ? ['geo' => [
                            '@type' => 'GeoCoordinates',
                            'latitude' => (float) $city['latitude'],
                            'longitude' => (float) $city['longitude'],
                        ]] : []),
                    ],
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => base_url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Cities', 'item' => base_url('cities')],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
                        ],
                    ],
                    [
                        '@type' => 'FAQPage',
                        'mainEntity' => [
                            [
                                '@type' => 'Question',
                                'name' => "What timezone is {$name} in?",
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => "{$name} uses the {$city['iana_timezone']} timezone; right now the abbreviation is {$snap['abbreviation']} (UTC{$snap['offset']})."],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => "Does {$name} observe DST?",
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $dstText],
                            ],
                            [
                                '@type' => 'Question',
                                'name' => "What time is it in {$name}?",
                                'acceptedAnswer' => ['@type' => 'Answer', 'text' => "The current local time in {$name} is {$snap['time_12h']} {$snap['abbreviation']} on {$snap['weekday']}, {$snap['date']}."],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    private function fmtOffset(int $minutes): string
    {
        return TimezoneService::formatOffset($minutes);
    }

    /** @return array<int,array<string,mixed>> */
    private function upcomingHolidays(string $countryCode): array
    {
        try {
            return Database::getInstance()->fetchAll(
                "SELECT holiday_date,name FROM holidays WHERE country_code = ? AND holiday_date >= CURDATE() ORDER BY holiday_date ASC LIMIT 5",
                [$countryCode]
            );
        } catch (Throwable) {
            return [];
        }
    }
}
