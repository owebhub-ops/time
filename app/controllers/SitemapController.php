<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CityRepository;
use App\Services\TimezoneService;
use DateTimeImmutable;
use DateTimeZone;

final class SitemapController extends BaseController
{
    /** GET /sitemap.xml — generated from the live city/timezone dataset. */
    public function index(): string
    {
        $base = rtrim(base_url('/'), '/');
        $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
        $urls = [];
        $add = static function (string $path, string $priority) use (&$urls, $base, $today): void {
            $urls[] = [$base . $path, $today, $priority];
        };

        $add('/', '1.0');
        $add('/convert', '0.9');
        $add('/plan', '0.9');
        $add('/cities', '0.8');
        $add('/search', '0.5');

        foreach ((new CityRepository())->all() as $city) {
            $add('/city/' . $city['slug'], !empty($city['is_featured']) ? '0.8' : '0.6');
        }
        foreach (TimezoneService::identifiers() as $iana) {
            $add('/timezone/' . $iana, '0.5');
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $modified, $priority]) {
            $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . '</loc>'
                . '<lastmod>' . $modified . '</lastmod><priority>' . $priority . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        return $xml;
    }
}
