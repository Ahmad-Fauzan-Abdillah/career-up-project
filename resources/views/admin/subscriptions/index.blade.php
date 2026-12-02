@extends('layouts.admin')

@section('title', 'Langganan')

@section('admin-search')
    <form action="{{ url()->current() }}" method="GET" role="search" class="w-full">
        <label for="admin-subscription-search" class="sr-only">Cari nama atau email pengguna</label>
        <div class="relative">
            <svg class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            <input id="admin-subscription-search" type="search" name="q" maxlength="100"
                   value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
                   placeholder="Cari nama atau email pengguna" aria-label="Cari nama atau email pengguna"
                   class="cu-field h-10 py-2 pl-10">
        </div>
        @foreach(request()->except(['q', 'page']) as $key => $value)
            @if(is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
    </form>
@endsection

@section('content')
<x-page-header variant="user" title="Langganan" description="Tinjau pembayaran dan verifikasi langganan pengguna." />

@php
    $filterPreserve = [];
    if (is_string(request()->query('q')) && request()->query('q') !== '') {
        $filterPreserve['q'] = request()->query('q');
    }
@endphp
<x-filter-bar :chips="$filterChips" :preserve="$filterPreserve" :show-advanced="false">
    <x-slot:main>
        <x-select
            name="status"
            label="Status"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$status"
            :options="$statusOptions"
            class="h-10 px-3 py-2" />
        <x-select
            name="plan_type"
            label="Paket"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$planType"
            :options="$planOptions"
            placeholder="Semua paket"
            class="h-10 px-3 py-2" />
        <x-select
            name="sort"
            label="Urutkan"
            label-class="mb-1 block text-[12px] font-semibold text-slate-700"
            :selected="$sort"
            :options="$sortOptions"
            class="h-10 px-3 py-2" />
    </x-slot:main>
</x-filter-bar>

@if($errors->any())
    <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">{{ $errors->first() }}</div>
@endif

@if($subscriptions->isEmpty())
    <x-empty-state
        variant="compact"
        icon="search"
        title="Belum ada langganan"
        description="Coba ubah pencarian atau filter." />
@else
    <x-table label="Daftar langganan" class="table-fixed">
        <thead>
            <tr>
                <th class="w-[20%]">Pengguna</th>
                <th class="w-[11%]">Paket</th>
                <th class="w-[18%]">Nominal</th>
                <th class="w-[14%]">Status</th>
                <th class="w-[12%]">Diajukan</th>
                <th class="w-[8%] text-center">Bukti</th>
                <th class="w-[17%] text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subscriptions as $subscription)
                @php
                    $statusVariant = match($subscription->status) {
                        'aktif' => 'success',
                        'pending' => 'warning',
                        'ditolak' => 'danger',
                        default => 'default',
                    };
                    $statusLabel = match($subscription->status) {
                        'aktif' => 'Aktif',
                        'pending' => 'Menunggu',
                        'ditolak' => 'Ditolak',
                        'kedaluwarsa' => 'Kedaluwarsa',
                        default => ucfirst($subscription->status),
                    };
                    $planLabel = match($subscription->plan_type) {
                        'bulanan' => 'Bulanan',
                        'tahunan' => 'Tahunan',
                        default => ucfirst($subscription->plan_type),
                    };
                    $totalAmount = $subscription->price + $subscription->unique_code;
                @endphp
                <tr>
                    <td>
                        <p class="truncate font-semibold text-slate-900">{{ $subscription->user->name }}</p>
                        <p class="truncate text-xs text-slate-600">{{ $subscription->user->email }}</p>
                    </td>
                    <td><x-badge variant="{{ $subscription->plan_type === 'tahunan' ? 'teal-light' : 'default' }}" size="sm">{{ $planLabel }}</x-badge></td>
                    <td>
                        <p class="whitespace-nowrap text-sm font-semibold text-slate-900">Rp{{ number_format($totalAmount, 0, ',', '.') }}</p>
                        <p class="truncate text-[11px] text-slate-500" title="Harga paket Rp{{ number_format($subscription->price, 0, ',', '.') }}; kode unik {{ $subscription->unique_code }}">
                            Harga Rp{{ number_format($subscription->price, 0, ',', '.') }} · kode unik {{ $subscription->unique_code }}
                        </p>
                    </td>
                    <td>
                        <x-badge :variant="$statusVariant" size="sm" :title="$subscription->status === 'pending' ? 'Menunggu verifikasi' : null">{{ $statusLabel }}</x-badge>
                        @if($subscription->rejection_reason)
                            <span title="Alasan penolakan: {{ $subscription->rejection_reason }}"
                                  aria-label="Alasan penolakan tersedia"
                                  tabindex="0"
                                  class="group relative ml-1 inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                                    <path stroke-linecap="round" stroke-width="1.8" d="M12 11v5m0-8h.01" />
                                </svg>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Lihat alasan</span>
                            </span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-sm text-slate-700">{{ $subscription->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                    <td class="text-center">
                        @if($subscription->payment_proof)
                            <a href="{{ route('admin.subscriptions.proof', $subscription) }}"
                               title="Unduh bukti pembayaran" aria-label="Unduh bukti pembayaran {{ $subscription->user->name }}"
                               class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-teal hover:bg-brand-teal-soft hover:text-brand-teal focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                                </svg>
                                <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Unduh bukti</span>
                            </a>
                        @else
                            <span class="text-sm text-slate-400" title="Bukti pembayaran belum diunggah">—</span>
                        @endif
                    </td>
                    <td>
                        @if($subscription->status === 'pending')
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <form method="POST" action="{{ route('admin.subscriptions.verify', $subscription) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="action" value="confirm">
                                    <x-button type="submit" variant="primary" size="sm">Konfirmasi</x-button>
                                </form>
                                <x-confirm-form
                                    :action="route('admin.subscriptions.verify', $subscription)"
                                    method="PATCH"
                                    label="Tolak"
                                    title="Tolak pembayaran?"
                                    message="Masukkan alasan penolakan sebelum melanjutkan."
                                    confirm-label="Tolak"
                                    cancel-label="Batal"
                                    :trigger-title="'Tolak langganan '.$subscription->user->name"
                                    :trigger-aria-label="'Tolak langganan '.$subscription->user->name"
                                    trigger-class="inline-flex min-h-9 items-center justify-center rounded-xl border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700">
                                    <x-slot:dialogFields>
                                        <input type="hidden" name="action" value="reject">
                                        <x-form-field name="rejection_reason" :for="'rejection_reason_'.$subscription->id" label="Alasan penolakan" required help="Isi alasan penolakan yang jelas.">
                                            <textarea id="rejection_reason_{{ $subscription->id }}" name="rejection_reason" rows="3" maxlength="5000" required class="cu-field"
                                                      aria-describedby="rejection_reason_{{ $subscription->id }}-help{{ $errors->has('rejection_reason') ? ' rejection_reason_'.$subscription->id.'-error' : '' }}"
                                                      aria-invalid="{{ $errors->has('rejection_reason') ? 'true' : 'false' }}">{{ old('rejection_reason') }}</textarea>
                                        </x-form-field>
                                    </x-slot:dialogFields>
                                    Tolak
                                </x-confirm-form>
                            </div>
                        @else
                            <span class="block truncate text-right text-xs text-slate-500" title="Tidak ada tindakan untuk langganan yang sudah diproses">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-pagination :paginator="$subscriptions" compact always-show-summary />
@endif
@endsection
