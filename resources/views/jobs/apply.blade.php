@extends('layouts.app')

@section('title', 'Lamar '.$job->title)

@section('content')
<div class="space-y-6">
    <x-breadcrumb :items="[
        ['label' => $job->type === 'magang' ? 'Magang' : 'Lowongan', 'url' => $job->type === 'magang' ? route('magang.index') : route('lowongan.index')],
        ['label' => $job->title, 'url' => $job->type === 'magang' ? route('magang.show', $job) : route('lowongan.show', $job)],
        ['label' => 'Kirim lamaran'],
    ]" />

    <x-page-header
        variant="user"
        title="Kirim lamaran"
        :description="'Lengkapi informasi di bawah ini untuk melamar '.($job->type === 'magang' ? 'magang' : 'pekerjaan').'.'" />

    <x-page-layout aside-label="Ringkasan lowongan">
        <div>
            <ol aria-label="Langkah lamaran" class="mb-6 grid grid-cols-3 gap-2">
                <li aria-current="step" class="rounded-xl border border-brand-teal bg-brand-teal p-3 text-center text-xs font-bold text-white sm:text-sm">1. Data diri</li>
                <li class="rounded-xl border border-teal-200 bg-brand-teal-soft p-3 text-center text-xs font-semibold text-brand-teal sm:text-sm">2. CV</li>
                <li class="rounded-xl border border-slate-200 bg-white p-3 text-center text-xs font-semibold text-slate-600 sm:text-sm">3. Kirim</li>
            </ol>

            <form method="POST" action="{{ route('jobs.apply.store', $job) }}" enctype="multipart/form-data" class="cu-card space-y-5 p-5 sm:p-6">
                @csrf
                <p class="text-xs text-slate-500"><span class="text-rose-600">*</span> wajib diisi</p>

                <x-form-field name="full_name" label="Nama lengkap" required help="Tulis sesuai KTP atau ijazah agar mudah diverifikasi perusahaan.">
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', auth()->user()->name) }}" required autocomplete="name"
                           aria-describedby="full_name-help"
                           class="cu-field">
                </x-form-field>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="phone" label="Nomor telepon" required help="Nomor aktif (diutamakan WhatsApp) untuk dihubungi rekruter.">
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" required autocomplete="tel"
                               placeholder="812 3456 7890"
                               aria-describedby="phone-help"
                               class="cu-field">
                    </x-form-field>

                    <x-form-field name="email" label="Email" required help="Kabar status lamaran akan dikirim ke alamat email ini.">
                        <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="email"
                               aria-describedby="email-help"
                               class="cu-field">
                    </x-form-field>
                </div>

                <x-form-field name="domicile" label="Lokasi domisili" required help="Kota tempat tinggalmu saat ini, mis. Surabaya, Jawa Timur.">
                    <input id="domicile" name="domicile" type="text" value="{{ old('domicile', auth()->user()->location) }}" required autocomplete="address-level2"
                           placeholder="Kota, Provinsi"
                           aria-describedby="domicile-help"
                           class="cu-field">
                </x-form-field>

                <x-form-field name="cv" label="CV (PDF, maksimal 2 MB)" required help="Dokumen disimpan dengan aman dan hanya dapat diakses oleh kamu dan admin.">
                    <x-file-picker
                        name="cv"
                        button-text="Pilih file CV"
                        accept=".pdf,application/pdf"
                        required
                        aria-describedby="cv-help"
                        id="cv" />
                </x-form-field>

                @error('job_listing_id') <p class="text-sm text-rose-800" role="alert">{{ $message }}</p> @enderror
                <x-button type="submit" variant="primary" size="lg" class="w-full">Kirim lamaran</x-button>
            </form>
        </div>

        <x-slot:aside>
            <x-card variant="white" padding="p-5">
                <h2 class="font-heading text-base font-bold text-brand-teal">Posisi yang dilamar</h2>
                <p class="mt-2 font-semibold text-slate-800">{{ $job->title }}</p>
                <p class="mt-0.5 text-sm text-slate-600">{{ $job->company_name }}</p>
                @if($job->location)
                    <p class="mt-2 text-xs text-slate-500">Lokasi: {{ $job->location }}</p>
                @endif
            </x-card>
        </x-slot:aside>
    </x-page-layout>
</div>
@endsection
