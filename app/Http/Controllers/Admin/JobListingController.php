<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveJobListingRequest;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class JobListingController extends Controller
{
    public function index(Request $request, string $type): View
    {
        Gate::authorize('viewAny', JobListing::class);
        $type = $request->query('type', $type);
        $this->ensureType($type);
        $keyword = is_string($request->query('q')) ? $request->query('q') : null;

        $getFilterOptions = static function (string $column) use ($type): array {
            $values = JobListing::query()
                ->where('type', $type)
                ->whereNotNull($column)
                ->where($column, '<>', '')
                ->distinct()
                ->orderBy($column)
                ->pluck($column)
                ->all();

            return array_combine($values, $values) ?: [];
        };
        $workSystemOptions = $getFilterOptions('work_system');
        $locationOptions = $getFilterOptions('location');
        $departmentOptions = $getFilterOptions('department');
        $durationOptions = $type === 'magang' ? $getFilterOptions('duration') : [];

        $workSystem = $request->query('work_system');
        $workSystem = is_string($workSystem) && in_array($workSystem, array_values($workSystemOptions), true) ? $workSystem : null;
        $location = $request->query('location');
        $location = is_string($location) && in_array($location, array_values($locationOptions), true) ? $location : null;
        $department = $request->query('department');
        $department = is_string($department) && in_array($department, array_values($departmentOptions), true) ? $department : null;
        $duration = $request->query('duration');
        $duration = is_string($duration) && in_array($duration, array_values($durationOptions), true) ? $duration : null;
        $statusOptions = ['draft' => 'Draft', 'terbit' => 'Terbit', 'ditutup' => 'Ditutup'];
        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, $statusOptions) ? $status : null;
        $sortOptions = [
            'newest' => 'Terbaru',
            'title' => 'Judul A-Z',
            'deadline' => 'Batas lamaran terdekat',
            'applications' => 'Pelamar terbanyak',
        ];
        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortOptions) ? $requestedSort : 'newest';
        $featuredOnly = $request->query('featured') === '1';
        $includeExpired = $request->query('include_expired') === '1';

        $jobs = JobListing::query()
            ->where('type', $type)
            ->search($keyword)
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($workSystem !== null, fn ($query) => $query->where('work_system', $workSystem))
            ->when($location !== null, fn ($query) => $query->where('location', $location))
            ->when($department !== null, fn ($query) => $query->where('department', $department))
            ->when($duration !== null, fn ($query) => $query->where('duration', $duration))
            ->when($featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->when(
                ! $includeExpired,
                fn ($query) => $query->where(fn ($query) => $query
                    ->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', today())),
            )
            ->withCount('applications')
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'title', fn ($query) => $query->orderBy('title'))
            ->when($sort === 'deadline', fn ($query) => $query->orderBy('deadline'))
            ->when($sort === 'applications', fn ($query) => $query->orderByDesc('applications_count'))
            ->paginate(15)
            ->withQueryString();

        $filterChips = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $filterChips[] = ['key' => 'q', 'label' => 'Pencarian: '.$keyword];
        }
        if ($status !== null) {
            $filterChips[] = ['key' => 'status', 'label' => 'Status: '.$statusOptions[$status]];
        }
        foreach ([
            'work_system' => ['value' => $workSystem, 'label' => 'Sistem kerja'],
            'location' => ['value' => $location, 'label' => 'Lokasi'],
            'department' => ['value' => $department, 'label' => 'Bidang'],
            'duration' => ['value' => $duration, 'label' => 'Durasi'],
        ] as $key => $filter) {
            if ($filter['value'] !== null) {
                $filterChips[] = ['key' => $key, 'label' => $filter['label'].': '.$filter['value']];
            }
        }
        if ($sort !== 'newest') {
            $filterChips[] = ['key' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }
        if ($featuredOnly) {
            $filterChips[] = ['key' => 'featured', 'label' => 'Peluang pilihan saja'];
        }
        if ($includeExpired) {
            $filterChips[] = ['key' => 'include_expired', 'label' => 'Batas lamaran lewat: Ditampilkan'];
        }

        return view('admin.jobs.index', compact(
            'jobs',
            'type',
            'statusOptions',
            'status',
            'workSystemOptions',
            'workSystem',
            'locationOptions',
            'location',
            'departmentOptions',
            'department',
            'durationOptions',
            'duration',
            'sortOptions',
            'sort',
            'featuredOnly',
            'includeExpired',
            'filterChips',
        ));
    }

    public function create(string $type): View
    {
        Gate::authorize('create', JobListing::class);
        $this->ensureType($type);

        return view('admin.jobs.form', ['job' => new JobListing(), 'type' => $type]);
    }

    public function store(SaveJobListingRequest $request, string $type): RedirectResponse
    {
        $this->ensureType($type);
        $attributes = $request->validated();
        unset($attributes['company_logo']);

        if ($request->hasFile('company_logo')) {
            $attributes['company_logo'] = $this->storeLogo($request);
        }

        JobListing::create($attributes + [
            'type' => $type,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.jobs.index', ['type' => $type])
            ->with('status', ucfirst($type).' disimpan.');
    }

    public function edit(string $type, JobListing $job): View
    {
        Gate::authorize('update', $job);
        $this->ensureMatchingType($job, $type);

        return view('admin.jobs.form', compact('job', 'type'));
    }

    public function update(SaveJobListingRequest $request, string $type, JobListing $job): RedirectResponse
    {
        Gate::authorize('update', $job);
        $this->ensureMatchingType($job, $type);
        $attributes = $request->validated();
        unset($attributes['company_logo']);

        $oldLogo = $job->company_logo;
        if ($request->hasFile('company_logo')) {
            $attributes['company_logo'] = $this->storeLogo($request);
        }

        $job->update($attributes + ['type' => $type]);

        if (isset($attributes['company_logo']) && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()->route('admin.jobs.index', ['type' => $type])
            ->with('status', ucfirst($type).' disimpan.');
    }

    public function publish(string $type, JobListing $job): RedirectResponse
    {
        Gate::authorize('publish', $job);
        $this->ensureMatchingType($job, $type);
        $job->update(['status' => 'terbit']);

        return back()->with('status', 'Lowongan berhasil diterbitkan.');
    }

    public function close(string $type, JobListing $job): RedirectResponse
    {
        Gate::authorize('close', $job);
        $this->ensureMatchingType($job, $type);
        $job->update(['status' => 'ditutup']);

        return back()->with('status', 'Lowongan berhasil ditutup.');
    }

    public function destroy(string $type, JobListing $job): RedirectResponse
    {
        Gate::authorize('delete', $job);
        $this->ensureMatchingType($job, $type);

        if ($job->applications()->exists()) {
            return back()->with('error', 'Lowongan memiliki pelamar. Tutup lowongan, jangan hapus.');
        }

        $job->delete();

        return redirect()->route('admin.jobs.index', ['type' => $type])
            ->with('status', 'Lowongan berhasil dihapus.');
    }

    private function storeLogo(SaveJobListingRequest $request): string
    {
        $path = $request->file('company_logo')->store('job-logos', 'public');

        if (! $path) {
            throw new RuntimeException('Logo perusahaan gagal disimpan. Silakan coba kembali.');
        }

        return $path;
    }

    private function ensureType(string $type): void
    {
        abort_unless(in_array($type, ['lowongan', 'magang'], true), 404);
    }

    private function ensureMatchingType(JobListing $job, string $type): void
    {
        $this->ensureType($type);
        abort_unless($job->type === $type, 404);
    }
}
