<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $keyword = is_string($request->query('q')) ? $request->query('q') : null;
        $roleOptions = ['all' => 'Semua', 'pengguna' => 'Pengguna', 'admin' => 'Admin'];
        $requestedRole = $request->query('role', 'all');
        $role = is_string($requestedRole) && array_key_exists($requestedRole, $roleOptions)
            ? $requestedRole
            : 'all';
        $verificationOptions = [
            'all' => 'Semua',
            'verified' => 'Terverifikasi',
            'unverified' => 'Belum terverifikasi',
        ];
        $requestedVerification = $request->query('email_verified', 'all');
        $emailVerified = is_string($requestedVerification) && array_key_exists($requestedVerification, $verificationOptions)
            ? $requestedVerification
            : 'all';
        $sortOptions = ['newest' => 'Terbaru', 'name' => 'Nama A-Z'];
        $requestedSort = $request->query('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, $sortOptions)
            ? $requestedSort
            : 'newest';

        $users = User::query()
            ->when($keyword !== null && $keyword !== '', function ($query) use ($keyword): void {
                $query->where(fn ($users) => $users
                    ->where('name', 'like', '%'.$keyword.'%')
                    ->orWhere('email', 'like', '%'.$keyword.'%'));
            })
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($emailVerified === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($emailVerified === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->withCount('applications')
            ->when($sort === 'name', fn ($query) => $query->orderBy('name')->orderBy('id'), fn ($query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        $filterChips = [];
        if ($keyword !== null && trim($keyword) !== '') {
            $filterChips[] = ['key' => 'q', 'label' => 'Pencarian: '.$keyword];
        }
        if ($role !== 'all') {
            $filterChips[] = ['key' => 'role', 'label' => 'Peran: '.$roleOptions[$role]];
        }
        if ($emailVerified !== 'all') {
            $filterChips[] = ['key' => 'email_verified', 'label' => 'Email: '.$verificationOptions[$emailVerified]];
        }
        if ($sort !== 'newest') {
            $filterChips[] = ['key' => 'sort', 'label' => 'Urutkan: '.$sortOptions[$sort]];
        }

        return view('admin.users.index', compact(
            'users',
            'roleOptions',
            'role',
            'verificationOptions',
            'emailVerified',
            'sortOptions',
            'sort',
            'filterChips',
        ));
    }

    public function destroy(User $user): RedirectResponse
    {
        $actor = request()->user();

        if ($actor->is($user)) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun admin yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun ber-role Admin tidak dapat dihapus dari halaman ini.');
        }

        Gate::authorize('delete', $user);

        DB::transaction(function () use ($actor, $user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($actor->is($user)) {
                abort(403, 'Akun admin yang sedang digunakan tidak dapat dihapus.');
            }

            if ($user->isAdmin()) {
                abort(403, 'Akun ber-role Admin tidak dapat dihapus dari halaman ini.');
            }

            Gate::authorize('delete', $user);

            $files = [
                'public' => array_values(array_filter([$user->avatar])),
                'local' => [
                    ...$user->applications()->whereNotNull('cv_path')->pluck('cv_path')->all(),
                    ...$user->subscriptions()->whereNotNull('payment_proof')->pluck('payment_proof')->all(),
                ],
            ];

            foreach ($files as $disk => $paths) {
                if ($paths !== [] && ! Storage::disk($disk)->delete($paths)) {
                    throw new RuntimeException("Berkas akun gagal dibersihkan dari penyimpanan {$disk}.");
                }
            }

            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            if (! $user->delete()) {
                throw new RuntimeException('Akun pengguna gagal dihapus.');
            }
        });

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun pengguna dan data terkait berhasil dihapus.');
    }
}
