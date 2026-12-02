@props(['title', 'description' => null, 'eyebrow' => null, 'level' => 1, 'variant' => 'default', 'descriptionBelow' => false])

@if($variant === 'user')
    <header class="x-page-header flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            @if((int) $level === 1)
                <h1 class="font-heading text-2xl font-bold tracking-tight text-brand-teal sm:text-[1.75rem]">{{ $title }}</h1>
            @else
                <h2 class="font-heading text-xl font-bold tracking-tight text-brand-teal">{{ $title }}</h2>
            @endif
            @if($description)
                <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-600">{{ $description }}</p>
            @endif
        </div>
        @if(isset($actions))
            <div class="flex shrink-0 flex-wrap gap-2">{{ $actions }}</div>
        @endif
    </header>
@else
<header class="x-page-header flex flex-col gap-3 sm:flex-row {{ $descriptionBelow ? 'sm:items-start' : 'sm:items-center' }} sm:justify-between">
    <div class="min-w-0">
        @if($eyebrow)
            <p class="mb-1 text-xs font-bold uppercase tracking-[.14em] text-slate-500">{{ $eyebrow }}</p>
        @endif
        <div class="{{ $descriptionBelow ? 'flex flex-col items-start' : 'flex flex-wrap items-baseline gap-x-3 gap-y-1' }}">
        @if((int) $level === 2)
            <h2 class="font-heading text-2xl font-bold tracking-tight text-brand-teal sm:text-3xl">{{ $title }}</h2>
        @else
            <h1 class="font-heading text-2xl font-bold tracking-tight text-brand-teal sm:text-3xl">{{ $title }}</h1>
        @endif
        @if($description)
            <p class="{{ $descriptionBelow ? 'mt-1' : '' }} max-w-2xl text-sm leading-6 text-slate-600">{{ $description }}</p>
        @endif
        </div>
    </div>
    @if(isset($actions))
        <div class="flex shrink-0 flex-wrap gap-2">{{ $actions }}</div>
    @endif
</header>
@endif
