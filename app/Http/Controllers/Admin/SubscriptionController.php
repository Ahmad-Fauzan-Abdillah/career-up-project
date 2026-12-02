<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifySubscriptionRequest;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Subscription::class);

        $keyword = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $statusOptions = [
            'all' => 'Semua',
            'pending' => 'Menunggu verifikasi',
            'aktif' => 'Aktif',
            'ditolak' => 'Ditolak',
            'kedaluwarsa' => 'Kedaluwarsa',
        ];
        $requestedStatus = $request->query('status', 'pending');
        $status = is_string($requestedStatus) && array_key_exists($requestedStatus, $statusOptions)
            ? $requestedStatus
            : 'pending';
        $planOptions = ['bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'];
        $requestedPlan = $request->query('plan_type');
        $planType = is_string($requestedPlan) && array_key_exists($requestedPlan, $planOptions)
            ? $requestedPlan
            : null;
        $sortOptions = ['newest' => 'Terbaru', 'oldest' => 'Terlama'];
        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortOptions)
            ? $requestedSort
            : 'newest';

        $subscriptions = Subscription::query()
            ->with(['user', 'training'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($planType !== null, fn ($query) => $query->where('plan_type', $planType))
            ->when($keyword !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('name', 'like', '%'.$keyword.'%')
                ->orWhere('email', 'like', '%'.$keyword.'%')))
            ->when($sort === 'oldest', fn ($query) => $query->oldest(), fn ($query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        $filterChips = [];
        if ($keyword !== '') {
            $filterChips[] = ['key' => 'q', 'label' => 'Pencarian: '.$keyword];
        }
        if ($status !== 'all' && $request->query->has('status')) {
            $filterChips[] = ['key' => 'status', 'label' => 'Status: '.$statusOptions[$status]];
        }
        if ($planType !== null) {
            $filterChips[] = ['key' => 'plan_type', 'label' => 'Paket: '.$planOptions[$planType]];
        }
        if ($sort !== 'newest') {
            $filterChips[] = ['key' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }

        return view('admin.subscriptions.index', compact(
            'subscriptions',
            'statusOptions',
            'status',
            'planOptions',
            'planType',
            'sortOptions',
            'sort',
            'filterChips',
        ));
    }

    public function downloadProof(Subscription $subscription)
    {
        Gate::authorize('verify', $subscription);
        abort_unless($subscription->payment_proof && Storage::disk('local')->exists($subscription->payment_proof), 404);

        return Storage::disk('local')->download($subscription->payment_proof);
    }

    public function verify(VerifySubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        Gate::authorize('verify', $subscription);
        abort_unless($subscription->status === 'pending', 409, 'Langganan ini sudah diverifikasi.');

        if ($request->validated('action') === 'reject') {
            $subscription->update([
                'status' => 'ditolak',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
                'rejection_reason' => $request->validated('rejection_reason'),
            ]);

            return back()->with('status', 'Pembayaran ditolak.');
        }

        $subscription->update([
            'status' => 'aktif',
            'valid_until' => $subscription->plan_type === 'bulanan' ? today()->addMonth() : today()->addYear(),
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => now(),
            'rejection_reason' => null,
        ]);

        return back()->with('status', 'Langganan berhasil diverifikasi.');
    }
}
