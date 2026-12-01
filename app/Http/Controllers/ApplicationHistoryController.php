<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:Diproses,Diterima,Ditolak,Dibatalkan'],
        ]);

        $statusTotals = $request->user()
            ->applications()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $applications = $request->user()
            ->applications()
            ->with('jobListing')
            ->when($validated['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pages.riwayat', [
            'applications' => $applications,
            'status' => $validated['status'] ?? null,
            'statusCounts' => [
                'all' => $statusTotals->sum(),
                'Diproses' => $statusTotals->get('Diproses', 0),
                'Diterima' => $statusTotals->get('Diterima', 0),
                'Ditolak' => $statusTotals->get('Ditolak', 0),
                'Dibatalkan' => $statusTotals->get('Dibatalkan', 0),
            ],
        ]);
    }

    public function show(Application $application): View
    {
        Gate::authorize('view', $application);
        $application->load('jobListing');

        return view('applications.show', compact('application'));
    }

    public function cancel(Application $application): RedirectResponse
    {
        Gate::authorize('cancel', $application);
        $application->update(['status' => 'Dibatalkan']);

        return redirect()->route('riwayat.show', $application)->with('status', 'Lamaran berhasil dibatalkan.');
    }
}
