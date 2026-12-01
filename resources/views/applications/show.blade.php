@extends('layouts.app')

@section('title', 'Status Lamaran')

@section('content')
@php
    $jobListing = $application->jobListing;
    $statusView = match($application->status) {
        'Diterima' => [
            'label' => 'Diterima',
            'badge' => 'success',
            'resultStep' => 'Diterima',
            'resultState' => 'accepted',
            'nextMessage' => 'Cek emailmu untuk informasi lanjutan.',
        ],
        'Ditolak' => [
            'label' => 'Ditolak',
            'badge' => 'danger',
            'resultStep' => 'Ditolak',
            'resultState' => 'rejected',
            'nextMessage' => 'Jangan menyerah, masih banyak peluang.',
        ],
        'Dibatalkan' => [
            'label' => 'Dibatalkan',
            'badge' => 'default',
            'resultStep' => 'Dibatalkan',
            'resultState' => 'cancelled',
            'nextMessage' => 'Kamu bisa melamar peluang lain kapan saja.',
        ],
        default => [
            'label' => 'Sedang diproses',
            'badge' => 'warning',
            'resultStep' => 'Hasil',
            'resultState' => 'pending',
            'nextMessage' => 'Pantau email dan notifikasimu.',
        ],
    };
    $createdAt = $application->created_at->copy()->locale('id');
    $updatedAt = $application->updated_at->copy()->locale('id');
    $isCancelled = $application->status === 'Dibatalkan';
    $isCompleted = in_array($application->status, ['Diterima', 'Ditolak'], true);
    $jobUrl = $jobListing->type === 'magang'
        ? route('magang.show', $jobListing)
        : route('lowongan.show', $jobListing);
    $steps = [
        [
            'label' => 'Terkirim',
            'detail' => $createdAt->translatedFormat('d F Y'),
            'state' => $isCancelled ? 'muted-complete' : 'complete',
            'connector' => $isCancelled ? 'bg-slate-200' : 'bg-emerald-200',
        ],
        [
            'label' => 'Diproses',
            'detail' => $application->status === 'Diproses' ? 'Lamaran sedang ditinjau' : null,
            'state' => $isCancelled ? 'pending' : ($isCompleted ? 'complete' : 'current'),
            'connector' => $isCompleted ? 'bg-emerald-200' : 'bg-slate-200',
        ],
        [
            'label' => $statusView['resultStep'],
            'detail' => $isCompleted || $isCancelled
                ? $updatedAt->translatedFormat('d F Y')
                : 'Menunggu hasil peninjauan',
            'state' => $statusView['resultState'],
            'connector' => 'bg-slate-200',
        ],
    ];
    $stepCircleClasses = [
        'complete' => 'bg-emerald-600 text-white',
        'muted-complete' => 'bg-slate-500 text-white',
        'current' => 'bg-amber-500 text-white',
        'accepted' => 'bg-emerald-600 text-white',
        'rejected' => 'bg-rose-600 text-white',
        'cancelled' => 'bg-slate-500 text-white',
        'pending' => 'bg-white text-slate-500 ring-1 ring-slate-300',
    ];
    $information = [
        ['label' => 'Tanggal daftar', 'value' => $createdAt->translatedFormat('d F Y')],
        ['label' => 'Posisi', 'value' => $jobListing->title],
        ['label' => 'Departemen', 'value' => $jobListing->department ?: '—'],
        ['label' => 'Tipe', 'value' => $jobListing->type === 'magang' ? 'Magang' : 'Lowongan'],
        ['label' => 'Lokasi', 'value' => $jobListing->location ?: 'Tidak dicantumkan'],
        ['label' => 'Sistem kerja', 'value' => $jobListing->work_system ?: 'Tidak dicantumkan'],
    ];
@endphp
<div class="space-y-6">
    <x-breadcrumb :items="[
        ['label' => 'Riwayat Pendaftaran', 'url' => route('riwayat.index')],
        ['label' => 'Status lamaran'],
    ]" />

    <x-page-header
        variant="user"
        title="Status lamaran"
        :description="$jobListing->title.' - '.$jobListing->company_name">
        <x-slot:actions>
            <x-button as="a" :href="route('riwayat.index')" variant="secondary">Semua lamaran</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-page-layout aside-label="Tahapan dan posisi lamaran" class="items-start">
        <div class="space-y-4">
            <x-card padding="p-5 sm:p-6">
                <h2 class="font-heading text-lg font-bold text-brand-teal">Status</h2>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <x-badge :variant="$statusView['badge']" size="lg">{{ $statusView['label'] }}</x-badge>
                    <p class="text-sm text-slate-600">
                        Lamaran terkirim {{ $createdAt->translatedFormat('d F Y') }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Pembaruan terakhir {{ $updatedAt->translatedFormat('d F Y, H:i') }}
                </p>
            </x-card>

            <x-card padding="p-5 sm:p-6">
                <h2 class="mb-5 font-heading text-lg font-bold text-brand-teal">Informasi lamaran</h2>
                <dl class="grid gap-x-5 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($information as $item)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $item['label'] }}</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $item['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card padding="p-5 sm:p-6">
                <h2 class="mb-2 font-heading text-lg font-bold text-brand-teal">Catatan dari admin</h2>
                <p class="text-sm leading-relaxed text-slate-600">
                    {{ $application->notes ?: 'Belum ada catatan dari admin. Kami akan memberi kabar lewat email dan notifikasi.' }}
                </p>
            </x-card>

            <div class="flex flex-wrap gap-3">
                <x-button as="a" :href="route('applications.cv', $application)" variant="secondary">Unduh CV saya</x-button>
                @if($application->status === 'Diproses')
                    <x-confirm-form
                        :action="route('riwayat.cancel', $application)"
                        method="PATCH"
                        label="Batalkan lamaran"
                        message="Lamaran yang dibatalkan tidak dapat diproses kembali. Lanjutkan?" />
                @endif
            </div>
        </div>

        <x-slot:aside>
            <div class="space-y-4 lg:sticky lg:top-6">
                <x-card padding="p-5">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Tahapan lamaran</h2>
                    <ol class="mt-4">
                        @foreach($steps as $stepIndex => $step)
                            <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-5' }}">
                                @if(! $loop->last)
                                    <span class="absolute bottom-0 left-[11px] top-6 w-px {{ $step['connector'] }}" aria-hidden="true"></span>
                                @endif
                                <span class="relative z-10 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $stepCircleClasses[$step['state']] }}" aria-hidden="true">
                                    @if(in_array($step['state'], ['complete', 'muted-complete', 'accepted'], true))
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                                            <path d="m4 10 4 4 8-8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    @else
                                        {{ $stepIndex + 1 }}
                                    @endif
                                </span>
                                <div class="min-w-0 pb-0.5">
                                    <p class="text-sm font-semibold text-slate-800">{{ $step['label'] }}</p>
                                    @if($step['detail'])
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $step['detail'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-card>

                <x-card padding="p-5">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Posisi</h2>
                    <div class="mt-3 flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-100 bg-brand-cream text-sm font-bold text-brand-teal">
                            @if($jobListing->company_logo)
                                <img src="{{ asset('storage/'.$jobListing->company_logo) }}" alt="Logo {{ $jobListing->company_name }}" class="h-full w-full object-contain">
                            @else
                                {{ \Illuminate\Support\Str::of($jobListing->company_name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $jobListing->title }}</p>
                            <p class="mt-0.5 text-sm text-slate-600">{{ $jobListing->company_name }}</p>
                        </div>
                    </div>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Lokasi</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $jobListing->location ?: 'Tidak dicantumkan' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Sistem kerja</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $jobListing->work_system ?: 'Tidak dicantumkan' }}</dd>
                        </div>
                    </dl>
                    <a href="{{ $jobUrl }}" class="mt-4 inline-flex text-sm font-semibold text-brand-teal underline underline-offset-2 hover:text-brand-teal-dark">
                        Lihat lowongan
                    </a>
                </x-card>

                <x-card padding="p-5">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Langkah berikutnya</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $statusView['nextMessage'] }}</p>
                    @if(in_array($application->status, ['Ditolak', 'Dibatalkan'], true))
                        @php
                            $listingType = $application->jobListing?->type;
                            $otherUrl = $listingType === 'magang'
                                ? url('/magang')
                                : ($listingType === 'lowongan' ? url('/lowongan') : url('/beranda'));
                        @endphp
                        <x-button as="a" :href="$otherUrl" variant="primary" class="mt-4 w-full">
                            Cari peluang lain
                        </x-button>
                    @endif
                </x-card>
            </div>
        </x-slot:aside>
    </x-page-layout>
</div>
@endsection
