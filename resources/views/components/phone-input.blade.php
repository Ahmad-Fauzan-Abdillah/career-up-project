@props([
    'name' => 'phone',
    'id' => null,
    'value' => '',
    'required' => false,
    'disabled' => false,
    'placeholder' => '812 3456 7890',
    'describedBy' => null,
])

@php
    $inputId = $id ?? $name;
    $rawValue = (string) ($value ?? '');
    $digitsOnly = preg_replace('/\D+/', '', $rawValue) ?? '';

    if (str_starts_with($digitsOnly, '62')) {
        $localDigits = substr($digitsOnly, 2);
    } elseif (str_starts_with($digitsOnly, '0')) {
        $localDigits = ltrim($digitsOnly, '0');
    } else {
        $localDigits = $digitsOnly;
    }

    $localDigits = substr($localDigits, 0, 12);

    $formattedDisplay = '';
    if ($localDigits !== '') {
        $parts = [];
        $parts[] = substr($localDigits, 0, 3);
        if (strlen($localDigits) > 3) {
            $parts[] = substr($localDigits, 3, 4);
        }
        if (strlen($localDigits) > 7) {
            $parts[] = substr($localDigits, 7, 5);
        }
        $formattedDisplay = implode(' ', array_filter($parts, fn ($part) => $part !== ''));
    }

    $normalizedHidden = $localDigits !== '' ? '62' . $localDigits : '';
@endphp

<div x-data="{
        displayValue: @js($formattedDisplay),
        rawDigits: @js($localDigits),
        normalizeDigits(input) {
            let digits = String(input || '').replace(/\D+/g, '');
            if (digits.startsWith('62')) {
                digits = digits.slice(2);
            } else if (digits.startsWith('0')) {
                digits = digits.replace(/^0+/, '');
            }
            return digits.slice(0, 12);
        },
        format344(digits) {
            if (!digits) return '';
            const p1 = digits.slice(0, 3);
            const p2 = digits.slice(3, 7);
            const p3 = digits.slice(7, 12);
            return [p1, p2, p3].filter(Boolean).join(' ');
        },
        syncFromInput(event) {
            const digits = this.normalizeDigits(event.target.value);
            this.rawDigits = digits;
            this.displayValue = this.format344(digits);
        }
     }"
     class="flex items-stretch overflow-hidden rounded-xl border border-slate-300 bg-white focus-within:border-[#124143] focus-within:ring-2 focus-within:ring-[#124143]/20">
    <span class="flex select-none items-center border-r border-slate-300 bg-slate-100 px-3.5 text-sm font-semibold text-slate-700"
          aria-hidden="true">
        +62
    </span>

    <input type="text"
           id="{{ $inputId }}"
           inputmode="numeric"
           autocomplete="tel-national"
           x-model="displayValue"
           @input="syncFromInput($event)"
           @paste.prevent="
               const pasted = ($event.clipboardData || window.clipboardData).getData('text');
               const digits = normalizeDigits(pasted);
               rawDigits = digits;
               displayValue = format344(digits);
           "
           placeholder="{{ $placeholder }}"
           @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
           @if($required) required @endif
           @if($disabled) disabled @endif
           class="min-w-0 flex-1 border-0 bg-transparent px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0">

    <input type="hidden"
           name="{{ $name }}"
           :value="rawDigits ? '62' + rawDigits : ''"
           value="{{ $normalizedHidden }}">
</div>
