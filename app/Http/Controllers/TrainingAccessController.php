<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TrainingAccessController extends Controller
{
    public function join(Training $training): RedirectResponse
    {
        abort_unless($training->status === 'terbit', 404);

        $user = request()->user();
        if ($training->category === 'Premium' && ! $user->activeSubscription()) {
            abort(403, 'Langganan aktif diperlukan untuk mengikuti pelatihan premium.');
        }

        $failure = DB::transaction(function () use ($training, $user): ?string {
            $lockedTraining = Training::query()->lockForUpdate()->findOrFail($training->id);
            $subscription = null;
            if ($lockedTraining->category === 'Premium') {
                $subscription = Subscription::query()
                    ->where('user_id', $user->id)
                    ->where('status', 'aktif')
                    ->where('valid_until', '>=', today())
                    ->latest('valid_until')
                    ->lockForUpdate()
                    ->first();

                abort_unless($subscription, 403, 'Langganan aktif diperlukan untuk mengikuti pelatihan premium.');
            }

            if ($lockedTraining->enrollments()->where('user_id', $user->id)->exists()) {
                return null;
            }

            $endAt = $lockedTraining->endAt();
            abort_if($endAt && now()->gt($endAt), 403, 'Pelatihan ini sudah selesai.');
            abort_if($lockedTraining->isFull(), 409, 'Kuota pelatihan sudah penuh.');

            if ($subscription) {
                if (! $subscription->coversTrainingSchedule($lockedTraining)) {
                    return 'Kelas ini berlangsung setelah masa langgananmu berakhir.';
                }

                $limit = $subscription->plan()['premium_limit'] ?? null;
                if ($limit !== null && $subscription->premiumEnrollmentCount() >= $limit) {
                    return "Paket bulanan dibatasi {$limit} pelatihan premium. Upgrade ke paket tahunan untuk tanpa batas.";
                }
            }

            $user->trainingEnrollments()->create(['training_id' => $lockedTraining->id]);

            return null;
        });

        if ($failure === 'Kelas ini berlangsung setelah masa langgananmu berakhir.') {
            return redirect()->route('pelatihan.show', $training)->with('error', $failure);
        }

        if ($failure !== null) {
            return redirect()->route('pelatihan.show', $training)
                ->with('premium_enrollment_limit_error', $failure)
                ->with('subscription_upgrade_url', route('subscriptions.index', ['training' => $training->id]));
        }

        return redirect()->route('pelatihan.show', $training)->with('status', 'Pendaftaran pelatihan berhasil');
    }

    public function zoom(Training $training): RedirectResponse
    {
        $enrolled = request()->user()->trainingEnrollments()
            ->where('training_id', $training->id)
            ->exists();
        abort_unless($enrolled, 403, 'Daftar pelatihan terlebih dahulu untuk melihat tautan Zoom.');

        $startAt = $training->startAt();
        $endAt = $training->endAt();
        abort_if(! $startAt || ! $endAt || now()->lt($startAt->copy()->subMinutes(30)) || now()->gt($endAt), 403, 'Tautan Zoom hanya aktif 30 menit sebelum pelatihan hingga selesai.');

        if ($training->category === 'Premium') {
            $subscription = request()->user()->activeSubscription();
            abort_unless($subscription && $subscription->isActiveDuringTraining($training), 403, 'Langganan premium harus aktif pada waktu pelatihan.');
        }

        abort_if(blank($training->zoom_link), 404, 'Tautan Zoom pelatihan ini belum tersedia.');

        return redirect()->away($training->zoom_link);
    }
}
