<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Application;
use App\Models\JobListing;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Application::class);

        $jobs = JobListing::query()->orderBy('title')->get(['id', 'title', 'type']);
        $keyword = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $statusOptions = [
            'Diproses' => 'Diproses',
            'Diterima' => 'Diterima',
            'Ditolak' => 'Ditolak',
            'Dibatalkan' => 'Dibatalkan',
        ];
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) && array_key_exists($requestedStatus, $statusOptions)
            ? $requestedStatus
            : null;
        $typeOptions = ['lowongan' => 'Lowongan', 'magang' => 'Magang'];
        $requestedType = $request->query('type');
        $type = is_string($requestedType) && array_key_exists($requestedType, $typeOptions)
            ? $requestedType
            : null;
        $requestedJobListingId = $request->filled('job_listing_id') ? $request->integer('job_listing_id') : null;
        $jobListingId = $requestedJobListingId !== null && $jobs->contains(
            fn ($job) => $job->id === $requestedJobListingId,
        ) ? $requestedJobListingId : null;
        $sortOptions = ['newest' => 'Terbaru', 'oldest' => 'Terlama'];
        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortOptions)
            ? $requestedSort
            : 'newest';
        $normalizeDate = static function (mixed $value): ?string {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
                return null;
            }

            [$year, $month, $day] = array_map('intval', explode('-', $value));

            return checkdate($month, $day, $year) ? $value : null;
        };
        $dateFrom = $normalizeDate($request->query('date_from'));
        $dateTo = $normalizeDate($request->query('date_to'));

        $applications = Application::query()
            ->with(['user', 'jobListing'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($jobListingId !== null, fn ($query) => $query->where('job_listing_id', $jobListingId))
            ->when($type !== null, fn ($query) => $query->whereHas('jobListing', fn ($job) => $job->where('type', $type)))
            ->when($dateFrom !== null, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== null, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('full_name', 'like', '%'.$keyword.'%')
                        ->orWhere('email', 'like', '%'.$keyword.'%')
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', '%'.$keyword.'%')
                            ->orWhere('email', 'like', '%'.$keyword.'%'));
                });
            })
            ->when($sort === 'oldest', fn ($query) => $query->oldest(), fn ($query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        $filterChips = [];
        if ($keyword !== '') {
            $filterChips[] = ['key' => 'q', 'label' => 'Pencarian: '.$keyword];
        }
        if ($jobListingId !== null && ($job = $jobs->firstWhere('id', $jobListingId))) {
            $filterChips[] = ['key' => 'job_listing_id', 'label' => ucfirst($job->type).': '.$job->title];
        }
        if ($status !== null) {
            $filterChips[] = ['key' => 'status', 'label' => 'Status: '.$statusOptions[$status]];
        }
        if ($sort !== 'newest') {
            $filterChips[] = ['key' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }
        if ($type !== null) {
            $filterChips[] = ['key' => 'type', 'label' => 'Tipe: '.$typeOptions[$type]];
        }
        if ($dateFrom !== null) {
            $filterChips[] = ['key' => 'date_from', 'label' => 'Dari: '.$dateFrom];
        }
        if ($dateTo !== null) {
            $filterChips[] = ['key' => 'date_to', 'label' => 'Sampai: '.$dateTo];
        }

        return view('admin.applications.index', compact(
            'applications',
            'jobs',
            'statusOptions',
            'status',
            'typeOptions',
            'type',
            'jobListingId',
            'sortOptions',
            'sort',
            'dateFrom',
            'dateTo',
            'filterChips',
        ));
    }

    public function show(Application $application): View
    {
        Gate::authorize('view', $application);
        $application->load(['user.skills', 'user.educations', 'user.experiences', 'jobListing']);

        return view('admin.applications.show', compact('application'));
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): RedirectResponse
    {
        if (! $application->canChangeStatus()) {
            return back()->with('error', 'Lamaran ini dibatalkan oleh pelamar dan tidak dapat diubah.');
        }

        Gate::authorize('updateStatus', $application);
        $attributes = $request->validated();
        $updated = DB::transaction(function () use ($application, $attributes): bool {
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! $lockedApplication->canChangeStatus()) {
                return false;
            }

            Gate::authorize('updateStatus', $lockedApplication);
            $lockedApplication->update($attributes);

            return true;
        });

        if (! $updated) {
            return back()->with('error', 'Lamaran ini dibatalkan oleh pelamar dan tidak dapat diubah.');
        }

        return back()->with('status', 'Status lamaran berhasil diperbarui.');
    }

    public function downloadCv(Application $application): StreamedResponse
    {
        Gate::authorize('view', $application);
        abort_unless(Storage::disk('local')->exists($application->cv_path), 404, 'Berkas CV tidak ditemukan.');

        return Storage::disk('local')->download($application->cv_path);
    }
}
