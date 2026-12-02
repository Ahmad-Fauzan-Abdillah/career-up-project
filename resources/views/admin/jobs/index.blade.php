@extends('layouts.admin')

@section('title', ucfirst($type))

@section('admin-search')
    <form action="{{ url()->current() }}" method="GET" role="search" class="w-full">
        <label for="admin-job-search" class="sr-only">Cari {{ $type }}</label>
        <div class="relative">
            <svg class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            <input id="admin-job-search" type="search" name="q" maxlength="100"
                   value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
                   placeholder="Cari {{ $type }}" aria-label="Cari {{ $type }}"
                   class="cu-field h-10 py-2 pl-10">
        </div>
        @foreach(request()->except(['q', 'page', 'type']) as $key => $value)
            @if(is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <input type="hidden" name="type" value="{{ $type }}">
    </form>
@endsection

@section('content')
<x-page-header
    variant="user"
    :title="ucfirst($type)"
    :description="$type === 'lowongan' ? 'Kelola lowongan kerja CareerUp.' : 'Kelola program magang CareerUp.'">
    <x-slot:actions>
        <x-button as="a" :href="route('admin.jobs.create', ['type' => $type])" variant="primary">Tambah {{ $type }}</x-button>
    </x-slot:actions>
</x-page-header>

@php
    $filterPreserve = ['type' => $type];
    if (is_string(request()->query('q')) && request()->query('q') !== '') {
        $filterPreserve['q'] = request()->query('q');
    }
@endphp
<x-filter-bar
    :chips="$filterChips"
    :advanced-keys="['location', 'department', 'featured', 'include_expired', 'duration']"
    :preserve="$filterPreserve">
    <x-slot:main>
        <x-select
            name="status"
            label="Status"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$status"
            :options="$statusOptions"
            placeholder="Semua status"
            class="h-10 px-3 py-2" />
        @if(count($workSystemOptions) > 0)
            <x-select
                name="work_system"
                label="Sistem kerja"
                label-class="mb-1 block text-[12px] font-semibold text-slate-700"
                :selected="$workSystem"
                :options="$workSystemOptions"
                placeholder="Semua sistem kerja"
                class="h-10 px-3 py-2" />
        @endif
        <x-select
            name="sort"
            label="Urutkan"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$sort"
            :options="$sortOptions"
            class="h-10 px-3 py-2" />
    </x-slot:main>
    <x-slot:advanced>
        @if(count($locationOptions) > 0)
            <x-select
                name="location"
                label="Lokasi"
                label-class="mb-1 block text-[12px] font-semibold text-slate-700"
                :selected="$location"
                :options="$locationOptions"
                placeholder="Semua lokasi"
                class="h-10 px-3 py-2" />
        @endif
        @if(count($departmentOptions) > 0)
            <x-select
                name="department"
                label="Bidang"
                label-class="mb-1 block text-[12px] font-semibold text-slate-700"
                :selected="$department"
                :options="$departmentOptions"
                placeholder="Semua bidang"
                class="h-10 px-3 py-2" />
        @endif
        @if($type === 'magang' && count($durationOptions) > 0)
            <x-select
                name="duration"
                label="Durasi"
                label-class="mb-1 block text-[12px] font-semibold text-slate-700"
                :selected="$duration"
                :options="$durationOptions"
                placeholder="Semua durasi"
                class="h-10 px-3 py-2" />
        @endif
        <label class="flex min-h-10 cursor-pointer items-center gap-2 text-[13px] font-medium text-slate-700">
            <input type="checkbox" name="featured" value="1" @checked($featuredOnly)
                   class="h-4 w-4 rounded border-slate-300 text-brand-teal focus:ring-brand-teal">
            <span>Peluang pilihan saja</span>
        </label>
        <label class="flex min-h-10 cursor-pointer items-center gap-2 text-[13px] font-medium text-slate-700">
            <input type="checkbox" name="include_expired" value="1" @checked($includeExpired)
                   class="h-4 w-4 rounded border-slate-300 text-brand-teal focus:ring-brand-teal">
            <span>Tampilkan yang batas lamarannya sudah lewat</span>
        </label>
    </x-slot:advanced>
</x-filter-bar>

@if($jobs->isEmpty())
    <x-empty-state
        variant="compact"
        icon="briefcase"
        :title="$type === 'magang' ? 'Belum ada program magang' : 'Belum ada lowongan'"
        description="Coba ubah pencarian atau filter, atau tambahkan peluang baru." />
@else
    <x-table label="Daftar {{ $type }}" class="table-fixed">
        <thead>
            <tr>
                <th class="{{ $type === 'magang' ? 'w-[25%]' : 'w-[32%]' }}">Posisi</th>
                <th class="{{ $type === 'magang' ? 'w-[15%]' : 'w-[18%]' }}">Batas lamaran</th>
                @if($type === 'magang')
                    <th class="w-[10%]">Durasi</th>
                @endif
                <th class="{{ $type === 'magang' ? 'w-[9%]' : 'w-[10%]' }}">Pelamar</th>
                <th class="{{ $type === 'magang' ? 'w-[20%]' : 'w-[19%]' }}">Status</th>
                <th class="w-[21%] text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($jobs as $job)
                @php($statusVariant = match($job->status) { 'terbit' => 'success', 'ditutup' => 'default', default => 'warning' })
                <tr>
                    <td>
                        <p class="truncate font-semibold text-slate-900">{{ $job->title }}</p>
                        <p class="mt-1 truncate text-xs text-slate-600">{{ $job->company_name }} - {{ $job->location ?: 'Lokasi belum diisi' }}</p>
                    </td>
                    <td class="whitespace-nowrap">
                        @if($job->deadline)
                            <span>{{ $job->deadline->locale('id')->translatedFormat('d M Y') }}</span>
                            @if($job->deadline->isBefore(today()))
                                <span class="mt-1 block"><x-badge variant="danger" size="sm">Lewat</x-badge></span>
                            @endif
                        @else
                            <span class="text-slate-500">Tidak ditentukan</span>
                        @endif
                    </td>
                    @if($type === 'magang')
                        <td>{{ $job->duration ?: '—' }}</td>
                    @endif
                    <td>{{ number_format($job->applications_count) }}</td>
                    <td>
                        <div class="flex flex-wrap items-center gap-1">
                            <x-badge :variant="$statusVariant" size="sm">{{ ucfirst($job->status) }}</x-badge>
                            @if($job->is_featured)
                                <x-badge variant="teal-light" size="sm">Pilihan</x-badge>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.jobs.edit', ['type' => $type, 'job' => $job]) }}"
                               title="Ubah" aria-label="Ubah {{ $job->title }}"
                               class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-teal hover:bg-brand-teal-soft hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16 4 4 4M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z" />
                                </svg>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Ubah</span>
                            </a>
                            @if($job->status !== 'terbit')
                                <form method="POST" action="{{ route('admin.jobs.publish', ['type' => $type, 'job' => $job]) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" title="Terbitkan" aria-label="Terbitkan {{ $job->title }}"
                                            class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12.5 9.5 17 19 7" />
                                        </svg>
                                        <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Terbitkan</span>
                                    </button>
                                </form>
                            @endif
                            @if($job->status !== 'ditutup')
                                <form method="POST" action="{{ route('admin.jobs.close', ['type' => $type, 'job' => $job]) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" title="Tutup" aria-label="Tutup {{ $job->title }}"
                                            class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-slate-400 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 6l12 12M18 6 6 18" />
                                        </svg>
                                        <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Tutup</span>
                                    </button>
                                </form>
                            @endif
                            @if($job->applications_count > 0)
                                <span role="button" aria-disabled="true" tabindex="0"
                                      title="Sudah ada pelamar. Tutup lowongan ini sebagai gantinya."
                                      aria-label="Sudah ada pelamar. Tutup lowongan ini sebagai gantinya."
                                      class="group relative inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                    </svg>
                                    <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Sudah ada pelamar. Tutup lowongan ini sebagai gantinya.</span>
                                </span>
                            @else
                                <x-confirm-form
                                    :action="route('admin.jobs.destroy', ['type' => $type, 'job' => $job])"
                                    label="Hapus"
                                    :trigger-title="'Hapus '.$job->title"
                                    :trigger-aria-label="'Hapus '.$job->title"
                                    trigger-class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 text-rose-700 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                    </svg>
                                    <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Hapus</span>
                                </x-confirm-form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-pagination :paginator="$jobs" compact always-show-summary />
@endif
@endsection
