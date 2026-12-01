@props([])

@php
    $toasts = collect([
        ['id' => 'flash-success', 'type' => 'success', 'message' => session('success')],
        ['id' => 'flash-error', 'type' => 'error', 'message' => session('error')],
        ['id' => 'flash-warning', 'type' => 'warning', 'message' => session('warning')],
        ['id' => 'flash-status', 'type' => 'info', 'message' => session('status')],
    ])->filter(fn ($toast) => filled($toast['message']));

    $localMailNotice = app()->isLocal()
        && config('mail.default') === 'log'
        && request()->routeIs('verification.notice', 'pengaturan.email');

    if ($localMailNotice) {
        $toasts->push([
            'id' => 'local-mail-notice',
            'type' => 'info',
            'message' => 'Mode lokal: email belum dikirim ke kotak masuk (ditulis ke log).',
        ]);
    }

    $toasts = $toasts->take(3)->map(function (array $toast): array {
        return [
            ...$toast,
            'visible' => true,
            'remaining' => $toast['type'] === 'error' ? 6000 : 3500,
            'startedAt' => null,
            'timerId' => null,
            'hovered' => false,
            'focused' => false,
        ];
    })->values();
@endphp

<div
    x-data="{
        toasts: @js($toasts->all()),
        init() {
            this.toasts.forEach((toast) => this.startTimer(toast));
        },
        startTimer(toast) {
            if (!toast.visible || toast.timerId !== null || toast.hovered || toast.focused) return;
            toast.startedAt = Date.now();
            toast.timerId = window.setTimeout(() => {
                toast.timerId = null;
                toast.remaining = 0;
                this.dismissToast(toast);
            }, toast.remaining);
        },
        pauseTimer(toast) {
            if (toast.timerId === null) return;
            window.clearTimeout(toast.timerId);
            toast.remaining = Math.max(0, toast.remaining - (Date.now() - toast.startedAt));
            toast.timerId = null;
        },
        dismissToast(toast) {
            this.pauseTimer(toast);
            toast.visible = false;
            window.setTimeout(() => {
                this.toasts = this.toasts.filter((item) => item.id !== toast.id);
            }, 180);
        },
        setHovered(toast, hovered) {
            toast.hovered = hovered;
            hovered ? this.pauseTimer(toast) : this.startTimer(toast);
        },
        setFocused(toast) {
            toast.focused = true;
            this.pauseTimer(toast);
        },
        handleFocusOut(toast, event) {
            if (this.$el.contains(event.relatedTarget)) return;
            toast.focused = false;
            this.startTimer(toast);
        },
        addToast(payload) {
            if (!payload || !['success', 'error', 'warning', 'info'].includes(payload.type)
                || typeof payload.message !== 'string' || payload.message.trim() === '') return;

            while (this.toasts.length >= 3) {
                const oldest = this.toasts.shift();
                if (oldest.timerId !== null) window.clearTimeout(oldest.timerId);
            }

            const toast = {
                id: Date.now() + Math.random(),
                type: payload.type,
                message: payload.message,
                visible: true,
                remaining: payload.type === 'error' ? 6000 : 3500,
                startedAt: null,
                timerId: null,
                hovered: false,
                focused: false,
            };
            this.toasts.push(toast);
            this.startTimer(toast);
        },
    }"
    x-on:careerup-toast.window="addToast($event.detail)"
    class="pointer-events-none fixed inset-x-4 top-[calc(var(--topbar-h,4rem)_+_0.75rem)] z-40 flex flex-col items-end gap-2 sm:left-auto sm:right-4 sm:w-96">
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-cloak
            x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none motion-reduce:duration-0"
            x-transition:enter-start="translate-x-2 opacity-0 motion-reduce:translate-x-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none motion-reduce:duration-0"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-2 opacity-0 motion-reduce:translate-x-0"
            x-on:mouseenter="setHovered(toast, true)"
            x-on:mouseleave="setHovered(toast, false)"
            x-on:focusin="setFocused(toast)"
            x-on:focusout="handleFocusOut(toast, $event)"
            :role="toast.type === 'error' ? 'alert' : 'status'"
            :aria-live="toast.type === 'error' ? 'assertive' : 'polite'"
            aria-atomic="true"
            class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-slate-800 shadow-md">
            <template x-if="toast.type === 'success'">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                    <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor">
                        <path d="m3 8 3 3 7-7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            </template>
            <template x-if="toast.type === 'error'">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700" aria-hidden="true">
                    <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor">
                        <path d="m4 4 8 8m0-8-8 8" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </span>
            </template>
            <template x-if="toast.type === 'warning' || toast.type === 'info'">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700" aria-hidden="true">
                    <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor">
                        <path d="M8 4.5v4m0 3h.01" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </span>
            </template>
            <p class="min-w-0 flex-1 break-words text-sm leading-5" x-text="toast.message"></p>
            <template x-if="toast.type === 'error'">
                <button
                    type="button"
                    x-on:click="dismissToast(toast)"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500"
                    aria-label="Tutup pesan">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="m4 4 8 8m0-8-8 8" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </template>
        </div>
    </template>
</div>
