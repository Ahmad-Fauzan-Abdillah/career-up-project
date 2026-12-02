<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveTrainingRequest;
use App\Models\Training;
use App\Models\TrainingEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TrainingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Training::class);
        $keyword = is_string($request->query('q')) ? $request->query('q') : null;

        $mentorOptions = Training::query()
            ->whereNotNull('mentor_name')
            ->where('mentor_name', '<>', '')
            ->distinct()
            ->orderBy('mentor_name')
            ->pluck('mentor_name', 'mentor_name')
            ->all();
        $mentor = $request->query('mentor');
        $mentor = is_string($mentor) && array_key_exists($mentor, $mentorOptions) ? $mentor : null;

        $statusOptions = ['draft' => 'Draft', 'terbit' => 'Terbit'];
        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, $statusOptions) ? $status : null;
        $categoryOptions = ['Gratis' => 'Gratis', 'Premium' => 'Premium'];
        $category = $request->query('category');
        $category = is_string($category) && array_key_exists($category, $categoryOptions) ? $category : null;
        $timeOptions = ['upcoming' => 'Akan datang', 'completed' => 'Selesai', 'all' => 'Semua'];
        $time = $request->query('time', 'all');
        $time = is_string($time) && array_key_exists($time, $timeOptions) ? $time : 'all';
        $sortOptions = [
            'nearest' => 'Terdekat',
            'created' => 'Terbaru dibuat',
            'title' => 'Judul A-Z',
            'participants' => 'Peserta terbanyak',
        ];
        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortOptions) ? $requestedSort : 'nearest';
        $today = today()->toDateString();
        $currentTime = now()->format('H:i:s');

        $trainings = Training::query()
            ->when($keyword !== null && $keyword !== '', fn ($query) => $query->where('title', 'like', '%'.$keyword.'%'))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->when($mentor !== null, fn ($query) => $query->where('mentor_name', $mentor))
            ->when($time === 'upcoming', fn ($query) => $query->where(fn ($query) => $query
                ->whereDate('schedule_date', '>', $today)
                ->orWhere(fn ($query) => $query->whereDate('schedule_date', $today)
                    ->where(fn ($query) => $query->whereNull('end_time')->orWhereTime('end_time', '>=', $currentTime)))))
            ->when($time === 'completed', fn ($query) => $query->where(fn ($query) => $query
                ->whereDate('schedule_date', '<', $today)
                ->orWhere(fn ($query) => $query->whereDate('schedule_date', $today)
                    ->whereNotNull('end_time')
                    ->whereTime('end_time', '<', $currentTime))))
            ->withCount('enrollments')
            ->when($sort === 'nearest', fn ($query) => $query->orderBy('schedule_date')->orderBy('start_time'))
            ->when($sort === 'created', fn ($query) => $query->latest())
            ->when($sort === 'title', fn ($query) => $query->orderBy('title'))
            ->when($sort === 'participants', fn ($query) => $query->orderByDesc('enrollments_count'))
            ->paginate(15)
            ->withQueryString();

        $filterChips = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $filterChips[] = ['key' => 'q', 'label' => 'Pencarian: '.$keyword];
        }
        if ($status !== null) {
            $filterChips[] = ['key' => 'status', 'label' => 'Status: '.$statusOptions[$status]];
        }
        if ($category !== null) {
            $filterChips[] = ['key' => 'category', 'label' => 'Kategori: '.$categoryOptions[$category]];
        }
        if ($time !== 'all') {
            $filterChips[] = ['key' => 'time', 'label' => 'Waktu: '.$timeOptions[$time]];
        }
        if ($sort !== 'nearest') {
            $filterChips[] = ['key' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }
        if ($mentor !== null) {
            $filterChips[] = ['key' => 'mentor', 'label' => 'Mentor: '.$mentor];
        }

        return view('admin.trainings.index', compact(
            'trainings',
            'statusOptions',
            'status',
            'categoryOptions',
            'category',
            'timeOptions',
            'time',
            'sortOptions',
            'sort',
            'mentorOptions',
            'mentor',
            'filterChips',
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Training::class);

        return view('admin.trainings.form', ['training' => new Training]);
    }

    public function store(SaveTrainingRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        unset($attributes['thumbnail'], $attributes['mentor_avatar']);

        if ($request->hasFile('thumbnail')) {
            $attributes['thumbnail'] = $this->storeImage($request, 'thumbnail', 'training-thumbnails');
        }
        if ($request->hasFile('mentor_avatar')) {
            $attributes['mentor_avatar'] = $this->storeImage($request, 'mentor_avatar', 'mentor-avatars');
        }

        Training::create($attributes);

        return redirect()->route('admin.trainings.index')->with('status', 'Pelatihan disimpan.');
    }

    public function edit(Training $training): View
    {
        Gate::authorize('update', $training);

        return view('admin.trainings.form', compact('training'));
    }

    public function update(SaveTrainingRequest $request, Training $training): RedirectResponse
    {
        Gate::authorize('update', $training);
        $attributes = $request->validated();
        unset($attributes['thumbnail'], $attributes['mentor_avatar']);
        $oldThumbnail = $training->thumbnail;
        $oldMentorAvatar = $training->mentor_avatar;

        if ($request->hasFile('thumbnail')) {
            $attributes['thumbnail'] = $this->storeImage($request, 'thumbnail', 'training-thumbnails');
        }
        if ($request->hasFile('mentor_avatar')) {
            $attributes['mentor_avatar'] = $this->storeImage($request, 'mentor_avatar', 'mentor-avatars');
        }

        $training->update($attributes);

        if (isset($attributes['thumbnail']) && $oldThumbnail) {
            Storage::disk('public')->delete($oldThumbnail);
        }
        if (isset($attributes['mentor_avatar']) && $oldMentorAvatar) {
            Storage::disk('public')->delete($oldMentorAvatar);
        }

        return redirect()->route('admin.trainings.index')->with('status', 'Pelatihan disimpan.');
    }

    public function destroy(Training $training): RedirectResponse
    {
        Gate::authorize('delete', $training);
        $training->delete();

        return redirect()->route('admin.trainings.index')->with('status', 'Pelatihan berhasil dihapus.');
    }

    public function participants(Training $training): View
    {
        Gate::authorize('viewParticipants', $training);
        $participants = $training->enrollments()->with('user')->latest()->paginate(20);
        $trainingFinished = $training->isFinished();
        $publishableCount = $training->enrollments()
            ->whereNotNull('attended_at')
            ->whereNull('certificate_issued_at')
            ->count();
        $markableCount = $training->enrollments()
            ->whereNull('attended_at')
            ->whereNull('certificate_issued_at')
            ->count();

        return view('admin.trainings.participants', compact('training', 'participants', 'trainingFinished', 'publishableCount', 'markableCount'));
    }

    public function markAttendance(Training $training, TrainingEnrollment $enrollment): RedirectResponse
    {
        Gate::authorize('viewParticipants', $training);
        abort_unless($enrollment->training_id === $training->id, 404);
        Gate::authorize('markAttendance', $enrollment);

        if (! $training->isFinished()) {
            return back()->with('error', 'Kehadiran hanya dapat ditandai setelah pelatihan selesai.');
        }

        if ($enrollment->isCertificateIssued()) {
            return back()->with('error', 'Kehadiran peserta dengan sertifikat terbit tidak dapat diubah.');
        }

        DB::transaction(function () use ($training, $enrollment): void {
            $lockedTraining = Training::query()->lockForUpdate()->findOrFail($training->id);
            $lockedEnrollment = TrainingEnrollment::query()
                ->where('training_id', $training->id)
                ->lockForUpdate()
                ->findOrFail($enrollment->id);
            Gate::authorize('markAttendance', $lockedEnrollment);
            abort_unless($lockedTraining->isFinished(), 409, 'Pelatihan belum selesai.');
            abort_if($lockedEnrollment->isCertificateIssued(), 409, 'Sertifikat peserta sudah terbit.');

            if (! $lockedEnrollment->attended_at) {
                $lockedEnrollment->forceFill(['attended_at' => now()])->save();
            }
        });

        return back()->with('status', 'Kehadiran peserta berhasil ditandai.');
    }

    public function markSelectedAttendance(Request $request, Training $training): RedirectResponse
    {
        Gate::authorize('viewParticipants', $training);
        $validated = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('training_enrollments', 'id')->where('training_id', $training->id),
            ],
        ], [
            'enrollment_ids.required' => 'Pilih setidaknya satu peserta.',
            'enrollment_ids.min' => 'Pilih setidaknya satu peserta.',
            'enrollment_ids.*.exists' => 'Peserta yang dipilih tidak sesuai dengan pelatihan ini.',
        ]);

        if (! $training->isFinished()) {
            return back()->with('error', 'Kehadiran hanya dapat ditandai setelah pelatihan selesai.');
        }

        $markedCount = DB::transaction(function () use ($training, $validated): int {
            $lockedTraining = Training::query()->lockForUpdate()->findOrFail($training->id);
            abort_unless($lockedTraining->isFinished(), 409, 'Pelatihan belum selesai.');

            $enrollments = TrainingEnrollment::query()
                ->where('training_id', $training->id)
                ->whereIn('id', $validated['enrollment_ids'])
                ->whereNull('attended_at')
                ->whereNull('certificate_issued_at')
                ->lockForUpdate()
                ->get();

            foreach ($enrollments as $enrollment) {
                Gate::authorize('markAttendance', $enrollment);
                $enrollment->forceFill(['attended_at' => now()])->save();
            }

            return $enrollments->count();
        });

        if ($markedCount === 0) {
            return back()->with('error', 'Tidak ada peserta terpilih yang dapat ditandai hadir.');
        }

        return back()->with('status', "{$markedCount} peserta berhasil ditandai hadir.");
    }

    public function issueCertificate(Training $training, TrainingEnrollment $enrollment): RedirectResponse
    {
        Gate::authorize('viewParticipants', $training);
        abort_unless($enrollment->training_id === $training->id, 404);
        Gate::authorize('issueCertificate', $enrollment);

        if (! $training->isFinished()) {
            return back()->with('error', 'Sertifikat hanya dapat diterbitkan setelah pelatihan selesai.');
        }

        if (! $enrollment->attended_at) {
            return back()->with('error', 'Sertifikat hanya dapat diterbitkan untuk peserta yang hadir.');
        }

        if ($enrollment->isCertificateIssued()) {
            return back()->with('error', 'Sertifikat peserta ini sudah diterbitkan.');
        }

        DB::transaction(function () use ($training, $enrollment): void {
            $lockedTraining = Training::query()->lockForUpdate()->findOrFail($training->id);
            $lockedEnrollment = TrainingEnrollment::query()
                ->with('user')
                ->where('training_id', $training->id)
                ->lockForUpdate()
                ->findOrFail($enrollment->id);
            Gate::authorize('issueCertificate', $lockedEnrollment);
            abort_unless($lockedTraining->isFinished(), 409, 'Pelatihan belum selesai.');
            abort_unless($lockedEnrollment->attended_at, 409, 'Peserta belum ditandai hadir.');
            abort_if($lockedEnrollment->isCertificateIssued(), 409, 'Sertifikat peserta sudah terbit.');

            $issuedAt = now();
            $sequence = $this->nextCertificateSequence($lockedTraining, $issuedAt->year);
            $this->publishCertificate($lockedTraining, $lockedEnrollment, $sequence, $issuedAt);
        });

        return back()->with('status', 'Sertifikat berhasil diterbitkan.');
    }

    public function issueCertificatesForAttendees(Training $training): RedirectResponse
    {
        Gate::authorize('viewParticipants', $training);

        if (! $training->isFinished()) {
            return back()->with('error', 'Sertifikat hanya dapat diterbitkan setelah pelatihan selesai.');
        }

        $issuedCount = DB::transaction(function () use ($training): int {
            $lockedTraining = Training::query()->lockForUpdate()->findOrFail($training->id);
            abort_unless($lockedTraining->isFinished(), 409, 'Pelatihan belum selesai.');
            $enrollments = TrainingEnrollment::query()
                ->with('user')
                ->where('training_id', $training->id)
                ->whereNotNull('attended_at')
                ->whereNull('certificate_issued_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($enrollments->isEmpty()) {
                return 0;
            }

            foreach ($enrollments as $enrollment) {
                Gate::authorize('issueCertificate', $enrollment);
            }

            $issuedAt = now();
            $sequence = $this->nextCertificateSequence($lockedTraining, $issuedAt->year);
            foreach ($enrollments as $enrollment) {
                abort_if($sequence > 9999, 409, 'Nomor sertifikat untuk pelatihan ini sudah mencapai batas.');
                $this->publishCertificate($lockedTraining, $enrollment, $sequence++, $issuedAt);
            }

            return $enrollments->count();
        });

        if ($issuedCount === 0) {
            return back()->with('error', 'Belum ada peserta hadir yang menunggu sertifikat.');
        }

        return back()->with('status', "Sertifikat berhasil diterbitkan untuk {$issuedCount} peserta.");
    }

    private function storeImage(SaveTrainingRequest $request, string $field, string $directory): string
    {
        $path = $request->file($field)->store($directory, 'public');

        if (! $path) {
            throw new RuntimeException('Gambar pelatihan gagal disimpan. Silakan coba kembali.');
        }

        return $path;
    }

    private function nextCertificateSequence(Training $training, int $year): int
    {
        $prefix = 'CU/'.$year.'/'.$training->id.'/';
        $lastNumber = TrainingEnrollment::query()
            ->where('training_id', $training->id)
            ->where('certificate_number', 'like', $prefix.'%')
            ->orderByDesc('certificate_number')
            ->value('certificate_number');

        $sequence = $lastNumber === null ? 1 : (int) Str::afterLast($lastNumber, '/') + 1;
        abort_if($sequence > 9999, 409, 'Nomor sertifikat untuk pelatihan ini sudah mencapai batas.');

        return $sequence;
    }

    private function publishCertificate(Training $training, TrainingEnrollment $enrollment, int $sequence, Carbon $issuedAt): void
    {
        $enrollment->forceFill([
            'certificate_issued' => true,
            'certificate_number' => 'CU/'.$issuedAt->format('Y').'/'.$training->id.'/'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'certificate_code' => Str::random(12),
            'certificate_issued_at' => $issuedAt,
        ])->save();

        if ($enrollment->user->is_notification_active) {
            $enrollment->user->userNotifications()->create([
                'title' => 'Sertifikat pelatihan diterbitkan',
                'message' => 'Sertifikat '.$training->title.' sudah terbit.',
                'url' => route('certificates.show', $enrollment),
                'type' => 'success',
            ]);
        }
    }
}
