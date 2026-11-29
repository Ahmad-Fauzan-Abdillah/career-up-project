@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <x-page-header variant="user" title="Notifikasi" description="Pembaruan penting tentang akun dan aktivitas kariermu.">
        @if($unreadCount > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="secondary" size="sm">Tandai semua dibaca</x-button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-brand-line bg-white p-1" role="tablist" aria-label="Filter notifikasi">
            <a href="{{ route('notifikasi.index') }}"
               role="tab"
               aria-selected="{{ $tab === 'all' ? 'true' : 'false' }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'all' ? 'bg-brand-teal text-white' : 'text-slate-600 hover:text-brand-teal' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('notifikasi.index', ['tab' => 'unread']) }}"
               role="tab"
               aria-selected="{{ $tab === 'unread' ? 'true' : 'false' }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'unread' ? 'bg-brand-teal text-white' : 'text-slate-600 hover:text-brand-teal' }}">
                Belum dibaca ({{ $unreadCount }})
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            <x-card variant="white" padding="p-0" class="overflow-hidden">
                @if($notifications->isNotEmpty())
                    @php
                        $notificationGroups = $notifications->getCollection()->groupBy(fn ($notification) => $notification->created_at->isToday()
                            ? 'Hari ini'
                            : ($notification->created_at->isYesterday() ? 'Kemarin' : 'Lebih lama'));
                    @endphp

                    <div class="divide-y divide-brand-line">
                        @foreach(['Hari ini', 'Kemarin', 'Lebih lama'] as $groupLabel)
                            @if($notificationGroups->has($groupLabel))
                                <section aria-label="{{ $groupLabel }}">
                                    <div class="border-b border-brand-line bg-[#F5F3EE]/80 px-4 py-2">
                                        <h2 class="font-heading text-xs font-bold uppercase tracking-wider text-brand-teal">{{ $groupLabel }}</h2>
                                    </div>

                                    <ol class="divide-y divide-brand-line">
                                        @foreach($notificationGroups[$groupLabel] as $notification)
                                            <li>
                                                <form method="POST" action="{{ route('notifikasi.read', $notification) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="group flex w-full items-start gap-3 px-4 py-3.5 text-left transition-colors hover:bg-brand-teal-soft focus-visible:outline-brand-teal {{ $notification->is_read ? 'bg-white' : 'bg-brand-teal-soft/60' }}">
                                                        <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $notification->is_read ? 'bg-slate-100 text-slate-500' : 'bg-brand-teal text-white' }}" aria-hidden="true">
                                                            @if($notification->is_read)
                                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12l4 4L19 6" /></svg>
                                                            @else
                                                                <span class="h-2.5 w-2.5 rounded-full bg-brand-peach"></span>
                                                            @endif
                                                        </span>
                                                        <span class="min-w-0 flex-1">
                                                            <span class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                                                <span class="font-heading text-sm font-bold text-brand-teal">{{ $notification->title }}</span>
                                                                <x-badge :variant="$notification->is_read ? 'default' : 'teal-light'" size="sm">{{ $notification->is_read ? 'Dibaca' : 'Baru' }}</x-badge>
                                                            </span>
                                                            <span class="mt-1 block text-sm leading-5 text-slate-700">{{ $notification->message }}</span>
                                                            <time class="mt-1 block text-xs text-slate-500" datetime="{{ $notification->created_at->toIso8601String() }}">
                                                                {{ $notification->created_at->locale('id')->diffForHumans() }}
                                                            </time>
                                                            @if($notification->url)
                                                                <span class="mt-1 inline-flex text-xs font-bold text-brand-teal group-hover:underline">Buka informasi</span>
                                                            @endif
                                                        </span>
                                                    </button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ol>
                                </section>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="p-6">
                        <x-empty-state
                            variant="compact"
                            icon="bell"
                            :title="$tab === 'unread' ? 'Tidak ada notifikasi belum dibaca' : 'Belum ada notifikasi'"
                            :description="$tab === 'unread' ? 'Semua notifikasi kamu sudah dibaca.' : 'Pembaruan tentang akun dan aktivitas kariermu akan muncul di sini.'" />
                    </div>
                @endif
            </x-card>

            <x-pagination :paginator="$notifications" />
        </div>

        <aside class="space-y-4 lg:col-span-4 lg:sticky lg:top-6" aria-label="Ringkasan dan preferensi notifikasi">
            <x-card variant="white" padding="p-5">
                <h2 class="font-heading text-base font-bold text-brand-teal">Ringkasan</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-[#F5F3EE] p-3">
                        <dt class="text-xs font-medium text-slate-600">Belum dibaca</dt>
                        <dd class="mt-1 font-heading text-2xl font-bold text-brand-teal">{{ $unreadCount }}</dd>
                    </div>
                    <div class="rounded-xl bg-[#F5F3EE] p-3">
                        <dt class="text-xs font-medium text-slate-600">Total</dt>
                        <dd class="mt-1 font-heading text-2xl font-bold text-slate-800">{{ $totalCount }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card variant="white" padding="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-heading text-base font-bold text-brand-teal">Preferensi</h2>
                    <x-badge :variant="auth()->user()->is_notification_active ? 'success' : 'default'" size="sm">
                        {{ auth()->user()->is_notification_active ? 'Aktif' : 'Nonaktif' }}
                    </x-badge>
                </div>
                <p class="mt-2 text-xs leading-5 text-slate-600">
                    Atur apakah kamu ingin menerima notifikasi pembaruan lamaran, pelatihan, dan akun di CareerUp.
                </p>
                <a href="{{ route('pengaturan.index') }}" class="mt-3 inline-flex text-xs font-bold text-brand-teal underline underline-offset-2 hover:text-brand-teal-dark">
                    Kelola di Pengaturan
                </a>
            </x-card>
        </aside>
    </div>
</div>
@endsection
