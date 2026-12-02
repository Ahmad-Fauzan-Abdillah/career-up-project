@props([
    'action' => null,
    'chips' => [],
    'advancedKeys' => [],
    'preserve' => [],
    'showAdvanced' => true,
])

@php
    $filterAction = $action ?? url()->current();
    $advancedActiveCount = collect($chips)->whereIn('key', $advancedKeys)->count();
@endphp

<x-card
    as="form"
    method="GET"
    :action="$filterAction"
    x-data="{ advancedOpen: {{ $advancedActiveCount > 0 ? 'true' : 'false' }} }"
    class="mb-4 overflow-visible"
    padding="p-4">
    @foreach($preserve as $key => $value)
        @if(is_scalar($value))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach
    <div class="grid gap-3 md:grid-cols-2 {{ $showAdvanced ? 'xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto_auto]' : 'xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]' }} xl:items-end">
        <div class="grid min-w-0 gap-3 md:col-span-2 md:[grid-template-columns:repeat(auto-fit,minmax(170px,1fr))] xl:col-span-3">
            @isset($main)
                {{ $main }}
            @else
                {{ $slot }}
            @endisset
        </div>
        @if($showAdvanced)
            <button
                type="button"
                @click="advancedOpen = !advancedOpen"
                :aria-expanded="advancedOpen.toString()"
                aria-controls="admin-advanced-filters"
                class="inline-flex h-10 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-brand-teal hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                <span>Filter lainnya @if($advancedActiveCount > 0)({{ $advancedActiveCount }})@endif</span>
                <svg class="h-4 w-4 transition-transform" :class="advancedOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                </svg>
            </button>
        @endif
        <div class="flex items-center justify-end gap-2 md:col-span-1">
            <x-button as="a" :href="url()->current()" variant="secondary" size="sm">Reset</x-button>
            <x-button type="submit" variant="primary" size="sm">Terapkan filter</x-button>
        </div>
    </div>

    @if($showAdvanced)
        <div id="admin-advanced-filters" x-show="advancedOpen" x-cloak class="mt-4 border-t border-slate-100 pt-4">
            <div class="grid gap-3 [grid-template-columns:repeat(auto-fit,minmax(170px,1fr))]">
                @isset($advanced)
                    {{ $advanced }}
                @endisset
            </div>
        </div>
    @endif
</x-card>

@if(count($chips) > 0)
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach($chips as $chip)
            <a
                href="{{ request()->fullUrlWithQuery([$chip['key'] => null, 'page' => null]) }}"
                aria-label="Hapus filter {{ $chip['label'] }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-brand-line bg-white px-3 py-1 text-xs font-medium text-slate-700 transition hover:border-brand-teal hover:text-brand-teal">
                <span>{{ $chip['label'] }}</span>
                <span class="font-bold text-slate-400" aria-hidden="true">×</span>
            </a>
        @endforeach
        <a href="{{ url()->current() }}" class="px-2 py-1 text-xs font-semibold text-brand-teal underline underline-offset-2 hover:text-brand-teal-dark">
            Reset semua
        </a>
    </div>
@endif
