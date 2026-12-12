<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CityRepository;
use App\Repositories\TimezoneRepository;

final class SearchController extends BaseController
{
    public function index(): string
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $cityRepo = new CityRepository();
        $tzRepo = new TimezoneRepository();

        $cityResults = $q !== '' ? $cityRepo->search($q, 30) : [];
        $tzResults = $q !== '' ? $tzRepo->search($q, 30) : [];

        return $this->view('frontend/search', [
            'q' => $q,
            'cityResults' => $cityResults,
            'tzResults' => $tzResults,
            'featured' => $cityRepo->featured(8),
            'title' => $q !== '' ? "Search: {$q} — OWH Time" : 'Search Cities & Timezones — OWH Time',
            'metaDescription' => 'Search 320 cities and 419 IANA timezones by name, country or abbreviation.',
            'canonical' => base_url('search') . ($q !== '' ? '?q=' . urlencode($q) : ''),
            'robots' => 'noindex,follow',
            'ogType' => 'website',
        ]);
    }
}
