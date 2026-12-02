@extends('layouts.admin')

@php
    $sectionName = $type === 'magang' ? 'Magang' : 'Lowongan';
    $formTitle = ($job->exists ? 'Ubah ' : 'Tambah ').strtolower($sectionName);
    $indexUrl = route('admin.jobs.index', ['type' => $type]);
@endphp

@section('title', $formTitle)

@section('content')
<x-breadcrumb :items="[
    ['label' => $sectionName, 'url' => $indexUrl],
    ['label' => $formTitle],
]" />
<x-page-header
    variant="user"
    :title="$formTitle"
    description="Lengkapi informasi peluang agar calon pelamar mendapat gambaran yang jelas." />

<x-page-layout gap="gap-4" aside-label="Panduan pengisian {{ strtolower($sectionName) }}">
    <x-card
        as="form"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $job->exists ? route('admin.jobs.update', ['type' => $type, 'job' => $job]) : route('admin.jobs.store', ['type' => $type]) }}"
        padding="p-4 sm:p-5"
        class="grid gap-x-4 gap-y-3 sm:grid-cols-2"
        x-data="{ submitting: false }"
        @submit="submitting = true">
        @csrf
        @if($job->exists) @method('PUT') @endif

        <p class="sm:col-span-2 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>

        <x-form-field name="title" label="Judul posisi" required help="Nama posisi yang jelas, mis. Staf Akuntansi atau Web Developer.">
            <input id="title" name="title" type="text" value="{{ old('title', $job->title) }}" required class="cu-field"
                aria-describedby="title-help{{ $errors->has('title') ? ' title-error' : '' }}" aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="company_name" label="Nama perusahaan" required help="Nama perusahaan yang membuka lowongan.">
            <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $job->company_name) }}" required class="cu-field"
                aria-describedby="company_name-help{{ $errors->has('company_name') ? ' company_name-error' : '' }}" aria-invalid="{{ $errors->has('company_name') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="company_logo" label="Logo perusahaan" status="optional" help="PNG, JPG, atau WEBP, maksimal 2 MB. Disarankan persegi (400x400 px). Tanpa logo, tampil inisial perusahaan.">
            @if($job->company_logo)
                <img src="{{ asset('storage/'.$job->company_logo) }}" alt="Logo {{ $job->company_name }}" class="mb-3 h-14 w-14 rounded-lg border border-slate-200 object-contain">
            @endif
            <x-file-picker
                name="company_logo"
                button-text="Pilih file"
                accept="image/png,image/jpeg,image/webp"
                preview
                preview-alt="Pratinjau logo perusahaan"
                described-by="company_logo-help"
                :show-error="false" />
        </x-form-field>

        <x-form-field name="location" label="Lokasi" required help="Kota penempatan, mis. Surabaya, Jawa Timur.">
            <input id="location" name="location" type="text" value="{{ old('location', $job->location) }}" required class="cu-field"
                aria-describedby="location-help{{ $errors->has('location') ? ' location-error' : '' }}" aria-invalid="{{ $errors->has('location') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="type" label="Tipe" required help="Ditentukan dari menu Lowongan atau Magang.">
            <span id="type" class="cu-field flex items-center bg-slate-50" aria-describedby="type-help{{ $errors->has('type') ? ' type-error' : '' }}" aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}">{{ $sectionName }}</span>
        </x-form-field>

        <x-form-field name="work_system" label="Sistem kerja" required help="Pilih dari saran atau ketik sendiri. Dipakai untuk filter pengguna.">
            <input id="work_system" name="work_system" type="text" list="work-system-suggestions" value="{{ old('work_system', $job->work_system) }}" required class="cu-field"
                aria-describedby="work_system-help{{ $errors->has('work_system') ? ' work_system-error' : '' }}" aria-invalid="{{ $errors->has('work_system') ? 'true' : 'false' }}">
            <datalist id="work-system-suggestions">
                <option value="Full Time"></option>
                <option value="Part Time"></option>
                <option value="Hybrid"></option>
                <option value="Remote"></option>
                <option value="Onsite"></option>
            </datalist>
        </x-form-field>

        @if($type === 'magang')
            <x-form-field name="duration" label="Durasi" required help="Mis. 3 Bulan atau 3-6 Bulan.">
                <input id="duration" name="duration" type="text" value="{{ old('duration', $job->duration) }}" required class="cu-field"
                    aria-describedby="duration-help{{ $errors->has('duration') ? ' duration-error' : '' }}" aria-invalid="{{ $errors->has('duration') ? 'true' : 'false' }}">
            </x-form-field>
        @else
            <input type="hidden" name="duration" value="{{ old('duration', $job->duration) }}">
        @endif

        <x-form-field name="department" label="Bidang atau departemen" status="optional" help="Mis. Keuangan &amp; Akuntansi. Dipakai untuk filter pengguna.">
            <input id="department" name="department" type="text" value="{{ old('department', $job->department) }}" class="cu-field"
                aria-describedby="department-help{{ $errors->has('department') ? ' department-error' : '' }}" aria-invalid="{{ $errors->has('department') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="salary_min" :label="$type === 'magang' ? 'Uang saku minimum' : 'Gaji minimum'" status="optional" help="Angka tanpa titik, per bulan. Kosongkan bila tidak dicantumkan.">
            <div class="flex">
                <span class="inline-flex min-h-10 items-center rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 px-3 text-sm text-slate-600">Rp</span>
                <input id="salary_min" name="salary_min" type="number" inputmode="numeric" min="0" value="{{ old('salary_min', $job->salary_min) }}" class="cu-field rounded-l-none"
                    aria-describedby="salary_min-help{{ $errors->has('salary_min') ? ' salary_min-error' : '' }}" aria-invalid="{{ $errors->has('salary_min') ? 'true' : 'false' }}">
            </div>
        </x-form-field>

        <x-form-field name="salary_max" :label="$type === 'magang' ? 'Uang saku maksimum' : 'Gaji maksimum'" status="optional" help="Angka tanpa titik, per bulan. Kosongkan bila tidak dicantumkan.">
            <div class="flex">
                <span class="inline-flex min-h-10 items-center rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 px-3 text-sm text-slate-600">Rp</span>
                <input id="salary_max" name="salary_max" type="number" inputmode="numeric" min="0" value="{{ old('salary_max', $job->salary_max) }}" class="cu-field rounded-l-none"
                    aria-describedby="salary_max-help{{ $errors->has('salary_max') ? ' salary_max-error' : '' }}" aria-invalid="{{ $errors->has('salary_max') ? 'true' : 'false' }}">
            </div>
        </x-form-field>

        <x-form-field name="deadline" label="Batas lamaran" status="optional" help="Setelah tanggal ini lowongan otomatis tidak bisa dilamar. Kosongkan bila tanpa batas waktu.">
            <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $job->deadline?->format('Y-m-d')) }}" class="cu-field"
                aria-describedby="deadline-help{{ $errors->has('deadline') ? ' deadline-error' : '' }}" aria-invalid="{{ $errors->has('deadline') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="status" label="Status" required help="Draft: belum tampil. Terbit: tampil dan bisa dilamar. Ditutup: tidak tampil di daftar dan tidak bisa dilamar.">
            <select id="status" name="status" required class="cu-field" aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}" aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                @php($selectedStatus = old('status', $job->status ?: 'draft'))
                <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
                <option value="terbit" @selected($selectedStatus === 'terbit')>Terbit</option>
                <option value="ditutup" @selected($selectedStatus === 'ditutup')>Ditutup</option>
            </select>
        </x-form-field>

        <x-form-field name="is_featured" label="Peluang pilihan" status="optional" help="Tampil di landing page dengan lencana Pilihan.">
            <label for="is_featured" class="relative inline-flex min-h-10 cursor-pointer items-center gap-3 text-sm text-slate-700">
                <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $job->is_featured))
                    class="peer sr-only"
                    aria-describedby="is_featured-help{{ $errors->has('is_featured') ? ' is_featured-error' : '' }}" aria-invalid="{{ $errors->has('is_featured') ? 'true' : 'false' }}">
                <span aria-hidden="true" class="relative h-6 w-11 rounded-full bg-slate-300 transition after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-brand-teal peer-checked:after:translate-x-5 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-teal"></span>
                <span>Tampilkan sebagai peluang pilihan</span>
            </label>
        </x-form-field>

        <x-form-field name="description" label="Deskripsi" required help="Ringkas tugas dan tanggung jawab dalam 2-4 kalimat." class="sm:col-span-2">
            <textarea id="description" name="description" rows="4" required class="cu-field"
                aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description', $job->description) }}</textarea>
        </x-form-field>

        <x-form-field name="qualifications" label="Kualifikasi" required help="Satu poin per baris (tekan Enter), mis. Minimal S1 Akuntansi." class="sm:col-span-2">
            <textarea id="qualifications" name="qualifications" rows="4" required class="cu-field"
                aria-describedby="qualifications-help{{ $errors->has('qualifications') ? ' qualifications-error' : '' }}" aria-invalid="{{ $errors->has('qualifications') ? 'true' : 'false' }}">{{ old('qualifications', $job->qualifications) }}</textarea>
        </x-form-field>

        <div class="sm:col-span-2 flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
            <x-button as="a" :href="$indexUrl" variant="outline">Batal</x-button>
            <button type="submit" :disabled="submitting" :aria-busy="submitting" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand-teal px-6 py-3.5 text-base font-semibold text-white shadow-sm transition duration-200 hover:bg-brand-teal-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal active:translate-y-px disabled:pointer-events-none disabled:opacity-55">
                <span x-text="submitting ? 'Menyimpan…' : 'Simpan'">Simpan</span>
            </button>
        </div>
    </x-card>

    <x-slot:aside>
        <div class="space-y-4 lg:sticky lg:top-20">
            <x-card padding="p-4">
                <h2 class="font-heading text-base font-bold text-brand-teal">Keterangan pengisian</h2>
                <ul class="mt-3 space-y-2 text-sm leading-5 text-slate-600">
                    <li><span class="font-bold text-rose-600">*</span> wajib diisi</li>
                    <li><span class="font-semibold text-slate-700">Opsional</span> boleh dikosongkan</li>
                    <li><span class="font-semibold text-slate-700">Draft:</span> belum tampil di daftar pengguna.</li>
                    <li><span class="font-semibold text-slate-700">Terbit:</span> tampil dan bisa dilamar.</li>
                    <li><span class="font-semibold text-slate-700">Ditutup:</span> tidak tampil di daftar dan tidak bisa dilamar.</li>
                </ul>
            </x-card>

            <x-card padding="p-4">
                <h2 class="font-heading text-base font-bold text-brand-teal">Sebelum menerbitkan</h2>
                <ul class="mt-3 space-y-2 text-sm leading-5 text-slate-600">
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Judul dan perusahaan jelas.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Kualifikasi ditulis satu poin per baris.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Batas lamaran diisi bila ada.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Logo diunggah bila tersedia.</span></li>
                </ul>
            </x-card>
        </div>
    </x-slot:aside>
</x-page-layout>
@endsection
