<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Session;
use App\Models\SavedClock;
use App\Models\SavedPlan;
use App\Repositories\CityRepository;
use Throwable;

final class AccountController extends BaseController
{
    public function index(): string
    {
        $user = $this->user() ?? [];
        $plans = $clocks = [];
        try {
            if ($this->userId() !== null) {
                $plans = (new SavedPlan())->forUser($this->userId());
                $clocks = (new SavedClock())->forUser($this->userId());
            }
        } catch (Throwable) {
            // Database offline: account shell still renders.
        }

        return $this->view('account/index', [
            'user'   => $user,
            'plans'  => $plans,
            'clocks' => $clocks,
            'flash'  => Session::getFlash(),
            'title' => 'Your account — OWH Time',
            'metaDescription' => 'Your saved clocks and meeting plans.',
            'canonical' => base_url('account'),
            'robots' => 'noindex,follow',
        ]);
    }

    public function clocks(): string
    {
        return $this->index();
    }

    public function plans(): string
    {
        return $this->index();
    }

    /** POST /account/clocks — save the current home clock list (CSRF). */
    public function saveClocks(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('account');
        }
        $uid = $this->userId();
        if ($uid === null) {
            $this->redirect('login');
        }
        $slugs = array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['cities'] ?? '')))));
        $valid = array_column((new CityRepository())->bySlugs($slugs), 'slug');
        $format12h = !empty($_POST['format_12h']);

        try {
            (new SavedClock())->saveForUser($uid, 'Default', $valid, $format12h);
            Session::flash('success', 'Saved clocks updated.');
        } catch (Throwable) {
            Session::flash('error', 'Could not save clocks (database unavailable). Your selection stays in this browser.');
        }
        $this->redirect('account');
    }

    /** POST /account/plans/delete */
    public function deletePlan(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            $this->redirect('account');
        }
        $uid = $this->userId();
        $id = (int) ($_POST['id'] ?? 0);
        if ($uid !== null && $id > 0) {
            try {
                (new SavedPlan())->delete($id);
            } catch (Throwable) {
            }
            Session::flash('success', 'Plan deleted.');
        }
        $this->redirect('account');
    }
}
