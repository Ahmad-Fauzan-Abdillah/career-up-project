<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobListingController extends Controller
{
    private const SALARY_THRESHOLDS = [
        3000000 => '≥ Rp3 jt',
        5000000 => '≥ Rp5 jt',
        8000000 => '≥ Rp8 jt',
        10000000 => '≥ Rp10 jt',
        15000000 => '≥ Rp15 jt',
    ];

    private const DEADLINE_OPTIONS = [
        7 => '≤ 7 hari',
        14 => '≤ 14 hari',
        30 => '≤ 30 hari',
    ];

    private const POSTED_OPTIONS = [
        '24h' => '24 jam terakhir',
        '7d' => '7 hari terakhir',
        '30d' => '30 hari terakhir',
    ];

    /**
     * Display a listing of lowongan.
     */
    public function indexLowongan(Request $request): View
    {
        return $this->indexByType($request, 'lowongan', 'Lowongan Kerja', 'Lowongan', 10);
    }

    /**
     * Display a listing of magang.
     */
    public function indexMagang(Request $request): View
    {
        return $this->indexByType($request, 'magang', 'Program Magang', 'Magang', 9);
    }

    /**
     * Display detail of a lowongan.
     */
    public function showLowongan(JobListing $job): View
    {
        abort_unless($job->type === 'lowongan' && in_array($job->status, ['terbit', 'ditutup'], true), 404);

        return $this->showDetail($job);
    }

    /**
     * Display detail of a magang.
     */
    public function showMagang(JobListing $job): View
    {
        abort_unless($job->type === 'magang' && in_array($job->status, ['terbit', 'ditutup'], true), 404);

        return $this->showDetail($job);
    }

    private function indexByType(Request $request, string $type, string $title, string $heading, int $perPage): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'work_system' => ['nullable', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:100'],
            'duration' => ['nullable', 'string', 'max:100'],
            'min_salary' => ['nullable', 'integer', Rule::in(array_keys(self::SALARY_THRESHOLDS))],
            'deadline_within' => ['nullable', 'integer', Rule::in(array_keys(self::DEADLINE_OPTIONS))],
            'posted_within' => ['nullable', 'string', Rule::in(array_keys(self::POSTED_OPTIONS))],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'deadline', 'salary_desc'])],
        ]);

        $baseOpen = JobListing::terbuka()->where('type', $type);
        $hasOpenData = (clone $baseOpen)->exists();

        $locationOptions = $hasOpenData ? $this->distinctColumnValues($baseOpen, 'location') : [];
        $workSystemOptions = $hasOpenData ? $this->distinctColumnValues($baseOpen, 'work_system') : [];
        $departmentOptions = $hasOpenData ? $this->distinctColumnValues($baseOpen, 'department') : [];
        $durationOptions = ($hasOpenData && $type === 'magang') ? $this->distinctColumnValues($baseOpen, 'duration') : [];
        $hasSalaryData = $hasOpenData && (clone $baseOpen)
            ->where(fn (Builder $q) => $q->whereNotNull('salary_min')->orWhereNotNull('salary_max'))
            ->exists();

        $keyword = $this->cleanString($validated['q'] ?? null);
        $location = $this->cleanString($validated['location'] ?? null);
        $workSystem = $this->cleanString($validated['work_system'] ?? null);
        $department = $this->cleanString($validated['department'] ?? null);
        $duration = $type === 'magang' ? $this->cleanString($validated['duration'] ?? null) : null;
        $minSalary = isset($validated['min_salary']) ? (int) $validated['min_salary'] : null;
        $deadlineWithin = isset($validated['deadline_within']) ? (int) $validated['deadline_within'] : null;
        $postedWithin = $validated['posted_within'] ?? null;
        $featuredOnly = filter_var($validated['featured'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $sort = $validated['sort'] ?? 'latest';

        if (! $hasSalaryData && $sort === 'salary_desc') {
            $sort = 'latest';
        }

        $query = (clone $baseOpen)->search($keyword);

        if ($location !== null) {
            $query->where('location', 'like', '%'.$location.'%');
        }
        if ($workSystem !== null) {
            $query->where('work_system', $workSystem);
        }
        if ($department !== null) {
            $query->where('department', $department);
        }
        if ($duration !== null) {
            $query->where('duration', $duration);
        }
        if ($minSalary !== null && $hasSalaryData) {
            $query->where(function (Builder $q) use ($minSalary): void {
                $q->where('salary_max', '>=', $minSalary)
                    ->orWhere(fn (Builder $sub) => $sub->whereNull('salary_max')->where('salary_min', '>=', $minSalary));
            });
        }
        if ($deadlineWithin !== null) {
            $query->whereNotNull('deadline')
                ->whereDate('deadline', '>=', today())
                ->whereDate('deadline', '<=', today()->addDays($deadlineWithin));
        }
        if ($postedWithin !== null) {
            $since = match ($postedWithin) {
                '24h' => now()->subDay(),
                '7d' => now()->subDays(7),
                '30d' => now()->subDays(30),
            };
            $query->where('created_at', '>=', $since);
        }
        if ($featuredOnly) {
            $query->where('is_featured', true);
        }

        match ($sort) {
            'deadline' => $query->orderByRaw('deadline IS NULL')->orderBy('deadline')->orderByDesc('created_at'),
            'salary_desc' => $query->orderByRaw('COALESCE(salary_max, salary_min) IS NULL')
                ->orderByRaw('COALESCE(salary_max, salary_min) DESC')
                ->orderByDesc('created_at'),
            default => $query->latest(),
        };

        $jobs = $query->paginate($perPage)->withQueryString();

        $salaryOptions = $hasSalaryData ? self::SALARY_THRESHOLDS : [];
        $sortOptions = [
            'latest' => 'Terbaru',
            'deadline' => 'Deadline terdekat',
        ];
        if ($hasSalaryData) {
            $sortOptions['salary_desc'] = $type === 'magang' ? 'Uang saku tertinggi' : 'Gaji tertinggi';
        }

        $activeFilters = $this->buildActiveFilters(
            $type,
            $keyword,
            $location,
            $workSystem,
            $department,
            $duration,
            $minSalary,
            $deadlineWithin,
            $postedWithin,
            $featuredOnly,
            $sort,
            $sortOptions,
        );

        return view('jobs.index', [
            'title' => $title,
            'heading' => $heading,
            'type' => $type,
            'jobs' => $jobs,
            'hasOpenData' => $hasOpenData,
            'keyword' => $keyword,
            'location' => $location,
            'workSystem' => $workSystem,
            'department' => $department,
            'duration' => $duration,
            'minSalary' => $minSalary,
            'deadlineWithin' => $deadlineWithin,
            'postedWithin' => $postedWithin,
            'featuredOnly' => $featuredOnly,
            'sort' => $sort,
            'locationOptions' => $locationOptions,
            'workSystemOptions' => $workSystemOptions,
            'departmentOptions' => $departmentOptions,
            'durationOptions' => $durationOptions,
            'salaryOptions' => $salaryOptions,
            'deadlineOptions' => self::DEADLINE_OPTIONS,
            'postedOptions' => self::POSTED_OPTIONS,
            'sortOptions' => $sortOptions,
            'activeFilters' => $activeFilters,
        ]);
    }

    private function showDetail(JobListing $job): View
    {
        $application = Auth::check()
            ? $job->applications()->where('user_id', Auth::id())->first()
            : null;
        $relatedJobs = JobListing::terbuka()
            ->where('type', $job->type)
            ->whereKeyNot($job->getKey())
            ->latest()
            ->take(3)
            ->get();

        return view('jobs.show', compact('job', 'application', 'relatedJobs'));
    }

    /**
     * @return list<string>
     */
    private function distinctColumnValues(Builder $baseQuery, string $column): array
    {
        return (clone $baseQuery)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn (string $value) => $value !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $sortOptions
     * @return list<array{param: string, label: string}>
     */
    private function buildActiveFilters(
        string $type,
        ?string $keyword,
        ?string $location,
        ?string $workSystem,
        ?string $department,
        ?string $duration,
        ?int $minSalary,
        ?int $deadlineWithin,
        ?string $postedWithin,
        bool $featuredOnly,
        string $sort,
        array $sortOptions,
    ): array {
        $chips = [];

        if ($keyword !== null) {
            $chips[] = ['param' => 'q', 'label' => "Pencarian: '{$keyword}'"];
        }
        if ($location !== null) {
            $chips[] = ['param' => 'location', 'label' => "Lokasi: {$location}"];
        }
        if ($workSystem !== null) {
            $chips[] = ['param' => 'work_system', 'label' => "Sistem kerja: {$workSystem}"];
        }
        if ($department !== null) {
            $chips[] = ['param' => 'department', 'label' => "Bidang: {$department}"];
        }
        if ($duration !== null) {
            $chips[] = ['param' => 'duration', 'label' => "Durasi: {$duration}"];
        }
        if ($minSalary !== null && isset(self::SALARY_THRESHOLDS[$minSalary])) {
            $prefix = $type === 'magang' ? 'Uang saku' : 'Gaji';
            $chips[] = ['param' => 'min_salary', 'label' => "{$prefix}: ".self::SALARY_THRESHOLDS[$minSalary]];
        }
        if ($deadlineWithin !== null && isset(self::DEADLINE_OPTIONS[$deadlineWithin])) {
            $chips[] = ['param' => 'deadline_within', 'label' => 'Batas lamaran: '.self::DEADLINE_OPTIONS[$deadlineWithin]];
        }
        if ($postedWithin !== null && isset(self::POSTED_OPTIONS[$postedWithin])) {
            $chips[] = ['param' => 'posted_within', 'label' => 'Diposting: '.self::POSTED_OPTIONS[$postedWithin]];
        }
        if ($featuredOnly) {
            $chips[] = ['param' => 'featured', 'label' => 'Peluang pilihan saja'];
        }
        if ($sort !== 'latest' && isset($sortOptions[$sort])) {
            $chips[] = ['param' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }

        return $chips;
    }

    private function cleanString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
