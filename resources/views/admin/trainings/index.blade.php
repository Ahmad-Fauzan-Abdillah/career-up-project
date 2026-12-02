@extends('layouts.admin')

@section('title', 'Pelatihan')

@section('admin-search')
    <form action="{{ url()->current() }}" method="GET" role="search" class="w-full">
        <label for="admin-training-search" class="sr-only">Cari pelatihan</label>
        <div class="relative">
            <svg class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            <input id="admin-training-search" type="search" name="q" maxlength="100"
                   value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
                   placeholder="Cari pelatihan" aria-label="Cari pelatihan"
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
<x-page-header variant="user" title="Pelatihan" description="Kelola jadwal, peserta, dan sertifikat kelas.">
    <x-slot:actions>
        <x-button as="a" :href="route('admin.trainings.create')" variant="primary">Tambah pelatihan</x-button>
    </x-slot:actions>
</x-page-header>

@php
    $filterPreserve = [];
    if (is_string(request()->query('q')) && request()->query('q') !== '') {
        $filterPreserve['q'] = request()->query('q');
    }
@endphp
<x-filter-bar
    :chips="$filterChips"
    :advanced-keys="['sort', 'mentor']"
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
        <x-select
            name="category"
            label="Kategori"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$category"
            :options="$categoryOptions"
            placeholder="Semua kategori"
            class="h-10 px-3 py-2" />
        <x-select
            name="time"
            label="Waktu"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$time"
            :options="$timeOptions"
            class="h-10 px-3 py-2" />
    </x-slot:main>
    <x-slot:advanced>
        <x-select
            name="sort"
            label="Urutkan"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$sort"
            :options="$sortOptions"
            class="h-10 px-3 py-2" />
        @if(count($mentorOptions) > 0)
            <x-select
                name="mentor"
                label="Mentor"
                label-class="mb-1 block text-[12px] font-semibold text-slate-700"
                :selected="$mentor"
                :options="$mentorOptions"
                placeholder="Semua mentor"
                class="h-10 px-3 py-2" />
        @endif
    </x-slot:advanced>
</x-filter-bar>

@if($trainings->isEmpty())
    <x-empty-state
        variant="compact"
        icon="briefcase"
        title="Belum ada pelatihan"
        description="Coba ubah pencarian atau filter, atau tambahkan pelatihan baru." />
@else
    <x-table label="Daftar pelatihan" class="table-fixed">
        <thead>
            <tr>
                <th class="w-[24%]">Judul</th>
                <th class="w-[22%]">Jadwal</th>
                <th class="w-[11%]">Kategori</th>
                <th class="w-[15%]">Peserta</th>
                <th class="w-[12%]">Status</th>
                <th class="w-[16%] text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($trainings as $training)
                <tr>
                    <td>
                        <p class="truncate font-semibold text-slate-900">{{ $training->title }}</p>
                        <p class="mt-1 truncate text-xs text-slate-600">{{ $training->mentor_name }}</p>
                    </td>
                    <td>
                        <p class="text-sm">{{ $training->formatted_schedule_date ?: 'Belum dijadwalkan' }}</p>
                        @if($training->formatted_schedule_time)
                            <p class="mt-1 text-xs text-slate-500">{{ $training->formatted_schedule_time }}</p>
                        @endif
                    </td>
                    <td>
                        <x-badge :variant="$training->category === 'Premium' ? 'premium' : 'gratis'" size="sm">{{ $training->category }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap">
                        {{ number_format($training->enrollments_count) }} / {{ $training->quota === null ? 'Tanpa batas' : number_format($training->quota) }}
                    </td>
                    <td>
                        <x-badge :variant="$training->status === 'terbit' ? 'success' : 'warning'" size="sm">{{ ucfirst($training->status) }}</x-badge>
                    </td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.trainings.edit', $training) }}"
                               title="Ubah" aria-label="Ubah {{ $training->title }}"
                               class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-teal hover:bg-brand-teal-soft hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16 4 4 4M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z" />
                                </svg>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Ubah</span>
                            </a>
                            <a href="{{ route('admin.trainings.participants', $training) }}"
                               title="Peserta" aria-label="Peserta {{ $training->title }}"
                               class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-teal hover:bg-brand-teal-soft hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 10v-2a4 4 0 0 0-3-3.87m-1-12.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Peserta</span>
                            </a>
                            @if($training->enrollments_count > 0)
                                <span role="button" aria-disabled="true" tabindex="0"
                                      title="Sudah ada peserta terdaftar."
                                      aria-label="Sudah ada peserta terdaftar."
                                      class="group relative inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                    </svg>
                                    <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Sudah ada peserta terdaftar.</span>
                                </span>
                            @else
                                <x-confirm-form
                                    :action="route('admin.trainings.destroy', $training)"
                                    label="Hapus"
                                    :trigger-title="'Hapus '.$training->title"
                                    :trigger-aria-label="'Hapus '.$training->title"
                                    trigger-class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 text-rose-700 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700"
                                    message="Pelatihan ini akan dipindahkan ke arsip. Lanjutkan?">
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
    <x-pagination :paginator="$trainings" compact always-show-summary />
@endif
@endsection
