@extends('layouts.admin')

@php
    $formTitle = ($training->exists ? 'Ubah ' : 'Tambah ').'pelatihan';
    $indexUrl = route('admin.trainings.index');
@endphp

@section('title', $formTitle)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Pelatihan', 'url' => $indexUrl],
    ['label' => $formTitle],
]" />
<x-page-header
    variant="user"
    :title="$formTitle"
    description="Atur jadwal, mentor, materi, dan kuota peserta." />

<x-page-layout gap="gap-4" aside-label="Panduan pengisian pelatihan">
    <x-card
        as="form"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $training->exists ? route('admin.trainings.update', $training) : route('admin.trainings.store') }}"
        padding="p-4 sm:p-5"
        class="grid gap-x-4 gap-y-3 sm:grid-cols-2"
        x-data="{ submitting: false }"
        @submit="submitting = true">
        @csrf
        @if($training->exists) @method('PUT') @endif

        <p class="sm:col-span-2 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> wajib diisi</p>

        <x-form-field name="title" label="Judul" required help="Nama pelatihan yang singkat dan jelas." class="sm:col-span-2">
            <input id="title" name="title" type="text" value="{{ old('title', $training->title) }}" required class="cu-field"
                aria-describedby="title-help{{ $errors->has('title') ? ' title-error' : '' }}" aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="category" label="Kategori" required help="Premium hanya bisa diikuti pengguna dengan langganan aktif.">
            @php($selectedCategory = old('category', $training->category))
            <select id="category" name="category" required class="cu-field" aria-describedby="category-help{{ $errors->has('category') ? ' category-error' : '' }}" aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}">
                <option value="">Pilih kategori</option>
                <option value="Gratis" @selected($selectedCategory === 'Gratis')>Gratis</option>
                <option value="Premium" @selected($selectedCategory === 'Premium')>Premium</option>
            </select>
        </x-form-field>

        <x-form-field name="schedule_date" label="Tanggal" required help="Waktu setempat (WIB). Tombol Join Zoom aktif 30 menit sebelum mulai.">
            <input id="schedule_date" name="schedule_date" type="date" value="{{ old('schedule_date', $training->schedule_date?->format('Y-m-d')) }}" required class="cu-field"
                aria-describedby="schedule_date-help{{ $errors->has('schedule_date') ? ' schedule_date-error' : '' }}" aria-invalid="{{ $errors->has('schedule_date') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="start_time" label="Jam mulai" required help="Waktu setempat (WIB). Tombol Join Zoom aktif 30 menit sebelum mulai.">
            <input id="start_time" name="start_time" type="time" value="{{ old('start_time', $training->start_time ? substr($training->start_time, 0, 5) : '') }}" required class="cu-field"
                aria-describedby="start_time-help{{ $errors->has('start_time') ? ' start_time-error' : '' }}" aria-invalid="{{ $errors->has('start_time') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="end_time" label="Jam selesai" required help="Waktu setempat (WIB). Tombol Join Zoom aktif 30 menit sebelum mulai.">
            <input id="end_time" name="end_time" type="time" value="{{ old('end_time', $training->end_time ? substr($training->end_time, 0, 5) : '') }}" required class="cu-field"
                aria-describedby="end_time-help{{ $errors->has('end_time') ? ' end_time-error' : '' }}" aria-invalid="{{ $errors->has('end_time') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="zoom_link" label="Link Zoom" required help="Tempel tautan rapat lengkap (https://...). Hanya terlihat oleh peserta yang terdaftar." class="sm:col-span-2">
            <input id="zoom_link" name="zoom_link" type="url" value="{{ old('zoom_link', $training->zoom_link) }}" required class="cu-field"
                aria-describedby="zoom_link-help{{ $errors->has('zoom_link') ? ' zoom_link-error' : '' }}" aria-invalid="{{ $errors->has('zoom_link') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="mentor_name" label="Nama mentor" required help="Nama mentor yang membawakan pelatihan.">
            <input id="mentor_name" name="mentor_name" type="text" value="{{ old('mentor_name', $training->mentor_name) }}" required class="cu-field"
                aria-describedby="mentor_name-help{{ $errors->has('mentor_name') ? ' mentor_name-error' : '' }}" aria-invalid="{{ $errors->has('mentor_name') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="mentor_role" label="Jabatan mentor" required help="Mis. Data Analyst.">
            <input id="mentor_role" name="mentor_role" type="text" value="{{ old('mentor_role', $training->mentor_role) }}" required class="cu-field"
                aria-describedby="mentor_role-help{{ $errors->has('mentor_role') ? ' mentor_role-error' : '' }}" aria-invalid="{{ $errors->has('mentor_role') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="mentor_avatar" label="Foto mentor" status="optional" help="Persegi, maksimal 2 MB. Tanpa foto, tampil inisial.">
            @if($training->mentor_avatar)
                <img src="{{ asset('storage/'.$training->mentor_avatar) }}" alt="Foto {{ $training->mentor_name }}" class="mb-3 h-14 w-14 rounded-full object-cover">
            @endif
            <x-file-picker
                name="mentor_avatar"
                button-text="Pilih file"
                accept="image/png,image/jpeg,image/webp"
                preview
                preview-alt="Pratinjau foto mentor"
                described-by="mentor_avatar-help"
                :show-error="false" />
        </x-form-field>

        <x-form-field name="duration" label="Durasi" required help="Mis. 6 Pertemuan.">
            <input id="duration" name="duration" type="text" value="{{ old('duration', $training->duration) }}" required class="cu-field"
                aria-describedby="duration-help{{ $errors->has('duration') ? ' duration-error' : '' }}" aria-invalid="{{ $errors->has('duration') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="level" label="Level" required help="Mis. Pemula atau Menengah - Mahir.">
            <input id="level" name="level" type="text" value="{{ old('level', $training->level) }}" required class="cu-field"
                aria-describedby="level-help{{ $errors->has('level') ? ' level-error' : '' }}" aria-invalid="{{ $errors->has('level') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="quota" label="Kuota" status="optional" help="Jumlah peserta maksimum. Kosongkan bila tanpa batas.">
            <input id="quota" name="quota" type="number" inputmode="numeric" min="1" value="{{ old('quota', $training->quota) }}" class="cu-field"
                aria-describedby="quota-help{{ $errors->has('quota') ? ' quota-error' : '' }}" aria-invalid="{{ $errors->has('quota') ? 'true' : 'false' }}">
        </x-form-field>

        <x-form-field name="thumbnail" label="Thumbnail" status="optional" help="Poster 16:9 (disarankan 1280x720 px), maksimal 2 MB.">
            @if($training->thumbnail)
                <img src="{{ asset('storage/'.$training->thumbnail) }}" alt="Thumbnail {{ $training->title }}" class="mb-3 h-14 w-24 rounded-lg object-cover">
            @endif
            <x-file-picker
                name="thumbnail"
                button-text="Pilih file"
                accept="image/png,image/jpeg,image/webp"
                preview
                preview-alt="Pratinjau thumbnail pelatihan"
                preview-class="mb-3 h-16 w-28 rounded-lg border border-slate-200 object-cover"
                described-by="thumbnail-help"
                :show-error="false" />
        </x-form-field>

        <x-form-field name="status" label="Status" required help="Draft: belum tampil. Terbit: tampil dan bisa didaftari.">
            @php($selectedStatus = old('status', $training->status ?: 'draft'))
            <select id="status" name="status" required class="cu-field" aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}" aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
                <option value="terbit" @selected($selectedStatus === 'terbit')>Terbit</option>
            </select>
        </x-form-field>

        <x-form-field name="description" label="Deskripsi" required help="Gambaran pelatihan dalam 2-4 kalimat." class="sm:col-span-2">
            <textarea id="description" name="description" rows="4" required class="cu-field"
                aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description', $training->description) }}</textarea>
        </x-form-field>

        <x-form-field name="syllabus" label="Silabus" required help="Satu materi per baris (tekan Enter)." class="sm:col-span-2">
            <textarea id="syllabus" name="syllabus" rows="4" required class="cu-field"
                aria-describedby="syllabus-help{{ $errors->has('syllabus') ? ' syllabus-error' : '' }}" aria-invalid="{{ $errors->has('syllabus') ? 'true' : 'false' }}">{{ old('syllabus', $training->syllabus) }}</textarea>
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
                    <li><span class="font-semibold text-slate-700">Terbit:</span> tampil dan bisa didaftari.</li>
                </ul>
            </x-card>

            <x-card padding="p-4">
                <h2 class="font-heading text-base font-bold text-brand-teal">Sebelum menerbitkan</h2>
                <ul class="mt-3 space-y-2 text-sm leading-5 text-slate-600">
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Judul dan mentor jelas.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Silabus ditulis satu materi per baris.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Jadwal dan tautan Zoom sudah sesuai.</span></li>
                    <li class="flex gap-2"><span class="text-brand-teal" aria-hidden="true">✓</span><span>Thumbnail diunggah bila tersedia.</span></li>
                </ul>
            </x-card>
        </div>
    </x-slot:aside>
</x-page-layout>
@endsection
