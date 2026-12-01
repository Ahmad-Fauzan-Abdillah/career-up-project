@extends('layouts.app')

@section('title', 'Riwayat Pendaftaran')

@section('content')
<div class="space-y-6">
    <x-page-header
        variant="user"
        title="Riwayat Pendaftaran"
        description="Pantau perkembangan lamaran pekerjaan dan magang yang telah kamu kirim."
    />

    @php
        $filters = [
            ['value' => null, 'label' => 'Semua', 'count' => $statusCounts['all']],
            ['value' => 'Diproses', 'label' => 'Diproses', 'count' => $statusCounts['Diproses']],
            ['value' => 'Diterima', 'label' => 'Diterima', 'count' => $statusCounts['Diterima']],
            ['value' => 'Ditolak', 'label' => 'Ditolak', 'count' => $statusCounts['Ditolak']],
            ['value' => 'Dibatalkan', 'label' => 'Dibatalkan', 'count' => $statusCounts['Dibatalkan']],
        ];
    @endphp

    <nav class="flex flex-wrap gap-2" aria-label="Filter status lamaran">
        @foreach($filters as $filter)
            @php
                $isSelected = $status === $filter['value'];
            @endphp
            <a href="{{ route('riwayat.index', $filter['value'] === null ? [] : ['status' => $filter['value']]) }}"
               @class([
                    'rounded-full border px-4 py-2 text-sm font-semibold transition',
                    'border-brand-teal bg-brand-teal text-white' => $isSelected,
                    'border-slate-300 bg-white text-slate-700 hover:border-brand-teal hover:text-brand-teal' => ! $isSelected,
               ])
               @if($isSelected) aria-current="page" @endif>
                {{ $filter['label'] }} ({{ $filter['count'] }})
            </a>
        @endforeach
    </nav>

    @if($applications->isNotEmpty())
        <div class="space-y-4">
            @foreach($applications as $application)
                @php
                    $cardState = match($application->status) {
                        'Diterima' => [
                            'strip' => 'bg-emerald-500',
                            'badge' => 'success',
                            'segments' => ['bg-emerald-500', 'bg-emerald-500', 'bg-emerald-500'],
                            'labels' => ['Terkirim', 'Diproses', 'Diterima'],
                        ],
                        'Ditolak' => [
                            'strip' => 'bg-rose-500',
                            'badge' => 'danger',
                            'segments' => ['bg-emerald-500', 'bg-emerald-500', 'bg-rose-500'],
                            'labels' => ['Terkirim', 'Diproses', 'Ditolak'],
                        ],
                        'Dibatalkan' => [
                            'strip' => 'bg-slate-400',
                            'badge' => 'default',
                            'segments' => ['bg-slate-400', 'bg-slate-200', 'bg-slate-200'],
                            'labels' => ['Terkirim', 'Diproses', 'Dibatalkan'],
                        ],
                        default => [
                            'strip' => 'bg-amber-500',
                            'badge' => 'warning',
                            'segments' => ['bg-emerald-500', 'bg-amber-500', 'bg-slate-200'],
                            'labels' => ['Terkirim', 'Diproses', 'Hasil'],
                        ],
                    };
                    $jobListing = $application->jobListing;
                    $sentAt = $application->created_at->locale('id');
                @endphp
                <x-card padding="p-0" class="relative overflow-hidden">
                    <span class="absolute inset-y-0 left-0 w-1 {{ $cardState['strip'] }}" aria-hidden="true"></span>
                    <div class="space-y-5 p-4 pl-6 sm:p-5 sm:pl-7">
                        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-100 bg-brand-cream text-sm font-bold text-brand-teal">
                                    @if($jobListing->company_logo)
                                        <img src="{{ asset('storage/'.$jobListing->company_logo) }}" alt="Logo {{ $jobListing->company_name }}" class="h-full w-full object-contain">
                                    @else
                                        {{ \Illuminate\Support\Str::of($jobListing->company_name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h2 class="font-heading text-lg font-bold text-brand-teal">{{ $jobListing->title }}</h2>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ $jobListing->company_name }} · {{ $jobListing->location ?: 'Lokasi tidak dicantumkan' }} · {{ $jobListing->type === 'magang' ? 'Magang' : 'Lowongan' }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 md:justify-end">
                                <x-badge :variant="$cardState['badge']" size="sm">{{ $application->status }}</x-badge>
                                <x-button as="a" :href="route('riwayat.show', $application)" variant="secondary" size="sm">Detail</x-button>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3" aria-label="Tahapan lamaran">
                            @foreach($cardState['segments'] as $index => $segmentClass)
                                <div class="min-w-0">
                                    <span class="block h-1.5 rounded-full {{ $segmentClass }}"></span>
                                    <span class="mt-1 block truncate text-[11px] font-medium text-slate-600">{{ $cardState['labels'][$index] }}</span>
                                </div>
                            @endforeach
                        </div>

                        <p class="text-xs text-slate-500">
                            Dikirim {{ $sentAt->translatedFormat('d F Y, H:i') }}
                            <span aria-hidden="true">·</span>
                            {{ $sentAt->diffForHumans() }}
                        </p>
                    </div>
                </x-card>
            @endforeach
        </div>
    @else
        <x-empty-state variant="compact" icon="briefcase" title="Belum ada lamaran" description="Cari peluang yang sesuai dan kirim lamaran pertamamu.">
            <x-slot:action>
                <x-button as="a" :href="route('lowongan.index')" variant="primary">Cari lowongan</x-button>
            </x-slot:action>
        </x-empty-state>
    @endif

    <x-pagination :paginator="$applications" />
</div>
@endsection
