<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\Subscription;
use App\Models\Training;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewDashboard', User::class);

        $latestApplications = Application::query()
            ->with(['user', 'jobListing'])
            ->latest()
            ->take(5)
            ->get();

        $startDate = today()->subDays(29);
        $applicationCounts = Application::query()
            ->whereDate('created_at', '>=', $startDate)
            ->where('status', '!=', 'Dibatalkan')
            ->selectRaw('DATE(created_at) as application_date, COUNT(*) as total')
            ->groupBy('application_date')
            ->pluck('total', 'application_date');

        $chartLabels = collect(range(29, 0))
            ->map(fn (int $daysAgo) => Carbon::today()->subDays($daysAgo)->format('d M'))
            ->values();
        $chartValues = collect(range(29, 0))
            ->map(fn (int $daysAgo) => (int) $applicationCounts->get(
                Carbon::today()->subDays($daysAgo)->toDateString(),
                0,
            ))
            ->values();
        $hasChartData = $chartValues->sum() > 0;

        $pendingSubscriptions = Subscription::query()->where('status', 'pending')->count();
        $statistics = [
            [
                'label' => 'Lowongan terbit',
                'count' => JobListing::query()->where('type', 'lowongan')->where('status', 'terbit')->count(),
                'url' => route('admin.jobs.index', ['type' => 'lowongan', 'status' => 'terbit']),
            ],
            [
                'label' => 'Magang terbit',
                'count' => JobListing::query()->where('type', 'magang')->where('status', 'terbit')->count(),
                'url' => route('admin.jobs.index', ['type' => 'magang', 'status' => 'terbit']),
            ],
            [
                'label' => 'Pelatihan terbit',
                'count' => Training::query()->where('status', 'terbit')->count(),
                'url' => route('admin.trainings.index', ['status' => 'terbit']),
            ],
            [
                'label' => 'Pelamar diproses',
                'count' => Application::query()->where('status', 'Diproses')->count(),
                'url' => route('admin.applications.index', ['status' => 'Diproses']),
            ],
            [
                'label' => 'Total pengguna',
                'count' => User::query()->where('role', 'pengguna')->count(),
                'url' => route('admin.users.index'),
            ],
            [
                'label' => 'Langganan menunggu verifikasi',
                'count' => $pendingSubscriptions,
                'url' => route('admin.subscriptions.index', ['status' => 'pending']),
            ],
        ];

        $applicantsInPeriod = (int) $chartValues->sum();

        return view('admin.dashboard', compact(
            'statistics',
            'latestApplications',
            'chartLabels',
            'chartValues',
            'hasChartData',
            'pendingSubscriptions',
            'applicantsInPeriod',
        ));
    }
}
