<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Show the landing page for guests or redirect authenticated users.
     */
    public function index(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->route('beranda');
        }

        $featuredJobs = JobListing::terbuka()->featured()->latest()->take(3)->get();
        $internships = JobListing::terbuka()->magang()->latest()->take(3)->get();
        $featuredTrainings = Training::akanDatang()
            ->withCount('enrollments')
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->take(3)
            ->get();
        $statistics = Cache::remember('landing.statistics.v1', now()->addSeconds(60), function () {
            return collect([
                'Lowongan tersedia' => JobListing::terbuka()->lowongan()->count(),
                'Program magang' => JobListing::terbuka()->magang()->count(),
                'Pelatihan' => Training::akanDatang()->count(),
            ])->filter(static fn (int $count): bool => $count > 0);
        });

        return view('landing', compact('featuredJobs', 'internships', 'featuredTrainings', 'statistics'));
    }
}
