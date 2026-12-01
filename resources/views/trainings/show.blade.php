@php
    $thumbnail = $training->thumbnail
        ? (\Illuminate\Support\Str::startsWith($training->thumbnail, ['http://', 'https://'])
            ? $training->thumbnail
            : (\Illuminate\Support\Str::startsWith($training->thumbnail, 'images/')
                ? asset($training->thumbnail)
                : asset('storage/'.$training->thumbnail)))
        : null;
    $mentorInitials = \Illuminate\Support\Str::of($training->mentor_name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    $trainingInitials = \Illuminate\Support\Str::of($training->title)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    $enrollmentCount = $training->enrollments_count ?? $training->enrollments()->count();
    $capacityPercent = $training->quota ? min(100, (int) round($enrollmentCount / $training->quota * 100)) : 0;
@endphp

@extends('layouts.app')

@section('title', $training->title.' - Pelatihan CareerUp')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($training->description), 155))
@section('og_title', $training->title.' - Pelatihan CareerUp')
@section('og_description', \Illuminate\Support\Str::limit(strip_tags($training->description), 155))

@section('content')
<div class="space-y-5">
    <x-breadcrumb :items="[
        ['label' => 'Pelatihan', 'url' => route('pelatihan.index')],
        ['label' => $training->title],
    ]" />
    <x-page-header
        variant="user"
        :title="$training->title"
        :description="$training->formatted_schedule_date.($training->formatted_schedule_time ? ' · '.$training->formatted_schedule_time : '')" />
    <div class="-mt-2 mb-1 flex flex-wrap gap-2">
        <x-badge :variant="$training->category === 'Premium' ? 'premium' : 'gratis'">{{ $training->category }}</x-badge>
        @if($isFinished)
            <x-badge variant="default">Selesai</x-badge>
        @elseif($startAt && $endAt && now()->between($startAt, $endAt))
            <x-badge variant="success">Berlangsung</x-badge>
        @else
            <x-badge variant="teal-light">Segera</x-badge>
        @endif
        @if($isFull)
            <x-badge variant="danger">Kuota penuh</x-badge>
        @endif
    </div>

    @if($isFinished)
        <div role="status" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            Pelatihan ini sudah selesai.
        </div>
    @endif
    @if(session('premium_enrollment_limit_error'))
        <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <p>{{ session('premium_enrollment_limit_error') }}</p>
            <a href="{{ session('subscription_upgrade_url') }}" class="mt-1 inline-flex font-bold text-brand-teal underline underline-offset-2">Lihat paket langganan</a>
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <article class="cu-card min-w-0 overflow-hidden lg:col-span-8">
            <div class="relative aspect-[16/9] max-h-56 overflow-hidden rounded-t-panel bg-gradient-to-br from-brand-teal via-teal-700 to-emerald-500">
                @if($thumbnail)
                    <img src="{{ $thumbnail }}" alt="{{ $training->title }}" class="absolute inset-0 h-full w-full object-cover">
                @else
                    <span class="absolute inset-0 flex items-center justify-center text-5xl font-bold tracking-widest text-white/90" aria-hidden="true">{{ $trainingInitials ?: 'CU' }}</span>
                @endif
            </div>

            <div class="space-y-6 p-5 sm:p-6">
                <div>
                    <h2 class="font-heading text-lg font-bold text-brand-teal">Tentang pelatihan</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $training->description }}</p>
                </div>

                @if(filled($training->syllabus))
                    <div class="border-t border-slate-100 pt-5">
                        <h2 class="font-heading text-lg font-bold text-brand-teal">Materi yang dipelajari</h2>
                        <ul class="mt-3 space-y-2.5">
                            @foreach(preg_split('/\r\n|\r|\n/', $training->syllabus) as $material)
                                @if(trim($material) !== '')
                                    <li class="flex items-start gap-2.5 text-sm leading-5 text-slate-700">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.414l-7.2 7.2a1 1 0 01-1.414 0l-3.6-3.6a1 1 0 011.414-1.414l2.893 2.893 6.493-6.493a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ trim($material) }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
                    @if($training->mentor_avatar)
                        <img src="{{ asset('storage/'.$training->mentor_avatar) }}" alt="Foto {{ $training->mentor_name }}" class="h-11 w-11 rounded-full object-cover">
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-teal font-bold text-white" aria-label="Inisial {{ $training->mentor_name }}">{{ $mentorInitials }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mentor</p>
                        <p class="truncate text-sm font-bold text-slate-900">{{ $training->mentor_name }}</p>
                        <p class="text-xs text-slate-600">{{ $training->mentor_role }}</p>
                    </div>
                </div>
            </div>
        </article>

        <aside class="lg:sticky lg:top-24 lg:col-span-4">
            <section class="cu-card p-5">
                <h2 class="font-heading text-lg font-bold text-brand-teal">Informasi kelas</h2>
                <dl class="mt-4 space-y-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $training->formatted_schedule_date ?: 'Belum dijadwalkan' }}</dd>
                    </div>
                    @if($training->formatted_schedule_time)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $training->formatted_schedule_time }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Durasi dan level</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $training->duration }} · {{ $training->level }}</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <div class="flex justify-between gap-3 text-xs">
                        <span class="font-semibold text-slate-600">Peserta</span>
                        <span class="font-bold text-slate-800">{{ $enrollmentCount }} / {{ $training->quota ?? 'Tanpa batas' }}</span>
                    </div>
                    @if($training->quota)
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Kuota peserta" aria-valuenow="{{ $capacityPercent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-brand-teal transition-[width]" style="width: {{ $capacityPercent }}%"></div>
                        </div>
                    @endif
                </div>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    @if($isFinished)
                        <x-button type="button" variant="secondary" class="w-full" disabled>Pelatihan selesai</x-button>
                        <a href="{{ route('pelatihan.index') }}" class="mt-2 inline-flex w-full justify-center text-sm font-semibold text-brand-teal underline">Lihat peluang lain</a>
                    @elseif($isEnrolled && $canJoin)
                        <x-button as="a" :href="route('pelatihan.zoom', $training)" variant="primary" size="lg" class="w-full">Join Zoom</x-button>
                    @elseif($isEnrolled && $startAt)
                        <div class="rounded-xl bg-brand-teal-soft p-3 text-center">
                            <p class="text-sm font-semibold text-brand-teal">Kamu sudah terdaftar</p>
                            <p class="mt-1 text-xs text-slate-700" x-data='trainingCountdown(@js($startAt->toIso8601String()))' x-text="label" aria-live="off">Mulai dalam ...</p>
                        </div>
                    @elseif($isEnrolled)
                        <p class="rounded-xl bg-brand-teal-soft p-3 text-center text-sm text-slate-700">Jadwal pelatihan belum tersedia.</p>
                    @elseif($isFull)
                        <x-button type="button" variant="secondary" class="w-full" disabled>Kuota penuh</x-button>
                    @elseif($training->category === 'Premium' && !$hasActiveSubscription)
                        <p class="mb-2 text-xs leading-5 text-slate-600">
                            Butuh langganan premium - mulai {{ \App\Support\Rupiah::format(config('subscription.plans.bulanan.price')) }}.
                            <a href="{{ route('subscriptions.index', ['training' => $training->id]) }}" class="font-bold text-brand-teal underline">Lihat paket</a>
                        </p>
                        <x-button as="a" :href="route('subscriptions.index', ['training' => $training->id])" variant="primary" size="lg" class="w-full">Berlangganan</x-button>
                    @else
                        <form method="POST" action="{{ route('pelatihan.join', $training) }}">
                            @csrf
                            <x-button type="submit" variant="primary" size="lg" class="w-full">Daftar</x-button>
                        </form>
                    @endif
                    <p class="mt-2 text-center text-[11px] leading-4 text-slate-500">
                        @if($isEnrolled)
                            Tautan kelas hanya tersedia bagi peserta pada waktu yang diizinkan.
                        @else
                            Tautan Zoom tersedia setelah kamu terdaftar.
                        @endif
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
