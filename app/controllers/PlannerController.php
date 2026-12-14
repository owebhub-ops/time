<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Session;
use App\Models\SavedPlan;
use App\Repositories\CityRepository;
use App\Services\PlannerService;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class PlannerController extends BaseController
{
    public function show(): string
    {
        $citiesRepo = new CityRepository();
        $slugParam = (string) ($_GET['cities'] ?? '');
        $start = max(0, min(23, (int) ($_GET['hours_start'] ?? $this->parseHoursStart($_GET['hours'] ?? null))));
        $end = max(1, min(24, (int) ($_GET['hours_end'] ?? $this->parseHoursEnd($_GET['hours'] ?? null))));
        if ($end <= $start) {
            $end = $start + 1;
        }
        $dateParam = (string) ($_GET['date'] ?? '');
        $ref = $this->parseRefDate($dateParam);

        $slugs = $slugParam !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $slugParam))))
            : (array) config('time.defaults.plan_cities', ['new-york', 'london', 'delhi', 'tokyo']);
        $cities = $citiesRepo->bySlugs(array_slice($slugs, 0, 8));
        if ($cities === []) {
            $cities = $citiesRepo->bySlugs((array) config('time.defaults.plan_cities', []));
        }

        $grid = (new PlannerService())->grid($cities, $start, $end, $ref);
        $shareQuery = 'cities=' . implode(',', array_column($cities, 'slug'))
            . '&hours=' . $start . '-' . $end
            . ($dateParam !== '' ? '&date=' . urlencode($dateParam) : '');

        return $this->view('frontend/plan', [
            'grid'        => $grid,
            'cities'      => $cities,
            'businessStart' => $start,
            'businessEnd'   => $end,
            'refDate'     => $ref->format('Y-m-d'),
            'shareQuery'  => $shareQuery,
            'savedSlug'   => null,
            'flash'       => Session::getFlash(),
            'title'           => 'Meeting Planner — Find a time that works in every timezone',
            'metaDescription' => 'Plan meetings across timezones: see 24-hour business-hours overlap for up to 8 cities and get the 3 best slots instantly.',
            'metaKeywords'    => 'meeting planner time zones, time zone meeting scheduler, business hours overlap',
            'canonical'       => base_url('plan') . '?' . $shareQuery,
            'ogType'          => 'website',
        ]);
    }

    public function showSaved(string $slug): string
    {
        $slug = preg_replace('/[^a-z0-9]/i', '', $slug) ?? $slug;
        try {
            $plan = (new SavedPlan())->findBySlug($slug);
        } catch (Throwable) {
            $plan = null;
        }
        if ($plan === null) {
            http_response_code(404);
            return $this->view('frontend/plan', [
                'grid' => null, 'cities' => [], 'businessStart' => 9, 'businessEnd' => 18,
                'refDate' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d'),
                'shareQuery' => '', 'savedSlug' => $slug,
                'flash' => ['error' => 'This saved plan was not found or has expired.'],
                'title' => 'Plan not found — OWH Time',
                'metaDescription' => 'Saved meeting plan not found.',
                'canonical' => base_url('plan'),
            ]);
        }

        $citySlugs = json_decode((string) $plan['cities_json'], true) ?: [];
        $cities = (new CityRepository())->bySlugs(is_array($citySlugs) ? $citySlugs : []);
        $grid = $cities !== []
            ? (new PlannerService())->grid($cities, (int) $plan['hours_start'], (int) $plan['hours_end']) : null;

        return $this->view('frontend/plan', [
            'grid' => $grid, 'cities' => $cities,
            'businessStart' => (int) $plan['hours_start'], 'businessEnd' => (int) $plan['hours_end'],
            'refDate' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d'),
            'shareQuery' => 'cities=' . implode(',', array_column($cities, 'slug')),
            'savedSlug' => $slug,
            'flash' => Session::getFlash(),
            'title' => 'Meeting Plan — ' . implode(', ', array_column($cities, 'name')),
            'metaDescription' => 'Meeting plan across ' . implode(', ', array_column($cities, 'name')) . ' with business-hours overlap.',
            'canonical' => base_url('plan/' . $slug),
            'ogType' => 'website',
        ]);
    }

    /** POST /plan — save a shareable plan (CSRF). Falls back to a query URL without a DB. */
    public function save(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('plan');
        }

        $citySlugs = array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['cities'] ?? '')))));
        $citySlugs = array_slice($citySlugs, 0, 8);
        $start = max(0, min(23, (int) ($_POST['hours_start'] ?? 9)));
        $end = max($start + 1, min(24, (int) ($_POST['hours_end'] ?? 18)));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $cities = (new CityRepository())->bySlugs($citySlugs);
        if (count($cities) < 2) {
            Session::flash('error', 'Pick at least two valid cities to save a plan.');
            $this->redirect('plan');
        }
        $validSlugs = array_column($cities, 'slug');

        try {
            $model = new SavedPlan();
            $slug = $model->generateUniqueSlug();
            $model->create([
                'user_id'     => $this->userId(),
                'slug'        => $slug,
                'cities_json' => json_encode($validSlugs),
                'hours_start' => $start,
                'hours_end'   => $end,
                'notes'       => $notes !== '' ? mb_substr($notes, 0, 500) : null,
                'expires_at'  => date('Y-m-d H:i:s', time() + 90 * 86400),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $this->logEvent(
                'INSERT INTO plan_events (slug,cities_json,slots_suggested) VALUES (?,?,?)',
                [$slug, json_encode($validSlugs), null]
            );
            Session::flash('success', 'Plan saved. Share link: ' . base_url('plan/' . $slug));
            $this->redirect('plan/' . $slug);
        } catch (Throwable) {
            Session::flash('success', 'Plan ready to share (database offline — using a stateless link).');
            $this->redirect('plan?cities=' . implode(',', $validSlugs) . '&hours=' . $start . '-' . $end);
        }
    }

    private function parseHoursStart(mixed $hours): int
    {
        if (is_string($hours) && preg_match('/^(\d{1,2})-(\d{1,2})$/', $hours, $m)) {
            return (int) $m[1];
        }
        return 9;
    }

    private function parseHoursEnd(mixed $hours): int
    {
        if (is_string($hours) && preg_match('/^(\d{1,2})-(\d{1,2})$/', $hours, $m)) {
            return (int) $m[2];
        }
        return 18;
    }

    private function parseRefDate(string $date): DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $d = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC'));
            if ($d !== false) {
                return $d;
            }
        }
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
