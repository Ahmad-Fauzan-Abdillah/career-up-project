<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Training;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
        ]);
        $keyword = trim($validated['q']);

        $jobs = JobListing::terbuka()
            ->lowongan()
            ->search($keyword)
            ->latest()
            ->take(6)
            ->get();
        $internships = JobListing::terbuka()
            ->magang()
            ->search($keyword)
            ->latest()
            ->take(6)
            ->get();
        $trainings = Training::akanDatang()
            ->where(fn (Builder $query) => $query->where('title', 'like', '%'.$keyword.'%')
                ->orWhere('description', 'like', '%'.$keyword.'%')
                ->orWhere('mentor_name', 'like', '%'.$keyword.'%'))
            ->withCount('enrollments')
            ->orderBy('schedule_date')
            ->take(6)
            ->get();

        return view('search.index', compact('keyword', 'jobs', 'internships', 'trainings'));
    }
}
