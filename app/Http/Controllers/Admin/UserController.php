<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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
}
