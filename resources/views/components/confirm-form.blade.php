@props([
    'action',
    'method' => 'DELETE',
    'label' => 'Hapus',
    'message' => 'Tindakan ini tidak dapat dibatalkan.',
    'variant' => 'danger',
    'title' => null,
    'confirmLabel' => null,
    'cancelLabel' => 'Kembali',
    'position' => 'top-right',
    'triggerClass' => null,
    'triggerTitle' => null,
    'triggerAriaLabel' => null,
])

@php
    $uid = 'cf-'.uniqid();
    $dialogTitle = $title ?? $label.'?';
    $confirmText = $confirmLabel ?? $label;
    $triggerClasses = $triggerClass ?? 'rounded-lg px-3 py-2 text-sm font-semibold transition hover:underline '.($variant === 'danger' ? 'text-rose-800' : 'text-brand-teal');

    // top-right: kanan atas, tepat di bawah topbar. center: tengah layar.
    $positionClass = $position === 'center'
        ? 'm-auto'
        : 'fixed m-0 left-auto bottom-auto right-4 top-[calc(var(--topbar-h,4rem)_+_0.75rem)]';

    $confirmClass = $variant === 'danger'
        ? 'bg-rose-700 text-white hover:bg-rose-800 focus-visible:outline-rose-700'
        : 'bg-brand-teal text-white hover:bg-brand-teal-dark focus-visible:outline-brand-teal';
@endphp

<form method="POST" action="{{ $action }}"
      x-data="{ submitting: false }"
      @submit="if (submitting) $event.preventDefault(); else submitting = true"
      @pageshow.window="submitting = false">
    @csrf
    @if(strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <button type="button"
            class="{{ $triggerClasses }}"
            @if($triggerTitle) title="{{ $triggerTitle }}" @endif
            @if($triggerAriaLabel) aria-label="{{ $triggerAriaLabel }}" @endif
            @click="$refs.confirm.showModal(); document.body.classList.add('overflow-hidden')">
        {{ $slot->isEmpty() ? $label : $slot }}
    </button>

    <dialog
        x-ref="confirm"
        aria-labelledby="{{ $uid }}-title"
        aria-describedby="{{ $uid }}-desc"
        @click.self="$refs.confirm.close()"
        @close="document.body.classList.remove('overflow-hidden')"
        class="{{ $positionClass }} w-[calc(100%-2rem)] max-w-xs rounded-xl border border-brand-line bg-white p-0 text-slate-800 shadow-float backdrop:bg-slate-950/20">
        <div class="p-4 text-left">
            <h2 id="{{ $uid }}-title" class="font-heading text-[15px] font-bold leading-relaxed text-brand-teal">{{ $dialogTitle }}</h2>
            <p id="{{ $uid }}-desc" class="mt-2 text-sm leading-relaxed text-slate-600">{{ $message }}</p>
            @if(isset($dialogFields))
                <div class="mt-4 space-y-3">{{ $dialogFields }}</div>
            @endif
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" autofocus
                        @click="$refs.confirm.close()"
                        class="inline-flex h-9 items-center rounded-lg border border-brand-line bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                    {{ $cancelLabel }}
                </button>
                <button type="submit"
                        :disabled="submitting"
                        class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 {{ $confirmClass }}">
                    {{ $confirmText }}
                </button>
            </div>
        </div>
    </dialog>
</form>
