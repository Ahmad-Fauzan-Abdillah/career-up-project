@extends('layouts.app')

@section('title', 'Langganan Aktif')

@section('content')
<div class="cu-card mx-auto max-w-2xl p-6 text-center sm:p-10">
    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
        <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
        </svg>
    </span>
    <h1 class="mt-5 font-heading text-2xl font-bold text-brand-teal">Langganan premium aktif</h1>
    <p class="mt-3 text-sm leading-relaxed text-slate-600">
        Langgananmu aktif untuk pelatihan premium sesuai kuota paket.
    </p>
    @php
        $plan = $activeSubscription->plan();
        $premiumLimit = $plan['premium_limit'] ?? null;
        $remainingPremium = $activeSubscription->remainingPremiumEnrollments();
    @endphp
    <dl class="mt-6 grid gap-3 rounded-xl bg-brand-teal-soft p-4 text-left sm:grid-cols-3">
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Paket</dt>
            <dd class="mt-1 text-sm font-bold text-brand-teal">{{ $plan['label'] ?? 'Paket Premium' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Berlaku sampai</dt>
            <dd class="mt-1 text-sm font-bold text-brand-teal">{{ $activeSubscription->valid_until->locale('id')->translatedFormat('d F Y') }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kuota premium</dt>
            <dd class="mt-1 text-sm font-bold text-brand-teal">{{ $premiumLimit === null ? 'Tanpa batas' : "{$remainingPremium} dari {$premiumLimit} tersisa" }}</dd>
        </div>
    </dl>
    <x-button as="a" :href="route('pelatihan.index')" variant="primary" size="lg" class="mt-7 w-full">
        Jelajahi pelatihan
    </x-button>
</div>
@endsection
