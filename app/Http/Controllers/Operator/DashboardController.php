<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\EtlRun;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $jakartaNow = now('Asia/Jakarta');
        $jakartaDayStartUtc = $jakartaNow->copy()->startOfDay()->utc();
        $jakartaDayEndUtc = $jakartaNow->copy()->endOfDay()->utc();

        return view('operator.dashboard', [
            'totalUsers' => User::query()->count(),
            'userRoleCounts' => User::query()
                ->selectRaw('role, COUNT(*) AS total')
                ->groupBy('role')
                ->pluck('total', 'role'),
            'newUsersLastSevenDays' => User::query()
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'successfulLoginsToday' => ActivityLog::query()
                ->where('category', 'auth')
                ->where('action', 'login_success')
                ->whereBetween('created_at', [$jakartaDayStartUtc, $jakartaDayEndUtc])
                ->count(),
            'securityEventsToday' => ActivityLog::query()
                ->whereIn('action', ['login_failed', 'lockout', 'otp_failed'])
                ->whereBetween('created_at', [$jakartaDayStartUtc, $jakartaDayEndUtc])
                ->count(),
            'pendingApplications' => Application::query()
                ->where('status', 'submitted')
                ->count(),
            'activeJobOpenings' => JobOpening::open()->count(),
            'latestEtlRun' => EtlRun::query()
                ->latest('started_at')
                ->first(['status', 'started_at', 'finished_at', 'rows_loaded']),
        ]);
    }
}
