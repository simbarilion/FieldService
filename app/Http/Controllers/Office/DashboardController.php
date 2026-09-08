<?php

namespace App\Http\Controllers\Office;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\SpecialistPresenceResolver;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $metrics, SpecialistPresenceResolver $presence): View
    {
        $specialists = User::query()
            ->where('role', UserRole::Specialist)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (User $specialist): array => [
                'user' => $specialist,
                'presence' => $presence->for($specialist),
            ]);

        return view('office.dashboard', [
            'metrics' => $metrics->forDay(now()),
            'queues' => $metrics->queues(now()),
            'specialists' => $specialists,
        ]);
    }
}
