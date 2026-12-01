@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
<div class="space-y-6">
    <x-page-header
        variant="user"
        title="Pelatihan"
        description="Pilih kelas yang sesuai dengan tujuan belajar dan jadwalmu." />

    @if($activeSubscription)
        @php
            $subscriptionPlan = $activeSubscription->plan();
            $premiumLimit = $subscriptionPlan['premium_limit'] ?? null;
            $remainingPremium = $remainingPremiumEnrollments;
        @endphp
        <p role="status" class="rounded-lg border border-emerald-100 bg-emerald-50/80 px-3 py-2 text-xs text-emerald-900">
            {{ $subscriptionPlan['label'] ?? 'Paket Premium' }} aktif sampai {{ $activeSubscription->valid_until->locale('id')->translatedFormat('d F Y') }} -
            @if($premiumLimit === null)
                tanpa batas pelatihan premium
            @else
                sisa {{ $remainingPremium }} dari {{ $premiumLimit }} pelatihan premium
            @endif
        </p>
    @elseif(session('subscription_active_until'))
        <p role="status" class="rounded-lg border border-emerald-100 bg-emerald-50/80 px-3 py-2 text-xs text-emerald-900">
            Langganan aktif sampai {{ \Illuminate\Support\Carbon::parse(session('subscription_active_until'))->locale('id')->translatedFormat('d F Y') }}.
        </p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
    <nav class="flex flex-wrap gap-2" aria-label="Jenis pelatihan">
        @foreach(['akan-datang' => 'Akan datang', 'saya' => 'Pelatihan saya'] as $value => $label)
            <a href="{{ route('pelatihan.index', array_filter(['tab' => $value, 'category' => $category, 'q' => $keyword], fn ($value) => $value !== null && $value !== '')) }}"
               @class([
                    'rounded-full border px-4 py-2 text-sm font-semibold transition',
                    'border-brand-teal bg-brand-teal text-white' => $tab === $value,
                    'border-slate-300 bg-white text-slate-700 hover:border-brand-teal hover:text-brand-teal' => $tab !== $value,
               ])
               @if($tab === $value) aria-current="page" @endif>
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <nav class="flex flex-wrap gap-2" aria-label="Filter kategori pelatihan">
        @foreach(['' => 'Semua', 'Gratis' => 'Gratis', 'Premium' => 'Premium'] as $value => $label)
            <a href="{{ route('pelatihan.index', array_filter(['tab' => $tab, 'category' => $value ?: null, 'q' => $keyword], fn ($value) => $value !== null && $value !== '')) }}"
               @class([
                    'rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                    'border-brand-teal bg-brand-teal text-white' => $category === ($value ?: null),
                    'border-slate-300 bg-white text-slate-700 hover:border-brand-teal hover:text-brand-teal' => $category !== ($value ?: null),
               ])
               @if($category === ($value ?: null)) aria-current="page" @endif>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    </div>

    @if($keyword !== null && $keyword !== '')
        <div class="inline-flex items-center gap-2 rounded-full border border-brand-line bg-white px-3 py-1.5 text-sm text-slate-700">
            <span>Hasil untuk '{{ $keyword }}'</span>
            <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" class="font-semibold text-brand-teal underline" aria-label="Hapus pencarian">Hapus</a>
        </div>
    @endif

    @if($trainings->isNotEmpty())
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach($trainings as $training)
                <x-training-card :training="$training" layout="horizontal" />
            @endforeach
        </div>
    @else
        <x-empty-state
            variant="compact"
            icon="briefcase"
            :title="$tab === 'saya' ? 'Belum ada pelatihan di daftar kamu' : 'Belum ada pelatihan yang akan datang'"
            :description="($keyword !== null && $keyword !== '') || $category ? 'Coba ubah pencarian atau filter kategori.' : 'Pelatihan yang sesuai akan muncul di sini.'" />
    @endif

    <x-pagination :paginator="$trainings" />
</div>
@endsection
