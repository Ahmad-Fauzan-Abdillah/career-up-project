@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
<div class="space-y-6">
    <x-breadcrumb :items="[
        ['label' => 'Pengaturan', 'url' => route('pengaturan.index')],
        ['label' => 'Verifikasi email'],
    ]" />
    <x-page-header variant="user" title="Verifikasi email" description="Pastikan alamat emailmu dapat menerima pemberitahuan penting.">
        <x-slot:actions><x-button as="a" :href="route('pengaturan.index')" variant="secondary">Pengaturan</x-button></x-slot:actions>
    </x-page-header>

    <x-page-layout aside-label="Panduan verifikasi email" class="items-start">
        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center shadow-sm sm:px-10">
            @if($user->email_verified_at)
                <svg class="mx-auto h-14 w-14 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m8 12 2 2 4-4" />
                </svg>
                <h2 class="mt-4 font-heading text-2xl font-bold text-emerald-800">Email Sudah Terverifikasi!</h2>
                <p class="mt-2 text-sm text-slate-600">Emailmu ({{ $user->email }}) telah terverifikasi.</p>
            @else
                <svg class="mx-auto h-14 w-14 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z" />
                </svg>
                <span class="mt-4 inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                    Belum terverifikasi
                </span>
                <h2 class="mt-3 font-heading text-2xl font-bold text-brand-teal">Cek email kamu</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Kami telah mengirim link verifikasi ke
                    <strong class="font-semibold text-[#124143]">{{ $maskedEmail }}</strong>.
                    Klik tautan tersebut untuk mengaktifkan akunmu.
                </p>

                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row"
                     x-data="resendCooldown({{ (int) session('verification_cooldown', 0) }}, '{{ $user->id }}')">
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit"
                                :disabled="seconds > 0"
                                :class="seconds > 0 ? 'cursor-not-allowed opacity-60' : ''"
                                class="inline-flex items-center justify-center rounded-xl bg-[#124143] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0d2f31] focus:outline-none focus:ring-2 focus:ring-[#124143]/30">
                            <span x-show="seconds === 0">Kirim ulang link verifikasi</span>
                            <span x-show="seconds > 0" x-cloak>Kirim ulang dalam <span x-text="seconds"></span> detik</span>
                        </button>
                    </form>

                    <a href="#change-email"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Ganti email
                    </a>
                </div>

                @if(app()->isLocal() && config('mail.default') === 'log')
                    <div class="mt-6 rounded-xl border border-sky-200 bg-sky-50 p-4 text-left text-xs text-sky-900 sm:text-sm">
                        <p class="font-semibold">Mode Pengembang (Local &amp; MAIL_MAILER=log)</p>
                        <p class="mt-1">
                            Email verifikasi tidak dikirim ke internet karena <code class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-xs">MAIL_MAILER=log</code> aktif di lingkungan local.
                            Salin URL verifikasi dari file <code class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-xs">storage/logs/laravel.log</code>.
                        </p>
                    </div>
                @endif
            @endif
        </section>

        <section id="change-email"
                 class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
                 x-data="emailDomainHint(@js(old('email', $user->email)), @js($emailSuggestion ?? ''))">
            <h3 class="font-heading text-lg font-bold text-[#124143]">Ganti Alamat Email</h3>
            <p class="mt-1 text-sm text-slate-600">
                Mengganti email akan mengatur ulang status verifikasi dan mengirim link verifikasi baru ke alamat tersebut.
            </p>

            <form x-ref="changeEmailForm" method="POST" action="{{ route('pengaturan.email.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="change-email-input" class="mb-1.5 block text-sm font-semibold text-slate-700">Alamat Email Baru</label>
                    <input id="change-email-input"
                           name="email"
                           type="email"
                           required
                           maxlength="255"
                           autocomplete="email"
                           x-model="email"
                           @input="checkDomain()"
                           @blur="checkDomain()"
                           placeholder="nama@email.com"
                           class="w-full rounded-xl border @error('email') border-rose-500 ring-1 ring-rose-500 @else border-slate-300 @enderror px-4 py-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    <div x-show="suggestion" x-cloak
                         class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 sm:text-sm">
                        <span>Maksud kamu <strong class="font-semibold" x-text="suggestion"></strong>?</span>
                        <button type="button"
                                @click="applySuggestion()"
                                class="rounded-lg bg-amber-200/80 px-2.5 py-1 text-xs font-semibold text-amber-950 transition hover:bg-amber-300">
                            Pakai <span x-text="suggestion"></span>
                        </button>
                    </div>
                </div>

                <div x-show="!confirming">
                    <button type="button"
                            @click="requestConfirm($refs.changeEmailForm)"
                            class="inline-flex items-center justify-center rounded-xl bg-brand-teal px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-teal-dark focus:outline-none focus:ring-2 focus:ring-brand-teal/50">
                        Simpan &amp; kirim verifikasi
                    </button>
                </div>

                <div x-show="confirming" x-cloak
                     class="rounded-xl border border-slate-200 bg-[#F5F3EE] p-4 space-y-3">
                    <p class="text-sm text-slate-700">
                        Link verifikasi akan dikirim ke <strong class="font-semibold text-[#124143]" x-text="email"></strong>. Pastikan alamatnya sudah benar.
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-xl bg-[#124143] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0d2f31]">
                            Ya, kirim link verifikasi
                        </button>
                        <button type="button"
                                @click="confirming = false"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Batal
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <x-slot:aside>
            <div class="space-y-4 lg:sticky lg:top-6">
                <x-card variant="white" padding="p-5">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Langkah verifikasi</h2>
                    <ol class="mt-3 list-decimal space-y-2 pl-4 text-xs leading-5 text-slate-600 sm:text-sm">
                        <li>Buka kotak masuk email <strong class="text-slate-800">{{ $maskedEmail }}</strong>.</li>
                        <li>Klik tombol verifikasi di dalam email dari CareerUp.</li>
                        <li>Kembali ke CareerUp untuk langsung melamar lowongan atau magang.</li>
                    </ol>
                </x-card>

                <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-5 text-xs leading-5 text-amber-900 sm:text-sm">
                    <p class="font-semibold">Tips folder spam</p>
                    <ul class="mt-2 list-disc space-y-1.5 pl-4">
                        <li>Periksa folder <strong>Spam</strong>, <strong>Junk</strong>, atau tab <strong>Promosi</strong> di kotak masukmu.</li>
                        <li>Jika alamat email salah ketik, ubah melalui <a href="#change-email" class="font-semibold underline underline-offset-2">form ganti email</a>.</li>
                    </ul>
                </div>
            </div>
        </x-slot:aside>
    </x-page-layout>
</div>
@endsection
