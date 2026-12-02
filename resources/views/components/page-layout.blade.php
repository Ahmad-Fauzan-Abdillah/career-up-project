@props(['asideLabel' => null, 'gap' => 'gap-6'])

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 '.$gap.' lg:grid-cols-3 lg:items-start']) }}>
    <div class="min-w-0 space-y-6 lg:col-span-2">
        {{ $slot }}
    </div>
    @if(isset($aside))
        <aside @if($asideLabel) aria-label="{{ $asideLabel }}" @endif class="min-w-0 space-y-4 lg:col-span-1">
            {{ $aside }}
        </aside>
    @endif
</div>
