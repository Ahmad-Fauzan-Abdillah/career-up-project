@extends('layouts.app')

@section('title', 'Ubah kata sandi')

@section('content')
<div class="space-y-6">
    <x-breadcrumb :items="[
        ['label' => 'Pengaturan', 'url' => route('pengaturan.index')],
        ['label' => 'Ubah kata sandi'],
    ]" />
    <x-page-header variant="user" title="Ubah kata sandi" description="Gunakan kata sandi yang kuat untuk menjaga keamanan akunmu.">
        <x-slot:actions><x-button as="a" :href="route('pengaturan.index')" variant="secondary">Pengaturan</x-button></x-slot:actions>
    </x-page-header>

    <x-page-layout aside-label="Kriteria dan tips keamanan kata sandi" class="items-start">
        <form method="POST" action="{{ route('pengaturan.password.update') }}" class="cu-card grid gap-4 p-5 sm:grid-cols-2">
            @csrf
            @method('PATCH')
            <div class="sm:col-span-2"
                 x-data="{ show: false }">
                <label for="current_password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata sandi saat ini</label>
                <div class="relative">
                    <input id="current_password" name="current_password" :type="show ? 'text' : 'password'" autocomplete="current-password" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-12 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                    <button type="button"
                            @click="show = !show"
                            :aria-label="show ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'"
                            :aria-pressed="show.toString()"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800">
                        <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 4.411m0 0L21 21"/></svg>
                    </button>
                </div>
                @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div x-data="{ show: false }">
                <label for="new_password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata sandi baru</label>
                <div class="relative">
                    <input id="new_password" name="new_password" :type="show ? 'text' : 'password'" autocomplete="new-password" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-12 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                    <button type="button"
                            @click="show = !show"
                            :aria-label="show ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                            :aria-pressed="show.toString()"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800">
                        <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 4.411m0 0L21 21"/></svg>
                    </button>
                </div>
                @error('new_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div x-data="{ show: false }">
                <label for="new_password_confirmation" class="mb-1.5 block text-sm font-semibold text-slate-700">Konfirmasi kata sandi baru</label>
                <div class="relative">
                    <input id="new_password_confirmation" name="new_password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 pr-12 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                    <button type="button"
                            @click="show = !show"
                            :aria-label="show ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                            :aria-pressed="show.toString()"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-800">
                        <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 4.411m0 0L21 21"/></svg>
                    </button>
                </div>
            </div>

            <div class="sm:col-span-2"><x-button type="submit" variant="primary" size="lg">Simpan kata sandi</x-button></div>
        </form>

        <x-slot:aside>
            <div class="space-y-4 lg:sticky lg:top-6">
                <section class="cu-card p-5" aria-labelledby="password-criteria-heading">
                    <h2 id="password-criteria-heading" class="font-heading text-base font-bold text-[#124143]">Kriteria kata sandi</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li data-password-criterion="length" class="flex items-center gap-2 text-slate-500"><span aria-hidden="true">○</span><span>Minimal 8 karakter</span></li>
                        <li data-password-criterion="uppercase" class="flex items-center gap-2 text-slate-500"><span aria-hidden="true">○</span><span>Memiliki huruf besar</span></li>
                        <li data-password-criterion="lowercase" class="flex items-center gap-2 text-slate-500"><span aria-hidden="true">○</span><span>Memiliki huruf kecil</span></li>
                        <li data-password-criterion="number" class="flex items-center gap-2 text-slate-500"><span aria-hidden="true">○</span><span>Memiliki angka</span></li>
                        <li data-password-criterion="symbol" class="flex items-center gap-2 text-slate-500"><span aria-hidden="true">○</span><span>Memiliki simbol</span></li>
                    </ul>
                </section>

                <x-card variant="white" padding="p-5">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Tips keamanan</h2>
                    <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-xs leading-5 text-slate-600">
                        <li>Hindari menggunakan ulang kata sandi dari layanan lain.</li>
                        <li>Jangan gunakan tanggal lahir, nama, atau kata umum yang mudah ditebak.</li>
                        <li>Simpan kata sandi menggunakan pengelola kata sandi tepercaya.</li>
                    </ul>
                </x-card>
            </div>
        </x-slot:aside>
    </x-page-layout>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const password = document.getElementById('new_password');
        const criteria = {
            length: value => value.length >= 8,
            uppercase: value => /[A-Z]/.test(value),
            lowercase: value => /[a-z]/.test(value),
            number: value => /[0-9]/.test(value),
            symbol: value => /[^A-Za-z0-9]/.test(value),
        };

        password.addEventListener('input', () => {
            Object.entries(criteria).forEach(([name, check]) => {
                const item = document.querySelector(`[data-password-criterion="${name}"]`);
                const icon = item.querySelector('span');
                const valid = check(password.value);
                item.classList.toggle('text-emerald-700', valid);
                item.classList.toggle('text-slate-500', !valid);
                icon.textContent = valid ? '✓' : '○';
            });
        });
    });
</script>
@endsection
