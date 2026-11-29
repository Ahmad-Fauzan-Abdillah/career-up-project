@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <x-breadcrumb :items="[
        ['label' => 'Berlangganan', 'url' => route('subscriptions.index', ['training' => $training->id])],
        ['label' => 'Pembayaran'],
    ]" />
    <x-page-header variant="user" title="Pembayaran" description="Lakukan pembayaran sesuai nominal, lalu unggah bukti untuk diverifikasi.">
        <x-slot:actions><x-button as="a" :href="route('subscriptions.index', ['training' => $training->id])" variant="secondary">Kembali ke paket</x-button></x-slot:actions>
    </x-page-header>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="cu-card p-6">
            <h2 class="font-heading text-xl font-bold text-[#124143]">Ringkasan Pembayaran</h2>
            <dl class="mt-6 space-y-4 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Pelatihan</dt>
                    <dd class="text-right font-semibold text-slate-800">{{ $training->title }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Paket</dt>
                    <dd class="font-semibold text-slate-800">{{ $checkout['plan_type'] === 'bulanan' ? 'Paket Bulanan' : 'Paket Tahunan' }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-slate-100 pt-4">
                    <dt class="text-slate-500">Harga</dt>
                    <dd class="font-semibold text-slate-800">Rp {{ number_format($price, 0, ',', '.') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Kode unik</dt>
                    <dd class="font-semibold text-slate-800">{{ $uniqueCode }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-4 text-base">
                    <dt class="font-bold text-slate-900">Total</dt>
                    <dd class="font-bold text-[#124143]">Rp {{ number_format($amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>

        <section class="cu-card p-6 text-center">
            <h2 class="font-heading text-xl font-bold text-[#124143]">Pembayaran QRIS</h2>
            <div class="mx-auto mt-5 flex max-w-sm flex-col items-center rounded-2xl bg-white p-5">
                <img src="{{ asset($payment['image']) }}" alt="Kode QRIS CareerUp" class="h-56 w-56 object-contain">
                <p class="mt-3 text-sm font-bold tracking-wide text-slate-800">Rp {{ number_format($amount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-600">{{ $payment['instructions'] }}</p>
            </div>
        </section>
    </div>

    <form method="POST" action="{{ route('subscriptions.pay') }}" enctype="multipart/form-data" class="cu-card space-y-4 p-5">
        @csrf
        <x-file-picker
            name="payment_proof"
            label="Bukti pembayaran (JPG, PNG, atau PDF; maksimal 2 MB)"
            button-text="Pilih bukti pembayaran"
            accept=".jpg,.jpeg,.png,.pdf"
            help="Pilih bukti pembayaran yang jelas."
            required
            id="payment_proof" />
        <x-button type="submit" variant="primary" size="lg" class="w-full">Kirim untuk verifikasi</x-button>
    </form>
</div>
@endsection
