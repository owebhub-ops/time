<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Helpers\Session;
use App\Helpers\TimeHelper;
use App\Libraries\Database;
use App\Models\City;
use App\Repositories\CityRepository;
use App\Repositories\TimezoneRepository;
use App\Services\TimezoneService;
use Throwable;

final class AdminController extends BaseController
{
    public function dashboard(): string
    {
        $cities = new CityRepository();
        $counts = ['cities' => $cities->count(), 'timezones' => count(TimezoneService::identifiers())];
        try {
            $db = Database::getInstance();
            $counts['users'] = (int) ($db->fetch('SELECT COUNT(*) c FROM users')['c'] ?? 0);
            $counts['plans'] = (int) ($db->fetch('SELECT COUNT(*) c FROM saved_plans')['c'] ?? 0);
            $counts['conversions_30d'] = (int) ($db->fetch("SELECT COUNT(*) c FROM conversion_events WHERE created_at > NOW() - INTERVAL 30 DAY")['c'] ?? 0);
        } catch (Throwable) {
            $counts += ['users' => null, 'plans' => null, 'conversions_30d' => null];
        }

        return $this->view('admin/dashboard', [
            'counts' => $counts,
            'user'   => $this->user(),
            'flash'  => Session::getFlash(),
            'title' => 'Admin dashboard — OWH Time',
            'canonical' => base_url('admin'),
            'robots' => 'noindex,nofollow',
        ], 'admin');
    }

    public function cities(): string
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $repo = new CityRepository();
        $rows = $q !== '' ? $repo->search($q, 100) : $repo->all();

        return $this->view('admin/cities', [
            'rows'  => $rows,
            'q'     => $q,
            'flash' => Session::getFlash(),
            'title' => 'Admin cities — OWH Time',
            'canonical' => base_url('admin/cities'),
            'robots' => 'noindex,nofollow',
        ], 'admin');
    }

    public function saveCity(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            $this->redirect('admin/cities');
        }
        $slug = TimeHelper::slugify((string) ($_POST['slug'] ?? $_POST['name'] ?? ''));
        $iana = TimezoneService::resolve((string) ($_POST['iana_timezone'] ?? ''));
        if ($slug === '' || $iana === null || trim((string) ($_POST['name'] ?? '')) === '') {
            Session::flash('error', 'Name, slug and a valid IANA timezone are required.');
            $this->redirect('admin/cities');
        }
        $data = [
            'slug'           => $slug,
            'name'           => trim((string) $_POST['name']),
            'country_code'   => strtoupper(substr(trim((string) ($_POST['country_code'] ?? 'XX')), 0, 2)),
            'country_name'   => trim((string) ($_POST['country_name'] ?? '')),
            'iana_timezone'  => $iana,
            'latitude'       => $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null,
            'longitude'      => $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null,
            'population'     => $_POST['population'] !== '' ? (int) $_POST['population'] : null,
            'is_featured'    => !empty($_POST['is_featured']) ? 1 : 0,
            'business_start' => max(0, min(23, (int) ($_POST['business_start'] ?? 9))),
            'business_end'   => max(1, min(24, (int) ($_POST['business_end'] ?? 18))),
        ];

        try {
            $model = new City();
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $model->update($id, $data);
                Session::flash('success', 'City updated.');
            } else {
                $model->create($data);
                Session::flash('success', 'City added.');
            }
            CityRepository::clearCache();
        } catch (Throwable $e) {
            Session::flash('error', 'Could not save city: ' . $e->getMessage());
        }
        $this->redirect('admin/cities');
    }

    public function deleteCity(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            $this->redirect('admin/cities');
        }
        try {
            (new City())->delete((int) ($_POST['id'] ?? 0));
            CityRepository::clearCache();
            Session::flash('success', 'City deleted.');
        } catch (Throwable) {
            Session::flash('error', 'Could not delete city.');
        }
        $this->redirect('admin/cities');
    }

    public function timezones(): string
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $rows = (new TimezoneRepository())->search($q, 500);

        return $this->view('admin/timezones', [
            'rows' => $rows,
            'q'    => $q,
            'flash' => Session::getFlash(),
            'title' => 'Admin timezones — OWH Time',
            'canonical' => base_url('admin/timezones'),
            'robots' => 'noindex,nofollow',
        ], 'admin');
    }

    public function analytics(): string
    {
        $topCities = $topConversions = [];
        try {
            $db = Database::getInstance();
            $topConversions = $db->fetchAll('SELECT from_iana,COUNT(*) c FROM conversion_events GROUP BY from_iana ORDER BY c DESC LIMIT 20');
            $topCities = $db->fetchAll('SELECT cities_json,COUNT(*) c FROM plan_events GROUP BY cities_json ORDER BY c DESC LIMIT 20');
        } catch (Throwable) {
        }

        return $this->view('admin/analytics', [
            'topConversions' => $topConversions,
            'topPlans'       => $topCities,
            'flash'          => Session::getFlash(),
            'title' => 'Admin analytics — OWH Time',
            'canonical' => base_url('admin/analytics'),
            'robots' => 'noindex,nofollow',
        ], 'admin');
    }

    public function clearCache(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            $this->redirect('admin');
        }
        CityRepository::clearCache();
        $dir = BASE_PATH . '/storage/cache/ratelimit';
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            @unlink($file);
        }
        Session::flash('success', 'Caches cleared.');
        $this->redirect('admin');
    }
}
