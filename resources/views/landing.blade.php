@extends('layouts.guest')

@section('title', 'CareerUp - Temukan Peluang Karier')

@section('content')
<section class="relative overflow-hidden bg-brand-teal text-brand-cream lg:max-h-[70svh]">
    <div class="absolute -right-36 -top-32 h-96 w-96 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
    <div class="x-container grid items-center gap-5 py-6 sm:py-8 lg:grid-cols-12 lg:py-10">
        <div class="relative z-10 lg:col-span-7">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.18em] text-white/80">Karier dimulai dari langkah berikutnya</p>
            <h1 class="max-w-3xl font-heading text-4xl font-bold leading-tight text-white sm:text-5xl">Temukan peluang yang membawamu lebih maju.</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-slate-200">
                Jelajahi lowongan, program magang, dan pelatihan yang membantumu bertumbuh dengan percaya diri.
            </p>
            <div class="mt-4 flex flex-row flex-wrap gap-3">
                <x-button as="a" :href="route('register')" variant="peach" size="lg">Mulai perjalananmu</x-button>
                <x-button as="a" :href="route('lowongan.index')" variant="outline-white" size="lg">Jelajahi lowongan</x-button>
            </div>
            @php($visibleStatistics = $statistics->filter(fn ($count) => $count > 0))
            @if($visibleStatistics->isNotEmpty())
                <dl class="mt-4 flex flex-wrap items-baseline gap-x-6 gap-y-2 border-t border-white/15 pt-3">
                    @foreach($visibleStatistics as $label => $count)
                        <div class="flex items-baseline gap-2">
                            <dt class="text-sm text-slate-200">{{ ['Lowongan tersedia' => 'Lowongan', 'Program magang' => 'Magang', 'Pelatihan' => 'Pelatihan'][$label] ?? $label }}</dt>
                            <dd class="font-heading text-lg font-bold text-white">{{ number_format($count) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
        <div class="relative mx-auto w-full max-w-xl lg:col-span-5 lg:max-w-none">
            <div class="absolute -inset-3 rotate-2 rounded-[2rem] border border-white/30" aria-hidden="true"></div>
            <img src="{{ asset('images/landing-hero.jpg') }}" alt="Seseorang sedang merencanakan langkah karier" class="relative aspect-[3/2] w-full rounded-2xl object-cover shadow-float">
        </div>
    </div>
</section>

<section id="lowongan" class="x-section scroll-mt-24 py-8 sm:py-10 lg:py-12">
    <div class="x-container">
        <x-page-header level="2" title="Peluang pilihan" description="Temukan pekerjaan dan kesempatan yang baru diterbitkan." description-below>
            <x-slot:actions>
                <x-button as="a" :href="route('lowongan.index')" variant="secondary" size="md">Semua lowongan</x-button>
            </x-slot:actions>
        </x-page-header>
        @if($featuredJobs->isNotEmpty())
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach($featuredJobs as $job)
                    <x-job-card :job="$job" />
                @endforeach
            </div>
        @else
            <x-empty-state class="py-8">Belum ada lowongan. Pantau terus ya!</x-empty-state>
        @endif
    </div>
</section>

<section id="magang" class="x-section scroll-mt-24 border-y border-brand-line bg-white py-8 sm:py-10 lg:py-12">
    <div class="x-container">
        <x-page-header level="2" title="Program magang" description="Bangun pengalaman kerja dan kenali bidang yang paling sesuai untukmu." description-below>
            <x-slot:actions>
                <x-button as="a" :href="route('magang.index')" variant="secondary" size="md">Semua program magang</x-button>
            </x-slot:actions>
        </x-page-header>
        @if($internships->isNotEmpty())
            @php($internshipCount = $internships->count())
            <div @class([
                'mx-auto grid w-full grid-cols-1 gap-3',
                'max-w-xl' => $internshipCount === 1,
                'max-w-5xl sm:grid-cols-2' => $internshipCount === 2,
                'md:grid-cols-2 xl:grid-cols-3' => $internshipCount > 2,
            ])>
                @foreach($internships as $internship)
                    <x-job-card :job="$internship" />
                @endforeach
            </div>
        @else
            <x-empty-state class="py-8">Belum ada program magang. Pantau terus ya!</x-empty-state>
        @endif
    </div>
</section>

<section id="pelatihan" class="x-section scroll-mt-24 py-8 sm:py-10 lg:py-12">
    <div class="x-container">
        <x-page-header level="2" title="Pelatihan untuk berkembang" description="Pilih kelas yang sesuai dengan tujuan belajar dan jadwalmu." description-below>
            <x-slot:actions>
                <x-button as="a" :href="route('pelatihan.index')" variant="secondary" size="md">Semua pelatihan</x-button>
            </x-slot:actions>
        </x-page-header>
        @if($featuredTrainings->isNotEmpty())
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach($featuredTrainings as $training)
                    <x-training-card :training="$training" />
                @endforeach
            </div>
        @else
            <x-empty-state class="py-8">Belum ada pelatihan.</x-empty-state>
        @endif
    </div>
</section>

<section id="tentang" class="x-section scroll-mt-24 bg-brand-teal py-12 text-brand-cream sm:py-14 lg:py-16">
    <div class="x-container">
        <div class="max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-white/80">Cara kerja CareerUp</p>
            <h2 class="mt-3 font-heading text-3xl font-bold text-white sm:text-4xl">Satu langkah pada satu waktu.</h2>
        </div>
        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            <li class="rounded-panel border border-white/15 bg-white/5 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 font-bold text-white">1</span>
                <h3 class="mt-5 font-heading text-xl font-bold text-white">Buat profil</h3>
                <p class="mt-2 text-sm leading-6 text-slate-200">Isi informasi dasar dan ceritakan kemampuan serta pengalamanmu.</p>
            </li>
            <li class="rounded-panel border border-white/15 bg-white/5 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 font-bold text-white">2</span>
                <h3 class="mt-5 font-heading text-xl font-bold text-white">Temukan peluang</h3>
                <p class="mt-2 text-sm leading-6 text-slate-200">Cari pekerjaan, magang, atau pelatihan yang sesuai dengan tujuanmu.</p>
            </li>
            <li class="rounded-panel border border-white/15 bg-white/5 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 font-bold text-white">3</span>
                <h3 class="mt-5 font-heading text-xl font-bold text-white">Ambil langkah</h3>
                <p class="mt-2 text-sm leading-6 text-slate-200">Kirim lamaran atau daftar pelatihan dan pantau perkembanganmu.</p>
            </li>
        </ol>
    </div>
</section>

<section id="faq" class="x-section scroll-mt-24 py-12 sm:py-14 lg:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-5 text-center">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-slate-500">Bantuan</p>
            <h2 class="mt-2 font-heading text-3xl font-bold text-brand-teal sm:text-4xl">Pertanyaan umum</h2>
        </div>
        <div class="space-y-3">
            <details class="group rounded-xl border border-brand-line bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-teal">
                    Bagaimana cara melamar pekerjaan?
                    <span class="text-xl transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Buat akun, verifikasi email, lengkapi profil, lalu pilih lowongan yang masih terbuka dan kirim CV.</p>
            </details>
            <details class="group rounded-xl border border-brand-line bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-teal">
                    Apakah saya harus mendaftar untuk mengikuti pelatihan?
                    <span class="text-xl transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Ya. Daftar melalui halaman pelatihan. Pelatihan premium memerlukan langganan aktif.</p>
            </details>
            <details class="group rounded-xl border border-brand-line bg-white p-5 shadow-sm">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-teal">
                    Kapan tautan kelas daring tersedia?
                    <span class="text-xl transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Tautan Zoom tersedia bagi peserta yang sudah terdaftar pada waktu yang diizinkan sebelum kelas dimulai.</p>
            </details>
        </div>
    </div>
</section>

@guest
    <section class="border-y border-brand-line bg-brand-teal-soft py-4">
        <div class="x-container flex items-center justify-between gap-4">
            <p class="text-sm font-semibold text-brand-teal">Buat akun gratis untuk mulai melamar</p>
            <x-button as="a" :href="route('register')" variant="primary" size="sm">Daftar</x-button>
        </div>
    </section>
@endguest

@endsection
