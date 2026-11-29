@props(['variant' => 'default', 'icon' => 'briefcase', 'title' => null, 'description' => null])

@if($variant === 'compact')
    <div role="status" {{ $attributes->merge(['class' => 'py-8 text-center']) }}>
        <svg class="mx-auto mb-3 h-10 w-10 text-slate-400" viewBox="0 0 40 40" fill="none" stroke="currentColor" aria-hidden="true">
            @if($icon === 'bell')
                <path d="M25 29H8l2.2-2.2a2 2 0 0 0 .6-1.4V19a9 9 0 0 1 18 0v6.4a2 2 0 0 0 .6 1.4L31.5 29H25Zm-7 0a3 3 0 0 0 6 0" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @elseif($icon === 'history')
                <path d="M8 11H3V6m1 5a15 15 0 1 1-1 8m17-10v9l6 3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @elseif($icon === 'search')
                <circle cx="17" cy="17" r="10" stroke-width="1.8" />
                <path d="m24.5 24.5 7 7M14 17h6m-3-3v6" stroke-width="1.8" stroke-linecap="round" />
            @else
                <path d="M5 14h30v20H5zM11 14V8h18v6M5 21h30m-18 0v4h6v-4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @endif
        </svg>
        @if($title)
            <h2 class="font-heading text-[15px] font-semibold text-slate-700">{{ $title }}</h2>
        @endif
        @if($description)
            <p class="mx-auto mt-1 max-w-lg text-[13px] leading-5 text-slate-500">{{ $description }}</p>
        @endif
        @if(trim((string) $slot) !== '')
            <div class="mx-auto mt-1 max-w-lg text-[13px] leading-5 text-slate-500">{{ $slot }}</div>
        @endif
        @if(isset($action))
            <div class="mt-4">{{ $action }}</div>
        @endif
    </div>
@else
<div role="status" {{ $attributes->merge(['class' => 'rounded-panel border border-brand-line bg-white px-6 py-10 text-center text-slate-600 shadow-card']) }}>
    <svg class="mx-auto mb-3 h-12 w-12 text-slate-400" viewBox="0 0 48 48" fill="none" aria-hidden="true">
        <path d="M8 16h32v24H8zM16 16V9h16v7M8 24h32M20 24v4h8v-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <div class="mx-auto max-w-xl text-sm leading-6">{{ $slot }}</div>
    @if(isset($action))
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
@endif
