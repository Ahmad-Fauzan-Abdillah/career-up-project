@props([
    'variant' => 'light', // light (white text for dark bg) or dark (dark text for light bg)
    'size' => 'md',
])

@php
    $textClasses = [
        'light' => 'text-white',
        'dark' => 'text-[#124143]',
        'admin' => 'text-[#F4A261]',
    ][$variant] ?? 'text-[#124143]';
    $logoSize = $size === 'lg' ? 'w-12 h-12' : ($size === 'sm' ? 'w-8 h-8' : 'w-10 h-10');
    $textSize = $size === 'lg' ? 'text-3xl' : ($size === 'sm' ? 'text-xl' : 'text-2xl');
@endphp

<div class="inline-flex items-center gap-3 group">
    <img src="{{ asset('images/logo.png') }}" alt="" class="{{ $logoSize }} shrink-0 object-contain">
    <span class="font-heading {{ $textSize }} font-bold tracking-tight {{ $textClasses }}">
        CareerUp
    </span>
</div>
