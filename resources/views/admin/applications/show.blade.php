@extends('layouts.admin')

@section('title', 'Detail pelamar')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Pelamar', 'url' => route('admin.applications.index')],
    ['label' => $application->full_name],
]" />
<x-page-header
    variant="user"
    :title="$application->full_name"
    :description="'Lamaran untuk '.($application->jobListing?->title ?? 'Lowongan tidak tersedia')">
    <x-slot:actions>
        <x-button as="a" :href="route('admin.applications.index')" variant="outline">Kembali ke pelamar</x-button>
    </x-slot:actions>
</x-page-header>

<x-page-layout gap="gap-4" aside-label="Informasi lamaran dan tindakan">
    <x-card as="section" padding="p-4 sm:p-5">
        <h2 class="font-heading text-lg font-bold text-brand-teal">Profil</h2>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-slate-500">Nama</dt>
                <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $application->full_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Email</dt>
                <dd class="mt-0.5 break-all text-sm text-slate-800">{{ $application->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Telepon</dt>
                <dd class="mt-0.5 text-sm text-slate-800">{{ $application->phone_display ?: 'Belum diisi' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-slate-500">Domisili</dt>
                <dd class="mt-0.5 text-sm text-slate-800">{{ $application->domicile ?: 'Belum diisi' }}</dd>
            </div>
        </dl>
        <div class="mt-4 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-semibold text-slate-800">Tentang saya</h3>
            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $application->user->bio ?: 'Belum ada ringkasan profil.' }}</p>
        </div>
    </x-card>

    <x-card as="section" padding="p-4 sm:p-5">
        <h2 class="font-heading text-lg font-bold text-brand-teal">Skill</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @forelse($application->user->skills as $skill)
                <x-badge variant="teal-light" size="sm">{{ $skill->skill_name }}</x-badge>
            @empty
                <p class="text-sm text-slate-500">Belum ada skill.</p>
            @endforelse
        </div>
    </x-card>

    <div class="grid gap-4 xl:grid-cols-2">
        <x-card as="section" padding="p-4 sm:p-5">
            <h2 class="font-heading text-lg font-bold text-brand-teal">Pendidikan</h2>
            <div class="mt-3 space-y-3">
                @forelse($application->user->educations as $education)
                    <div class="border-l-2 border-brand-teal/20 pl-3">
                        <p class="text-sm font-semibold text-slate-900">{{ $education->institution }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $education->major }} · {{ $education->start_year }}–{{ $education->end_year ?: 'Sekarang' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data pendidikan.</p>
                @endforelse
            </div>
        </x-card>

        <x-card as="section" padding="p-4 sm:p-5">
            <h2 class="font-heading text-lg font-bold text-brand-teal">Pengalaman</h2>
            <div class="mt-3 space-y-3">
                @forelse($application->user->experiences as $experience)
                    <div class="border-l-2 border-brand-teal/20 pl-3">
                        <p class="text-sm font-semibold text-slate-900">{{ $experience->position }} · {{ $experience->company }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $experience->period }}</p>
                        @if($experience->description)
                            <p class="mt-1 text-xs leading-5 text-slate-600">{{ \Illuminate\Support\Str::limit($experience->description, 160) }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pengalaman.</p>
                @endforelse
            </div>
        </x-card>
    </div>

    @php
        $cvDisk = \Illuminate\Support\Facades\Storage::disk('local');
        $cvExists = filled($application->cv_path) && $cvDisk->exists($application->cv_path);
        $cvSize = $cvExists ? $cvDisk->size($application->cv_path) : null;
    @endphp
    <x-card as="section" padding="p-4 sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h2 class="font-heading text-lg font-bold text-brand-teal">CV</h2>
                <p class="mt-1 truncate text-sm font-medium text-slate-800">{{ basename((string) $application->cv_path) }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if($cvSize !== null)
                        {{ $cvSize >= 1048576 ? number_format($cvSize / 1048576, 1, ',', '.').' MB' : number_format($cvSize / 1024, 1, ',', '.').' KB' }}
                    @else
                        Berkas tidak tersedia
                    @endif
                    · Dikirim {{ $application->created_at->locale('id')->translatedFormat('d M Y, H:i') }}
                </p>
            </div>
            <x-button as="a" :href="route('admin.applications.cv', $application)" variant="primary">Unduh CV</x-button>
        </div>
    </x-card>

    <x-slot:aside>
        <div class="space-y-4 lg:sticky lg:top-20">
            <x-card padding="p-4">
                <h2 class="font-heading text-base font-bold text-brand-teal">Lamaran</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Posisi</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $application->jobListing?->title ?? 'Lowongan tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Perusahaan</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $application->jobListing?->company_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tanggal lamaran</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $application->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-xs text-slate-500">Status</dt>
                        <dd>
                            <x-badge :variant="match($application->status) { 'Diterima' => 'success', 'Diproses' => 'warning', 'Ditolak' => 'danger', default => 'default' }" size="sm">
                                {{ $application->status }}
                            </x-badge>
                        </dd>
                    </div>
                </dl>
            </x-card>

            @if($application->canChangeStatus())
                <x-card
                    as="form"
                    method="POST"
                    :action="route('admin.applications.update', $application)"
                    padding="p-4"
                    x-data="{ selectedStatus: @js(old('status', $application->status)) }"
                    @submit="if (selectedStatus === 'Ditolak' && !window.confirm('Tolak lamaran ini?')) $event.preventDefault()">
                    @csrf
                    @method('PATCH')
                    <h2 class="font-heading text-base font-bold text-brand-teal">Ubah status</h2>
                    <div class="mt-3 space-y-3">
                        <x-select
                            name="status"
                            label="Status lamaran"
                            :selected="old('status', $application->status)"
                            :options="['Diproses' => 'Diproses', 'Diterima' => 'Diterima', 'Ditolak' => 'Ditolak']"
                            required
                            x-model="selectedStatus" />
                        <x-form-field name="notes" label="Catatan" status="optional" help="Catatan terlihat oleh pelamar. Opsional.">
                            <textarea id="notes" name="notes" rows="4" maxlength="5000" class="cu-field"
                                      aria-describedby="notes-help{{ $errors->has('notes') ? ' notes-error' : '' }}"
                                      aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}">{{ old('notes', $application->notes) }}</textarea>
                        </x-form-field>
                        <x-button type="submit" variant="primary" class="w-full">Simpan perubahan</x-button>
                    </div>
                </x-card>
            @else
                <x-card padding="p-4">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Ubah status</h2>
                    <p class="mt-3 flex items-start gap-2 text-sm leading-5 text-slate-700">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                            <path stroke-linecap="round" stroke-width="1.8" d="M12 11v5m0-8h.01" />
                        </svg>
                        <span>Lamaran ini dibatalkan oleh pelamar pada {{ $application->updated_at->locale('id')->translatedFormat('d M Y, H:i') }}. Status tidak dapat diubah.</span>
                    </p>
                </x-card>
            @endif
        </div>
    </x-slot:aside>
</x-page-layout>
@endsection
