@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $resetUrl = route($type === 'magang' ? 'magang.index' : 'lowongan.index');
    $salaryLabel = $type === 'magang' ? 'Uang saku minimum' : 'Gaji minimum';
@endphp
<div class="space-y-6">
    <x-page-header
        variant="user"
        :title="$heading"
        :description="$type === 'magang' ? 'Temukan kesempatan untuk belajar dan membangun pengalaman profesional.' : 'Temukan pekerjaan yang sesuai dengan minat, keterampilan, dan tujuan kariermu.'"
    />

    @if($hasOpenData)
    @php
        $hasAdvancedActive = $department || ($type === 'magang' && $duration) || $minSalary || $deadlineWithin || $postedWithin || $featuredOnly;
    @endphp
    <section class="cu-card overflow-hidden p-4 sm:p-4"
             x-data="{ moreOpen: {{ $hasAdvancedActive ? 'true' : 'false' }} }">
        <form method="GET" action="{{ $resetUrl }}">
            @if($keyword !== null && $keyword !== '')
                <input type="hidden" name="q" value="{{ $keyword }}">
            @endif

            {{-- Baris utama: Lokasi, Sistem kerja, Urutkan, Terapkan, Reset --}}
            <div class="flex flex-wrap items-end gap-3">
                @if(count($locationOptions) > 0)
                    <div class="min-w-[160px] flex-1">
                        <label for="filter-location" class="mb-1 block text-[12px] font-semibold text-slate-700">Lokasi</label>
                        <input id="filter-location"
                               name="location"
                               type="text"
                               list="location-datalist"
                               value="{{ $location }}"
                               placeholder="Kota atau wilayah"
                               class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                        <datalist id="location-datalist">
                            @foreach($locationOptions as $locOption)
                                <option value="{{ $locOption }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                @endif

                @if(count($workSystemOptions) > 0)
                    <div class="min-w-[150px] flex-1">
                        <label for="filter-work-system" class="mb-1 block text-[12px] font-semibold text-slate-700">Sistem kerja</label>
                        <select id="filter-work-system"
                                name="work_system"
                                class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                            <option value="">Semua sistem kerja</option>
                            @foreach($workSystemOptions as $wsOption)
                                <option value="{{ $wsOption }}" @selected($workSystem === $wsOption)>{{ $wsOption }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="min-w-[140px] flex-1">
                    <label for="filter-sort" class="mb-1 block text-[12px] font-semibold text-slate-700">Urutkan</label>
                    <select id="filter-sort"
                            name="sort"
                            class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                        @foreach($sortOptions as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Tombol Filter lainnya --}}
                <button type="button"
                        @click="moreOpen = !moreOpen"
                        :aria-expanded="moreOpen.toString()"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 hover:border-brand-teal hover:text-brand-teal">
                    <span>Filter lainnya{{ $hasAdvancedActive ? ' ('.array_sum([count($departmentOptions) > 0 && $department ? 1 : 0, $type === 'magang' && $duration ? 1 : 0, $minSalary ? 1 : 0, $deadlineWithin ? 1 : 0, $postedWithin ? 1 : 0, $featuredOnly ? 1 : 0]).')' : '' }}</span>
                    <svg class="h-4 w-4 transition-transform" :class="moreOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                    </svg>
                </button>

                <div class="flex shrink-0 items-center gap-2">
                    <x-button as="a" :href="$resetUrl" variant="secondary" size="sm">Reset</x-button>
                    <x-button type="submit" variant="primary" size="sm">Terapkan filter</x-button>
                </div>
            </div>

            {{-- Panel Filter lainnya --}}
            <div x-show="moreOpen" x-cloak class="mt-4 border-t border-slate-100 pt-4">
                <div class="grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(170px,1fr))]">
                    @if(count($departmentOptions) > 0)
                        <div>
                            <label for="filter-department" class="mb-1 block text-[12px] font-semibold text-slate-700">Bidang</label>
                            <select id="filter-department"
                                    name="department"
                                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                                <option value="">Semua bidang</option>
                                @foreach($departmentOptions as $deptOption)
                                    <option value="{{ $deptOption }}" @selected($department === $deptOption)>{{ $deptOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if(count($salaryOptions) > 0)
                        <div>
                            <label for="filter-min-salary" class="mb-1 block text-[12px] font-semibold text-slate-700">{{ $salaryLabel }}</label>
                            <select id="filter-min-salary"
                                    name="min_salary"
                                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                                <option value="">Semua</option>
                                @foreach($salaryOptions as $amount => $label)
                                    <option value="{{ $amount }}" @selected($minSalary === $amount)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($type === 'magang' && count($durationOptions) > 0)
                        <div>
                            <label for="filter-duration" class="mb-1 block text-[12px] font-semibold text-slate-700">Durasi</label>
                            <select id="filter-duration"
                                    name="duration"
                                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                                <option value="">Semua durasi</option>
                                @foreach($durationOptions as $durOption)
                                    <option value="{{ $durOption }}" @selected($duration === $durOption)>{{ $durOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="filter-deadline" class="mb-1 block text-[12px] font-semibold text-slate-700">Batas lamaran</label>
                        <select id="filter-deadline"
                                name="deadline_within"
                                class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                            <option value="">Semua</option>
                            @foreach($deadlineOptions as $days => $label)
                                <option value="{{ $days }}" @selected($deadlineWithin === $days)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-posted" class="mb-1 block text-[12px] font-semibold text-slate-700">Diposting</label>
                        <select id="filter-posted"
                                name="posted_within"
                                class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-[#124143] focus:outline-none focus:ring-2 focus:ring-[#124143]/20">
                            <option value="">Kapan saja</option>
                            @foreach($postedOptions as $key => $label)
                                <option value="{{ $key }}" @selected($postedWithin === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end pb-1">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700">
                            <input type="checkbox"
                                   name="featured"
                                   value="1"
                                   @checked($featuredOnly)
                                   class="h-4 w-4 rounded border-slate-300 text-[#124143] focus:ring-[#124143]/30">
                            <span>Peluang pilihan saja</span>
                        </label>
                    </div>
                </div>
            </div>
        </form>
    </section>
    @endif

    @if(count($activeFilters) > 0)
        <div class="flex flex-wrap items-center gap-2">
            @foreach($activeFilters as $chip)
                <a href="{{ request()->fullUrlWithQuery([$chip['param'] => null, 'page' => null]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-brand-line bg-white px-3 py-1 text-xs font-medium text-slate-700 transition hover:border-brand-teal hover:text-brand-teal"
                   aria-label="Hapus filter {{ $chip['label'] }}">
                    <span>{{ $chip['label'] }}</span>
                    <span class="font-bold text-slate-400" aria-hidden="true">×</span>
                </a>
            @endforeach
            <a href="{{ $resetUrl }}" class="px-2 py-1 text-xs font-semibold text-brand-teal underline underline-offset-2 hover:text-brand-teal-dark">
                Reset semua
            </a>
        </div>
    @endif

    @if($jobs->isNotEmpty())
        <div class="{{ $type === 'magang' ? 'grid gap-4 md:grid-cols-2 xl:grid-cols-3' : 'space-y-3' }}">
            @foreach($jobs as $job)
                <x-job-card :job="$job" :layout="$type === 'magang' ? 'landing' : 'listing'" />
            @endforeach
        </div>
    @else
        <x-empty-state
            variant="compact"
            icon="briefcase"
            :title="$type === 'magang' ? 'Belum ada program magang' : 'Belum ada lowongan'"
            :description="count($activeFilters) > 0 ? 'Coba ubah kata kunci atau filter pencarian.' : 'Coba ubah filter atau cek lagi nanti.'" />
    @endif

    <x-pagination :paginator="$jobs" />
</div>
@endsection
