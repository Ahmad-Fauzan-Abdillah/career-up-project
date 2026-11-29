@props([
    'name',
    'label' => null,
    'for' => null,
    'status' => null,
    'required' => false,
    'help' => null,
    'helpId' => null,
    'errorKey' => null,
])

@php
    $fieldId = $for ?? $name;
    $errorName = $errorKey ?? $name;
    $resolvedHelpId = $help ? ($helpId ?? $fieldId.'-help') : null;
    $errorId = $fieldId.'-error';
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    @if($label)
        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
            <label for="{{ $fieldId }}" class="text-sm font-semibold text-slate-700">
                {{ $label }}
                @if($required || $status === 'required')
                    <span class="text-rose-600" aria-hidden="true">*</span>
                    <span class="sr-only">(wajib diisi)</span>
                @elseif($status === 'optional')
                    <span class="ml-1 text-xs font-normal text-slate-500">Opsional</span>
                @elseif($status === 'for-apply')
                    <span class="ml-1 rounded-md bg-brand-teal-soft px-1.5 py-0.5 text-[11px] font-semibold text-brand-teal">Untuk melamar</span>
                @elseif(is_string($status) && $status !== '')
                    <span class="ml-1 text-xs font-normal text-slate-500">{{ $status }}</span>
                @endif
            </label>
            @if(isset($labelActions))
                {{ $labelActions }}
            @endif
        </div>
    @endif

    {{ $slot }}

    @if($help)
        <p id="{{ $resolvedHelpId }}" class="mt-1.5 text-xs leading-5 text-slate-500">{{ $help }}</p>
    @endif

    @error($errorName)
        <p id="{{ $errorId }}" class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
    @enderror
</div>
