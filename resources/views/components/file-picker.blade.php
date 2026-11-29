@props(['name', 'label' => null, 'buttonText', 'accept' => null, 'help' => null, 'required' => false])
@php
    $inputId = $attributes->get('id', $name);
    $helpId = $inputId.'-help';
    $errorId = $inputId.'-error';
    $ariaLabel = $label ?? $buttonText;
@endphp

<div>
    @if($label)
        <label for="{{ $inputId }}" class="cu-label">{{ $label }}</label>
    @endif
    <div x-data="{ fileName: '' }">
        <input
            x-ref="file"
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="file"
            @if($accept) accept="{{ $accept }}" @endif
            @if($required) required @endif
            aria-label="{{ $ariaLabel }}"
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            aria-describedby="{{ $help ? $helpId : '' }}{{ $errors->has($name) ? ' '.$errorId : '' }}"
            class="peer sr-only"
            @change="fileName = $event.target.files?.[0]?.name || ''">
        <div class="flex flex-wrap items-center gap-3">
            <label for="{{ $inputId }}" class="inline-flex min-h-10 cursor-pointer items-center rounded-lg bg-brand-teal px-4 py-2 text-sm font-semibold text-white hover:bg-brand-teal-dark peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-teal">
                {{ $buttonText }}
            </label>
            <span class="min-w-0 flex-1 truncate text-sm text-slate-600" aria-live="polite" x-text="fileName || 'Belum ada file dipilih'">Belum ada file dipilih</span>
            <button type="button" class="min-h-10 rounded-lg px-3 text-sm font-semibold text-rose-700 underline disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="!fileName" @click="$refs.file.value = ''; fileName = ''" aria-label="Hapus file terpilih">
                Hapus
            </button>
        </div>
    </div>
    @if($help)
        <p id="{{ $helpId }}" class="mt-1.5 text-xs text-slate-600">{{ $help }}</p>
    @endif
    @error($name)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm text-rose-800" role="alert">{{ $message }}</p>
    @enderror
</div>
