@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')
<div class="space-y-6">
    <x-breadcrumb :items="[
        ['label' => 'Profil', 'url' => route('profil.index')],
        ['label' => 'Edit profil'],
    ]" />
    <x-page-header variant="user" title="Edit profil" description="Perbarui informasi diri, keterampilan, pendidikan, dan pengalamanmu.">
        <x-slot:actions>
            <x-button as="a" :href="route('profil.index')" variant="secondary">Lihat profil</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-page-layout aside-label="Kelengkapan profil">
        <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="cu-card grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
            @csrf
            @method('PATCH')

            <p class="text-xs text-slate-500 sm:col-span-2">
                <span class="text-rose-600">*</span> wajib diisi
            </p>

            <div class="flex flex-col items-start gap-4 sm:col-span-2 sm:flex-row sm:items-center">
                @if($user->avatar)
                    <img src="{{ asset('storage/'.$user->avatar) }}" alt="{{ $user->name }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover">
                @else
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-[#124143] text-2xl font-bold text-white" aria-label="Avatar {{ $user->name }}">
                        {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                    </div>
                @endif
                <div class="w-full">
                    <x-form-field
                        name="avatar"
                        label="Foto profil"
                        status="optional"
                        help="Gunakan foto wajah yang jelas. JPG, PNG, atau WEBP, maksimal 2 MB.">
                        <x-file-picker
                            name="avatar"
                            button-text="Pilih foto"
                            accept="image/*"
                            aria-describedby="avatar-help"
                            id="avatar" />
                    </x-form-field>
                </div>
            </div>

            <x-form-field
                name="name"
                label="Nama lengkap"
                required
                help="Tulis sesuai KTP atau ijazah. Nama ini dilihat perusahaan saat kamu melamar."
                class="sm:col-span-2">
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                       placeholder="Contoh: Fauzan Abdillah"
                       aria-describedby="name-help"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
            </x-form-field>

            <x-form-field
                name="phone"
                label="No. telepon"
                status="for-apply"
                help="Nomor aktif, sebaiknya yang terhubung WhatsApp, agar perusahaan mudah menghubungimu.">
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"
                       placeholder="812 3456 7890"
                       aria-describedby="phone-help"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
            </x-form-field>

            <x-form-field
                name="gender"
                label="Jenis kelamin"
                status="optional"
                help="Boleh dikosongkan.">
                @php
                    $genderOptions = ['Laki-laki', 'Perempuan'];
                    $genderValue = old('gender', in_array($user->gender, $genderOptions, true) ? $user->gender : '');
                    if (! in_array($genderValue, $genderOptions, true)) {
                        $genderValue = '';
                    }
                @endphp
                <select id="gender" name="gender"
                        aria-describedby="gender-help"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                    <option value="" @selected($genderValue === '')>Pilih jenis kelamin</option>
                    @foreach($genderOptions as $gender)
                        <option value="{{ $gender }}" @selected($genderValue === $gender)>{{ $gender }}</option>
                    @endforeach
                </select>
            </x-form-field>

            <x-form-field
                name="email"
                label="Email"
                required
                help="Dipakai untuk masuk dan menerima kabar lamaran. Jika diganti, kamu perlu memverifikasi ulang.">
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                       aria-describedby="email-help"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
            </x-form-field>

            <x-form-field
                name="location"
                label="Lokasi"
                status="for-apply"
                help="Kota tempat tinggalmu saat ini, mis. Surabaya, Jawa Timur. Bisa diisi otomatis lewat tombol di bawah.">
                <input id="location" name="location" type="text" value="{{ old('location', $user->location) }}"
                       placeholder="Kota, Provinsi"
                       aria-describedby="location-help"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <button type="button"
                            id="detect-location-btn"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-[#124143]/25 bg-[#124143]/5 px-3 py-1.5 text-xs font-semibold text-[#124143] transition hover:bg-[#124143]/10 disabled:cursor-not-allowed disabled:opacity-60">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span id="detect-location-label">Gunakan Lokasi Terkini</span>
                    </button>
                </div>
                <p id="location-info" class="mt-1.5 hidden text-xs text-slate-600" role="status"></p>
                <div id="location-error-box" class="mt-2 hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800" role="alert">
                    <p id="location-error-text"></p>
                    <button type="button" id="retry-location-btn" class="mt-1.5 hidden font-semibold text-[#124143] underline underline-offset-2 hover:text-[#0d2f31]">
                        Coba lagi
                    </button>
                </div>
            </x-form-field>

            @php
                $bioValue = (string) old('bio', $user->bio ?? '');
            @endphp
            <x-form-field
                name="bio"
                label="Tentang saya"
                status="Opsional, disarankan"
                help="Ceritakan singkat latar belakang, minat, dan tujuan kariermu (2-3 kalimat)."
                class="sm:col-span-2">
                <x-slot:labelActions>
                    <span id="bio-counter" class="text-xs font-medium text-slate-500">{{ mb_strlen($bioValue) }}/500</span>
                </x-slot:labelActions>
                <textarea id="bio" name="bio" rows="4" maxlength="500"
                          aria-describedby="bio-help"
                          class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">{{ $bioValue }}</textarea>
            </x-form-field>

            @php
                $skillRows = old('skills', $user->skills->map(fn ($item) => $item->only(['id', 'skill_name']))->all());
                $educationRows = old('educations', $user->educations->map(fn ($item) => $item->only(['id', 'institution', 'major', 'start_year', 'end_year']))->all());
                $experienceRows = old('experiences', $user->experiences->map(fn ($item) => $item->only(['id', 'position', 'company', 'period', 'description']))->all());
            @endphp

            <section class="space-y-3 border-t border-slate-200 pt-4 sm:col-span-2" aria-describedby="skills-help">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-heading text-lg font-bold text-[#124143]">
                            Skill
                            <span class="ml-1 text-xs font-normal text-slate-500">Opsional, disarankan</span>
                        </h2>
                        <p id="skills-help" class="mt-0.5 text-xs text-slate-500">Tambahkan keahlian yang relevan dengan pekerjaan yang kamu cari, mis. Figma, SQL, Komunikasi.</p>
                    </div>
                    <button type="button" data-add-row="skills" class="text-sm font-bold text-[#124143] underline">Tambah skill</button>
                </div>
                <div id="skills" class="space-y-3">
                    @foreach($skillRows as $index => $row)
                        <div class="flex gap-2"><input type="hidden" name="skills[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}"><input name="skills[{{ $index }}][skill_name]" value="{{ $row['skill_name'] ?? '' }}" placeholder="Contoh: Komunikasi" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-4 py-3 text-sm"><button type="button" data-remove-row class="rounded-lg px-3 text-rose-600">Hapus</button></div>
                    @endforeach
                </div>
                <template id="skills-template"><div class="flex gap-2"><input type="hidden" name="skills[__INDEX__][id]" value=""><input name="skills[__INDEX__][skill_name]" placeholder="Nama skill" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-4 py-3 text-sm"><button type="button" data-remove-row class="rounded-lg px-3 text-rose-600">Hapus</button></div></template>
            </section>

            <section class="space-y-3 border-t border-slate-200 pt-4 sm:col-span-2" aria-describedby="educations-help">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-heading text-lg font-bold text-[#124143]">
                            Pendidikan
                            <span class="ml-1 text-xs font-normal text-slate-500">Opsional</span>
                        </h2>
                        <p id="educations-help" class="mt-0.5 text-xs text-slate-500">Institusi, jurusan, dan tahun masuk atau lulus. Tulis 'Sekarang' jika masih berjalan.</p>
                    </div>
                    <button type="button" data-add-row="educations" class="text-sm font-bold text-[#124143] underline">Tambah pendidikan</button>
                </div>
                <div id="educations" class="space-y-3">
                    @foreach($educationRows as $index => $row)
                        <div class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-2"><input type="hidden" name="educations[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}"><input name="educations[{{ $index }}][institution]" value="{{ $row['institution'] ?? '' }}" placeholder="Institusi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[{{ $index }}][major]" value="{{ $row['major'] ?? '' }}" placeholder="Jurusan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[{{ $index }}][start_year]" value="{{ $row['start_year'] ?? '' }}" placeholder="Tahun mulai" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[{{ $index }}][end_year]" value="{{ $row['end_year'] ?? '' }}" placeholder="Tahun selesai (atau Sekarang)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><button type="button" data-remove-row class="text-left text-sm text-rose-600">Hapus pendidikan</button></div>
                    @endforeach
                </div>
                <template id="educations-template"><div class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-2"><input type="hidden" name="educations[__INDEX__][id]" value=""><input name="educations[__INDEX__][institution]" placeholder="Institusi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[__INDEX__][major]" placeholder="Jurusan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[__INDEX__][start_year]" placeholder="Tahun mulai" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="educations[__INDEX__][end_year]" placeholder="Tahun selesai (atau Sekarang)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><button type="button" data-remove-row class="text-left text-sm text-rose-600">Hapus pendidikan</button></div></template>
            </section>

            <section class="space-y-3 border-t border-slate-200 pt-4 sm:col-span-2" aria-describedby="experiences-help">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-heading text-lg font-bold text-[#124143]">
                            Pengalaman
                            <span class="ml-1 text-xs font-normal text-slate-500">Opsional</span>
                        </h2>
                        <p id="experiences-help" class="mt-0.5 text-xs text-slate-500">Posisi, perusahaan atau organisasi, periode, dan tugas utama. Magang dan kegiatan organisasi juga boleh.</p>
                    </div>
                    <button type="button" data-add-row="experiences" class="text-sm font-bold text-[#124143] underline">Tambah pengalaman</button>
                </div>
                <div id="experiences" class="space-y-3">
                    @foreach($experienceRows as $index => $row)
                        <div class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-2"><input type="hidden" name="experiences[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}"><input name="experiences[{{ $index }}][position]" value="{{ $row['position'] ?? '' }}" placeholder="Posisi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="experiences[{{ $index }}][company]" value="{{ $row['company'] ?? '' }}" placeholder="Perusahaan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="experiences[{{ $index }}][period]" value="{{ $row['period'] ?? '' }}" placeholder="Periode" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2"><textarea name="experiences[{{ $index }}][description]" placeholder="Deskripsi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">{{ $row['description'] ?? '' }}</textarea><button type="button" data-remove-row class="text-left text-sm text-rose-600">Hapus pengalaman</button></div>
                    @endforeach
                </div>
                <template id="experiences-template"><div class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-2"><input type="hidden" name="experiences[__INDEX__][id]" value=""><input name="experiences[__INDEX__][position]" placeholder="Posisi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="experiences[__INDEX__][company]" placeholder="Perusahaan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><input name="experiences[__INDEX__][period]" placeholder="Periode" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2"><textarea name="experiences[__INDEX__][description]" placeholder="Deskripsi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2"></textarea><button type="button" data-remove-row class="text-left text-sm text-rose-600">Hapus pengalaman</button></div></template>
            </section>

            <div class="sm:col-span-2"><x-button type="submit" variant="primary" size="lg">Simpan Perubahan</x-button></div>
        </form>

        <x-slot:aside>
            <x-card variant="white" padding="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Kelengkapan profil</h2>
                    <span class="font-heading text-lg font-bold text-brand-teal">{{ $profileCompleteness }}%</span>
                </div>
                <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $profileCompleteness }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-brand-teal transition-all" style="width: {{ $profileCompleteness }}%"></div>
                </div>
                @if(count($missingProfileItems) > 0)
                    <p class="mt-3 text-xs font-medium text-slate-600">Belum terisi:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs text-slate-700">
                        @foreach($missingProfileItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-xs font-medium text-emerald-700">Semua informasi profil sudah lengkap!</p>
                @endif
            </x-card>

            <x-card variant="white" padding="p-5">
                <h2 class="font-heading text-sm font-bold text-brand-teal">Keterangan pengisian</h2>
                <ul class="mt-2.5 space-y-2 text-xs text-slate-600">
                    <li><span class="font-bold text-rose-600">*</span> wajib diisi</li>
                    <li><span class="rounded bg-brand-teal-soft px-1.5 py-0.5 font-semibold text-brand-teal">Untuk melamar</span> diperlukan saat mengirim lamaran kerja/magang</li>
                    <li><span class="font-medium text-slate-500">Opsional</span> boleh dikosongkan sesuai kebutuhan</li>
                </ul>
            </x-card>
        </x-slot:aside>
    </x-page-layout>
</div>
<script>
    document.querySelectorAll('[data-add-row]').forEach((button) => {
        button.addEventListener('click', () => {
            const group = button.dataset.addRow;
            const container = document.getElementById(group);
            const index = Date.now();
            container.insertAdjacentHTML('beforeend', document.getElementById(`${group}-template`).innerHTML.replaceAll('__INDEX__', index));
        });
    });
    document.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-row]')) event.target.closest('.flex, .grid').remove();
    });

    document.addEventListener('DOMContentLoaded', () => {
        const bioInput = document.getElementById('bio');
        const bioCounter = document.getElementById('bio-counter');
        if (bioInput && bioCounter) {
            const syncBioCounter = () => {
                bioCounter.textContent = `${bioInput.value.length}/500`;
            };
            syncBioCounter();
            bioInput.addEventListener('input', syncBioCounter);
        }

        const detectBtn = document.getElementById('detect-location-btn');
        const detectLabel = document.getElementById('detect-location-label');
        const locationInput = document.getElementById('location');
        const infoEl = document.getElementById('location-info');
        const errorBox = document.getElementById('location-error-box');
        const errorText = document.getElementById('location-error-text');
        const retryBtn = document.getElementById('retry-location-btn');

        if (!detectBtn || !locationInput) return;

        const reverseUrl = @json(route('profil.lokasi.reverse'));
        const MESSAGES = {
            PERMISSION_DENIED: 'Izin lokasi diblokir. Klik ikon di sebelah kiri address bar, buka Pengaturan situs, ubah Lokasi menjadi Izinkan, lalu muat ulang halaman.',
            POSITION_UNAVAILABLE: 'Lokasi perangkat belum tersedia. Pastikan layanan lokasi di sistem operasi aktif (Windows: Pengaturan > Privasi & keamanan > Lokasi), lalu coba lagi.',
            TIMEOUT: 'Pencarian lokasi terlalu lama. Coba lagi.',
            SERVICE_UNAVAILABLE: 'Layanan lokasi sedang tidak tersedia. Ketik lokasimu secara manual.',
            INSECURE_CONTEXT: 'Deteksi lokasi membutuhkan koneksi aman (HTTPS atau localhost). Ketik lokasimu secara manual.',
            UNSUPPORTED: 'Browser kamu tidak mendukung deteksi lokasi otomatis. Ketik lokasimu secara manual.',
            SUCCESS_NOTE: 'Lokasi diperkirakan dari jaringanmu dan bisa berbeda beberapa kilometer. Ubah bila perlu.',
        };

        const setLoading = (loading) => {
            detectBtn.disabled = loading;
            detectLabel.textContent = loading ? 'Mencari lokasi...' : 'Gunakan Lokasi Terkini';
        };

        const showError = (message, showRetry = true) => {
            infoEl.classList.add('hidden');
            infoEl.textContent = '';
            errorText.textContent = message;
            errorBox.classList.remove('hidden');
            retryBtn.classList.toggle('hidden', !showRetry);
        };

        const clearMessages = () => {
            errorBox.classList.add('hidden');
            errorText.textContent = '';
            retryBtn.classList.add('hidden');
            infoEl.classList.add('hidden');
            infoEl.textContent = '';
        };

        const showSuccessNote = () => {
            errorBox.classList.add('hidden');
            errorText.textContent = '';
            retryBtn.classList.add('hidden');
            infoEl.textContent = MESSAGES.SUCCESS_NOTE;
            infoEl.classList.remove('hidden');
        };

        if (navigator.permissions && typeof navigator.permissions.query === 'function') {
            navigator.permissions.query({ name: 'geolocation' })
                .then((permissionStatus) => {
                    const syncPermissionHint = () => {
                        if (permissionStatus.state === 'denied') {
                            showError(MESSAGES.PERMISSION_DENIED, false);
                        } else if (errorText.textContent === MESSAGES.PERMISSION_DENIED) {
                            clearMessages();
                        }
                    };

                    syncPermissionHint();
                    permissionStatus.addEventListener('change', syncPermissionHint);
                })
                .catch(() => {});
        }

        const detectLocation = () => {
            clearMessages();

            if (!window.isSecureContext) {
                showError(MESSAGES.INSECURE_CONTEXT, true);
                return;
            }

            if (!('geolocation' in navigator)) {
                showError(MESSAGES.UNSUPPORTED, false);
                return;
            }

            setLoading(true);

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    try {
                        const params = new URLSearchParams({
                            lat: String(position.coords.latitude),
                            lon: String(position.coords.longitude),
                        });
                        const response = await fetch(`${reverseUrl}?${params.toString()}`, {
                            headers: { Accept: 'application/json' },
                        });

                        if (!response.ok) {
                            throw new Error('Reverse geocoding failed');
                        }

                        const data = await response.json();
                        if (!data.location) {
                            throw new Error('Empty location');
                        }

                        locationInput.value = data.location;
                        showSuccessNote();
                    } catch {
                        showError(MESSAGES.SERVICE_UNAVAILABLE, true);
                    } finally {
                        setLoading(false);
                    }
                },
                (error) => {
                    setLoading(false);
                    if (error.code === 1) {
                        showError(MESSAGES.PERMISSION_DENIED, true);
                    } else if (error.code === 2) {
                        showError(MESSAGES.POSITION_UNAVAILABLE, true);
                    } else if (error.code === 3) {
                        showError(MESSAGES.TIMEOUT, true);
                    } else {
                        showError(MESSAGES.POSITION_UNAVAILABLE, true);
                    }
                },
                {
                    enableHighAccuracy: false,
                    timeout: 15000,
                    maximumAge: 300000,
                },
            );
        };

        detectBtn.addEventListener('click', detectLocation);
        retryBtn.addEventListener('click', detectLocation);
    });
</script>
@endsection
