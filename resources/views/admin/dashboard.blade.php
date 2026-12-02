@extends('layouts.admin')

@section('title', 'Beranda')
@section('og_title', 'Beranda - CareerUp')

@section('content')
<x-page-header variant="user" title="Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->trim()->explode(' ')->first() }}" description="Ringkasan aktivitas CareerUp hari ini." />

<section aria-label="Statistik" class="grid grid-cols-2 gap-3 lg:grid-cols-3 2xl:grid-cols-6">
    @foreach($statistics as $statistic)
        <x-card
            as="a"
            :href="$statistic['url']"
            :aria-label="$statistic['label'].': '.number_format($statistic['count'])"
            hover
            padding="p-4"
            class="flex min-h-[88px] flex-col justify-center text-left text-slate-800 no-underline">
            <span class="text-xs font-semibold leading-4 text-slate-600">{{ $statistic['label'] }}</span>
            <span class="mt-1 font-heading text-2xl font-bold leading-7 text-brand-teal">{{ number_format($statistic['count']) }}</span>
        </x-card>
    @endforeach
</section>

@if($pendingSubscriptions > 0)
    <p class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950">
        <span>{{ number_format($pendingSubscriptions) }} langganan menunggu verifikasi.</span>
        <a href="{{ route('admin.subscriptions.index', ['status' => 'pending']) }}" class="shrink-0 font-semibold text-brand-teal underline underline-offset-2">Tinjau langganan</a>
    </p>
@endif

<x-page-layout class="mt-4" aside-label="Lamaran terbaru">
    <x-card padding="p-4" class="min-w-0">
        <div class="flex items-start justify-between gap-3">
            <h2 class="font-heading text-lg font-bold text-brand-teal">Pelamar 30 hari terakhir</h2>
            <div class="shrink-0 text-right">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total periode</p>
                <p class="font-heading text-xl font-bold leading-6 text-brand-teal">{{ number_format($applicantsInPeriod) }}</p>
            </div>
        </div>
        @if(!$hasChartData)
            <x-empty-state
                variant="compact"
                title="Belum ada lamaran"
                description="Data pelamar akan muncul di sini." />
        @else
            <div class="relative mt-3 h-[240px]">
                <x-skeleton id="applicant-chart-skeleton" class="absolute inset-0 h-full" />
                <canvas
                    id="applicant-chart"
                    class="block h-full w-full"
                    data-labels="{{ json_encode($chartLabels) }}"
                    data-values="{{ json_encode($chartValues) }}"
                    aria-label="Grafik jumlah pelamar selama 30 hari terakhir"
                    role="img"></canvas>
            </div>
        @endif
    </x-card>

    <x-slot:aside>
        <x-card padding="p-4" class="min-w-0">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-heading text-lg font-bold text-brand-teal">Lamaran terbaru</h2>
                <x-button as="a" :href="route('admin.applications.index')" variant="ghost" size="sm">Semua pelamar</x-button>
            </div>
            @if($latestApplications->isEmpty())
                <x-empty-state
                    variant="compact"
                    title="Belum ada lamaran"
                    description="Lamaran terbaru akan tampil di sini." />
            @else
                <div class="mt-2 divide-y divide-slate-100">
                    @foreach($latestApplications as $application)
                        @php
                            $statusVariant = match($application->status) {
                                'Diproses' => 'warning',
                                'Diterima' => 'success',
                                default => 'danger',
                            };
                        @endphp
                        <a href="{{ route('admin.applications.show', $application) }}" class="flex min-h-14 items-center justify-between gap-3 py-2 hover:bg-slate-50 focus-visible:outline-brand-teal">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold leading-5 text-slate-900">{{ $application->full_name }}</span>
                                <span class="mt-0.5 block truncate text-xs leading-4 text-slate-600">{{ $application->jobListing?->title }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                <x-badge :variant="$statusVariant" size="sm">{{ $application->status }}</x-badge>
                                <time class="text-[11px] leading-4 text-slate-500" datetime="{{ $application->created_at->toIso8601String() }}">
                                    {{ $application->created_at->locale('id')->diffForHumans() }}
                                </time>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </x-slot:aside>
</x-page-layout>
@endsection
