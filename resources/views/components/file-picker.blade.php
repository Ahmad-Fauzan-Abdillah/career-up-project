@props([
    'name' => 'file',
    'label' => null,
    'buttonText' => 'Pilih file',
    'accept' => null,
    'help' => null,
    'required' => false,
    'describedBy' => null,
    'preview' => false,
    'previewAlt' => null,
    'previewClass' => 'mb-3 h-16 w-16 rounded-lg border border-slate-200 object-cover',
    'showError' => true,
])
@php
    $inputId = $attributes->get('id', $name);
    $helpId = $inputId.'-help';
    $errorId = $inputId.'-error';
    $ariaLabel = $label ?? $buttonText;
    $ariaDescribedBy = implode(' ', array_filter([
        $describedBy,
        $help ? $helpId : null,
        $errors->has($name) ? $errorId : null,
    ]));
@endphp

<div>
    @if($label)
        <label for="{{ $inputId }}" class="cu-label">{{ $label }}</label>
    @endif
    <div x-data="{ fileName: '', previewUrl: '', previewEnabled: @js((bool) $preview) }" class="relative">
        <input
            x-ref="file"
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="file"
            @if($accept) accept="{{ $accept }}" @endif
            @if($required) required @endif
            aria-label="{{ $ariaLabel }}"
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            aria-describedby="{{ $ariaDescribedBy }}"
            class="peer sr-only"
            @change="
                const selectedFile = $event.target.files?.[0];
                fileName = selectedFile?.name || '';
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = previewEnabled && selectedFile?.type.startsWith('image/') ? URL.createObjectURL(selectedFile) : '';
            ">
        @if($preview)
            <template x-if="previewUrl">
                <img :src="previewUrl" alt="{{ $previewAlt ?? $ariaLabel }}" class="{{ $previewClass }}">
            </template>
        @endif
        <div class="flex flex-wrap items-center gap-3">
            <label for="{{ $inputId }}" class="inline-flex min-h-10 cursor-pointer items-center rounded-lg bg-brand-teal px-4 py-2 text-sm font-semibold text-white hover:bg-brand-teal-dark peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-teal">
                {{ $buttonText }}
            </label>
            <span class="min-w-0 flex-1 truncate text-sm text-slate-600" aria-live="polite" x-text="fileName || 'Belum ada file dipilih'">Belum ada file dipilih</span>
            <button type="button" class="min-h-10 rounded-lg px-3 text-sm font-semibold text-rose-700 underline disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="!fileName" @click="if (previewUrl) URL.revokeObjectURL(previewUrl); $refs.file.value = ''; fileName = ''; previewUrl = ''; $nextTick(() => $refs.file.focus({ preventScroll: true }))" aria-label="Hapus file terpilih">
                Hapus
            </button>
        </div>
    </div>
    @if($help)
        <p id="{{ $helpId }}" class="mt-1.5 text-xs text-slate-600">{{ $help }}</p>
    @endif
    @if($showError)
        @error($name)
            <p id="{{ $errorId }}" class="mt-1.5 text-sm text-rose-800" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
