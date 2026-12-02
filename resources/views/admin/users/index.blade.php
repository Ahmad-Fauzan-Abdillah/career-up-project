@extends('layouts.admin')

@section('title', 'Pengguna')

@section('admin-search')
    <form action="{{ url()->current() }}" method="GET" role="search" class="w-full">
        <label for="admin-user-search" class="sr-only">Cari nama atau email</label>
        <div class="relative">
            <svg class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            <input id="admin-user-search" type="search" name="q" maxlength="100"
                   value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
                   placeholder="Cari nama atau email" aria-label="Cari nama atau email"
                   class="cu-field h-10 py-2 pl-10">
        </div>
        @foreach(request()->except(['q', 'page']) as $key => $value)
            @if(is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
    </form>
@endsection

@section('content')
<x-page-header variant="user" title="Pengguna" description="Telusuri akun dan tanggal pendaftaran pengguna CareerUp." />

@php
    $filterPreserve = [];
    if (is_string(request()->query('q')) && request()->query('q') !== '') {
        $filterPreserve['q'] = request()->query('q');
    }
@endphp
<x-filter-bar :chips="$filterChips" :preserve="$filterPreserve" :show-advanced="false">
    <x-slot:main>
        <x-select
            name="role"
            label="Peran"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$role"
            :options="$roleOptions"
            class="h-10 px-3 py-2" />
        <x-select
            name="email_verified"
            label="Verifikasi email"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$emailVerified"
            :options="$verificationOptions"
            class="h-10 px-3 py-2" />
        <x-select
            name="sort"
            label="Urutkan"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$sort"
            :options="$sortOptions"
            class="h-10 px-3 py-2" />
    </x-slot:main>
</x-filter-bar>

@if($users->isEmpty())
    <x-empty-state
        variant="compact"
        icon="search"
        title="Belum ada pengguna"
        description="Coba ubah pencarian atau filter." />
@else
    <x-table label="Daftar pengguna" class="table-fixed">
        <thead>
            <tr>
                <th class="w-[24%]">Nama</th>
                <th class="w-[32%]">Email</th>
                <th class="w-[15%]">Peran</th>
                <th class="w-[17%]">Bergabung</th>
                <th class="w-[12%] text-right">Lamaran</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                @php
                    $initials = \Illuminate\Support\Str::of($user->name)
                        ->trim()
                        ->explode(' ')
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_substr($part, 0, 1))
                        ->implode('');
                @endphp
                <tr>
                    <td>
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-teal text-[11px] font-bold text-white">
                                @if($user->avatar)
                                    <img src="{{ asset('storage/'.$user->avatar) }}" alt="" class="h-full w-full object-cover">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span class="truncate font-semibold text-slate-900">{{ $user->name }}</span>
                        </div>
                    </td>
                    <td>
                        <p class="truncate text-sm text-slate-800">{{ $user->email }}</p>
                        <div class="mt-1">
                            <x-badge :variant="$user->email_verified_at ? 'success' : 'default'" size="sm">
                                {{ $user->email_verified_at ? 'Terverifikasi' : 'Belum terverifikasi' }}
                            </x-badge>
                        </div>
                    </td>
                    <td>
                        <x-badge :variant="$user->isAdmin() ? 'teal-light' : 'default'" size="sm">{{ ucfirst($user->role) }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap text-sm text-slate-700">{{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                    <td class="text-right font-medium text-slate-800">{{ number_format($user->applications_count) }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-pagination :paginator="$users" compact always-show-summary />
@endif
@endsection
