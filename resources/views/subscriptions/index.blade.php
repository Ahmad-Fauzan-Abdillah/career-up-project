@extends('layouts.app')

@section('title', 'Berlangganan Pelatihan')

@section('content')
@php
    $plans = config('subscription.plans');
    $previousPlan = old('plan_type', 'tahunan');
    $selectedPlan = is_string($previousPlan) && array_key_exists($previousPlan, $plans)
        ? $previousPlan
        : 'tahunan';
    $planChoices = collect($plans)->map(fn ($plan) => [
        ...$plan,
        'formatted_price' => \App\Support\Rupiah::format($plan['price']),
    ])->all();
@endphp
<div class="mx-auto max-w-5xl space-y-5">
    <x-page-header variant="user" title="Berlangganan pelatihan" description="Pilih paket untuk mengikuti pelatihan premium sesuai manfaatnya.">
        <x-slot:actions><x-button as="a" :href="route('pelatihan.show', $training)" variant="secondary">Kembali ke pelatihan</x-button></x-slot:actions>
    </x-page-header>

    <p class="inline-flex items-center gap-2 rounded-full bg-brand-teal-soft px-3 py-1.5 text-sm font-medium text-brand-teal">
        <span class="font-semibold">Untuk mengikuti:</span> {{ $training->title }}
    </p>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('subscriptions.store') }}" class="space-y-5" x-data="{ selectedPlan: @js($selectedPlan), plans: @js($planChoices) }">
        @csrf
        <input type="hidden" name="training_id" value="{{ $training->id }}">

        <fieldset>
            <legend class="sr-only">Pilih paket langganan</legend>
            <div class="grid items-stretch gap-4 md:grid-cols-2">
                @foreach($plans as $key => $plan)
                    <label for="plan-{{ $key }}" class="relative flex h-full cursor-pointer flex-col rounded-2xl border-2 p-5 shadow-card transition hover:border-brand-teal/50 sm:p-6"
                           x-bind:class="selectedPlan === '{{ $key }}' ? 'border-brand-teal bg-brand-teal-soft' : 'border-slate-200 bg-white'">
                        <input
                            id="plan-{{ $key }}"
                            class="peer sr-only"
                            type="radio"
                            name="plan_type"
                            value="{{ $key }}"
                            @checked($selectedPlan === $key)
                            x-on:change="selectedPlan = $event.target.value"
                            aria-label="Pilih {{ $plan['label'] }}">
                        <span class="absolute right-4 top-4 flex h-6 w-6 items-center justify-center rounded-full border-2 border-slate-300 bg-white text-sm after:content-[''] peer-checked:border-brand-teal peer-checked:bg-brand-teal peer-checked:after:content-['✓'] peer-checked:after:text-white sm:right-5 sm:top-5" aria-hidden="true">
                        </span>
                        <span class="flex items-start justify-between gap-3 pr-8">
                            <span class="font-bold text-brand-teal">{{ $plan['label'] }}</span>
                            @if($plan['badge'])
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-900">{{ $plan['badge'] }}</span>
                            @endif
                        </span>
                        <span class="mt-4 flex items-baseline gap-1">
                            <span class="font-heading text-3xl font-bold tracking-tight text-slate-900">{{ \App\Support\Rupiah::format($plan['price']) }}</span>
                            <span class="text-sm text-slate-500">/{{ $key === 'bulanan' ? 'bulan' : 'tahun' }}</span>
                        </span>
                        @if($plan['monthly_equivalent'])
                            <span class="mt-1 text-sm text-slate-600">setara sekitar {{ \App\Support\Rupiah::format($plan['monthly_equivalent']) }} per bulan</span>
                        @endif
                        <span class="mt-5 grid flex-1 content-start gap-2.5">
                            @foreach($plan['benefits'] as $benefit)
                                <span @class([
                                    'flex items-start gap-2.5 text-sm leading-5',
                                    'text-slate-700' => $benefit['included'],
                                    'text-slate-400' => ! $benefit['included'],
                                ])>
                                    @if($benefit['included'])
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.414l-7.2 7.2a1 1 0 01-1.414 0l-3.6-3.6a1 1 0 011.414-1.414l2.893 2.893 6.493-6.493a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    @else
                                        <span class="mt-0.5 w-4 shrink-0 text-center font-bold" aria-hidden="true">−</span>
                                    @endif
                                    <span>{{ $benefit['text'] }}</span>
                                </span>
                            @endforeach
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <section class="cu-card flex items-center gap-4 p-4 sm:p-5">
            <span class="flex h-11 min-w-16 items-center justify-center rounded-lg border border-slate-200 bg-white px-2 font-black italic tracking-tight text-brand-teal" aria-label="Logo QRIS">QRIS</span>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900">Metode pembayaran</h2>
                <p class="text-sm text-slate-600">Bayar lewat QRIS dari aplikasi bank atau dompet digital</p>
            </div>
            <input type="hidden" name="payment_method" value="QRIS">
        </section>

        <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-slate-900" x-text="'Paket ' + (plans[selectedPlan]?.label.replace('Paket ', '') || '') + ' - ' + (plans[selectedPlan]?.formatted_price || '')"></p>
                <p class="mt-1 text-xs text-slate-500">Nominal akhir termasuk kode unik ditampilkan di langkah berikutnya.</p>
            </div>
            <x-button type="submit" variant="primary" size="lg" class="w-full sm:w-auto">Lanjutkan pembayaran</x-button>
        </div>
    </form>
</div>
@endsection
