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
            <x-empty-state variant="compact" description="Belum ada pelatihan yang dijadwalkan. Pantau terus ya!" />
        @endif
    </div>
</section>

<section id="tentang" class="x-section scroll-mt-24 bg-brand-teal py-12 text-brand-cream sm:py-14 lg:py-16">
    <div class="x-container">
        <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-7">
                <p class="text-xs font-bold uppercase tracking-[.18em] text-brand-peach">Tentang CareerUp</p>
                <h2 class="mt-3 max-w-2xl font-heading text-3xl font-bold leading-tight text-white sm:text-4xl">Peluang yang tepat untuk menumbuhkan kariermu.</h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-200">
                    CareerUp membantu mahasiswa dan fresh graduate menemukan peluang karier melalui lowongan kerja, program magang, dan pelatihan skill. Satu ruang untuk mengeksplorasi peluang, mengembangkan diri, dan menyiapkan langkah berikutnya.
                </p>

                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    <article class="rounded-2xl border border-white/15 bg-white/5 p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-peach/15 text-brand-peach" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3 19 6v5c0 4.5-2.9 8-7 10-4.1-2-7-5.5-7-10V6l7-3Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 12 2 2 4-4" />
                                </svg>
                            </span>
                            <h3 class="font-heading text-lg font-bold text-white">Visi</h3>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-200">Menjadi teman bertumbuh bagi generasi muda untuk menemukan arah dan meraih karier yang bermakna.</p>
                    </article>
                    <article class="rounded-2xl border border-white/15 bg-white/5 p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-peach/15 text-brand-peach" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 5.5A2.5 2.5 0 0 1 7.5 3H20v16H7.5A2.5 2.5 0 0 0 5 21V5.5Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 17.5A2.5 2.5 0 0 1 7.5 15H20M9 7h7M9 10h5" />
                                </svg>
                            </span>
                            <h3 class="font-heading text-lg font-bold text-white">Misi</h3>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-200">Menghubungkan mahasiswa dan fresh graduate dengan peluang kerja serta pembelajaran skill yang relevan.</p>
                    </article>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-md lg:col-span-5">
                <div class="absolute -right-4 -top-4 h-24 w-24 rounded-full bg-brand-peach/30 blur-2xl" aria-hidden="true"></div>
                <div class="absolute -bottom-5 -left-5 h-28 w-28 rounded-full border border-white/20" aria-hidden="true"></div>
                <div class="relative overflow-hidden rounded-[2rem] border border-white/20 bg-brand-cream p-6 text-brand-teal shadow-float sm:p-8">
                    <div class="absolute right-0 top-0 h-40 w-40 rounded-bl-full bg-brand-peach/20" aria-hidden="true"></div>
                    <div class="relative flex aspect-[4/3] flex-col items-center justify-center">
                        <span class="flex h-28 w-28 items-center justify-center rounded-full border border-brand-line bg-white p-3 shadow-card sm:h-32 sm:w-32">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo CareerUp" class="h-full w-full object-contain">
                        </span>
                        <p class="mt-4 font-heading text-2xl font-bold tracking-tight text-brand-teal">CareerUp</p>
                        <p class="mt-1 text-center text-sm leading-6 text-slate-600">Temukan peluang. Kembangkan potensimu.</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-2 text-xs font-semibold text-brand-teal">
                            <span class="rounded-full border border-brand-line bg-white px-3 py-1.5">Lowongan</span>
                            <span class="rounded-full border border-brand-line bg-white px-3 py-1.5">Magang</span>
                            <span class="rounded-full border border-brand-line bg-white px-3 py-1.5">Pelatihan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-12 sm:mt-14">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[.18em] text-brand-peach">Bertumbuh bersama</p>
                <h3 class="mt-2 font-heading text-2xl font-bold leading-tight text-white sm:text-3xl">Dukungan untuk setiap langkah kariermu.</h3>
            </div>
            <ul class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <li class="rounded-2xl border border-white/15 bg-brand-cream p-5 text-brand-teal shadow-card">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-peach/20 text-brand-teal" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8h18v12H3zM7 8V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3M3 13h18m-11 0v2h4v-2" />
                        </svg>
                    </span>
                    <h4 class="mt-4 font-heading text-base font-bold">Lowongan Terpercaya</h4>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Informasi posisi dan kualifikasi yang jelas untuk membantu memilih peluang dengan lebih yakin.</p>
                </li>
                <li class="rounded-2xl border border-white/15 bg-brand-cream p-5 text-brand-teal shadow-card">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-peach/20 text-brand-teal" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Zm0 10A2.5 2.5 0 0 1 6.5 13H20M8 7h8M8 10h6" />
                        </svg>
                    </span>
                    <h4 class="mt-4 font-heading text-base font-bold">Pelatihan Berkualitas</h4>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Materi dan sesi belajar yang mendukung peningkatan keterampilan secara bertahap.</p>
                </li>
                <li class="rounded-2xl border border-white/15 bg-brand-cream p-5 text-brand-teal shadow-card">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-peach/20 text-brand-teal" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7m-4 0h4v4" />
                        </svg>
                    </span>
                    <h4 class="mt-4 font-heading text-base font-bold">Pengembangan Karier</h4>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Kenali minat, kembangkan kemampuan, dan rencanakan langkah karier berikutnya.</p>
                </li>
                <li class="rounded-2xl border border-white/15 bg-brand-cream p-5 text-brand-teal shadow-card">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-peach/20 text-brand-teal" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20m6-9a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm6-7.5a4 4 0 0 1 0 7.75M17 15h1.5a3.5 3.5 0 0 1 3.5 3.5V20" />
                        </svg>
                    </span>
                    <h4 class="mt-4 font-heading text-base font-bold">Relasi &amp; Networking</h4>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Perluas jejaring melalui pengalaman, kesempatan belajar, dan koneksi profesional.</p>
                </li>
            </ul>
        </div>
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
