@extends('layouts.admin')

@section('title', 'Pelamar')

@section('admin-search')
    <form action="{{ url()->current() }}" method="GET" role="search" class="w-full">
        <label for="admin-applicant-search" class="sr-only">Cari nama atau email pelamar</label>
        <div class="relative">
            <svg class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            <input id="admin-applicant-search" type="search" name="q" maxlength="100"
                   value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
                   placeholder="Cari nama atau email pelamar" aria-label="Cari nama atau email pelamar"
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
<x-page-header variant="user" title="Pelamar" description="Tinjau lamaran, profil, dan CV pelamar." />

@php
    $jobOptions = $jobs->mapWithKeys(function ($job) {
        $typeLabel = $job->type === 'magang' ? 'Magang' : 'Lowongan';

        return [$job->id => $typeLabel.' · '.$job->title];
    })->all();
    $filterPreserve = [];
    if (is_string(request()->query('q')) && request()->query('q') !== '') {
        $filterPreserve['q'] = request()->query('q');
    }
@endphp

<x-filter-bar :chips="$filterChips" :advanced-keys="['type', 'date_from', 'date_to']" :preserve="$filterPreserve">
    <x-slot:main>
        <x-select
            name="job_listing_id"
            label="Lowongan atau magang"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$jobListingId"
            :options="$jobOptions"
            placeholder="Semua lowongan atau magang"
            class="h-10 px-3 py-2" />
        <x-select
            name="status"
            label="Status lamaran"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$status"
            :options="$statusOptions"
            placeholder="Semua status"
            class="h-10 px-3 py-2" />
        <x-select
            name="sort"
            label="Urutkan"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$sort"
            :options="$sortOptions"
            class="h-10 px-3 py-2" />
    </x-slot:main>
    <x-slot:advanced>
        <x-select
            name="type"
            label="Tipe"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$type"
            :options="$typeOptions"
            placeholder="Semua tipe"
            class="h-10 px-3 py-2" />
        <div>
            <label for="date_from" class="mb-1 block text-[12px] font-semibold text-slate-700">Tanggal dari</label>
            <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}" class="cu-field h-10 px-3 py-2">
        </div>
        <div>
            <label for="date_to" class="mb-1 block text-[12px] font-semibold text-slate-700">Tanggal sampai</label>
            <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}" class="cu-field h-10 px-3 py-2">
        </div>
    </x-slot:advanced>
</x-filter-bar>

@if($applications->isEmpty())
    <x-empty-state
        variant="compact"
        icon="search"
        title="Belum ada pelamar"
        description="Coba ubah pencarian atau filter." />
@else
    <x-table label="Daftar pelamar" class="table-fixed">
        <thead>
            <tr>
                <th class="w-[24%]">Pelamar</th>
                <th class="w-[27%]">Posisi</th>
                <th class="w-[15%]">Tanggal</th>
                <th class="w-[14%]">Status</th>
                <th class="w-[8%] text-center">CV</th>
                <th class="w-[12%] text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($applications as $application)
                @php
                    $statusVariant = match($application->status) {
                        'Diproses' => 'warning',
                        'Diterima' => 'success',
                        'Ditolak' => 'danger',
                        default => 'default',
                    };
                @endphp
                <tr>
                    <td>
                        <p class="truncate font-semibold text-slate-900">{{ $application->full_name }}</p>
                        <p class="truncate text-xs text-slate-600">{{ $application->email }}</p>
                    </td>
                    <td>
                        <p class="truncate font-medium text-slate-900">{{ $application->jobListing?->title ?? 'Lowongan tidak tersedia' }}</p>
                        <p class="truncate text-xs text-slate-600">{{ $application->jobListing?->company_name }}</p>
                    </td>
                    <td class="whitespace-nowrap text-sm text-slate-700">{{ $application->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                    <td>
                        <span @if($application->status === 'Dibatalkan') title="Dibatalkan oleh pelamar" @endif>
                            <x-badge :variant="$statusVariant" size="sm">{{ $application->status }}</x-badge>
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.applications.cv', $application) }}"
                           title="Unduh CV" aria-label="Unduh CV {{ $application->full_name }}"
                           class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-teal hover:bg-brand-teal-soft hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                            </svg>
                            <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Unduh CV</span>
                        </a>
                    </td>
                    <td class="text-right">
                        <x-button as="a" :href="route('admin.applications.show', $application)" variant="secondary" size="sm">Tinjau</x-button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-pagination :paginator="$applications" compact always-show-summary />
@endif
@endsection
