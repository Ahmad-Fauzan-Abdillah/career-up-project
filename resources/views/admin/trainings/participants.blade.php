@extends('layouts.admin')

@section('title', 'Peserta Pelatihan')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Pelatihan', 'url' => route('admin.trainings.index')],
    ['label' => $training->title, 'url' => route('admin.trainings.participants', $training)],
    ['label' => 'Peserta'],
]" />
<x-page-header
    variant="user"
    :title="'Peserta: '.$training->title"
    description="Tinjau peserta kelas dan terbitkan sertifikat setelah memenuhi syarat.">
    <x-slot:actions>
        <x-button as="a" :href="route('admin.trainings.index')" variant="secondary">Kembali ke pelatihan</x-button>
    </x-slot:actions>
</x-page-header>

@if($participants->isEmpty())
    <x-empty-state
        variant="compact"
        icon="briefcase"
        title="Belum ada peserta"
        description="Peserta pelatihan akan muncul di sini." />
@else
    <x-table label="Daftar peserta" class="table-fixed">
        <thead>
            <tr><th>Nama</th><th>Email</th><th>Tanggal bergabung</th><th>Kehadiran</th><th>Sertifikat</th></tr>
        </thead>
        <tbody>
            @foreach($participants as $participant)
                <tr>
                    <td class="font-semibold text-slate-900">{{ $participant->user->name }}</td>
                    <td>{{ $participant->user->email }}</td>
                    <td>{{ $participant->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                    <td>
                        @if($participant->attended_at)
                            <x-badge variant="success">Hadir</x-badge>
                        @elseif($participant->isCertificateIssued())
                            <x-badge variant="default">Tidak ditandai</x-badge>
                        @elseif($trainingFinished)
                            <form method="POST" action="{{ route('admin.trainings.attendance.mark', [$training, $participant]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        title="Tandai hadir"
                                        aria-label="Tandai {{ $participant->user->name }} hadir"
                                        class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-brand-teal text-brand-teal transition hover:bg-brand-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m5 12 4 4L19 6" />
                                    </svg>
                                    <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Tandai hadir</span>
                                </button>
                            </form>
                        @else
                            <button type="button" disabled title="Kehadiran hanya dapat ditandai setelah pelatihan selesai"
                                    aria-label="Kehadiran {{ $participant->user->name }} belum dapat ditandai"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m5 12 4 4L19 6" />
                                </svg>
                            </button>
                        @endif
                    </td>
                    <td>
                        @if($participant->certificate_issued)
                            <x-badge variant="success">Diterbitkan</x-badge>
                        @elseif($trainingFinished && $participant->attended_at)
                            <form method="POST" action="{{ route('admin.trainings.certificate.issue', [$training, $participant]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        title="Terbitkan sertifikat"
                                        aria-label="Terbitkan sertifikat untuk {{ $participant->user->name }}"
                                        class="group relative inline-flex h-8 w-8 items-center justify-center rounded-lg border border-brand-teal text-brand-teal transition hover:bg-brand-teal-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l4 4v4M14 3v5h5M5 12h10M5 16h10m-9 5 2-1 2 1 2-1 2 1v-8H6v8Z" />
                                    </svg>
                                    <span aria-hidden="true" class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[11px] font-medium text-white group-hover:block group-focus-visible:block">Terbitkan sertifikat</span>
                                </button>
                            </form>
                        @else
                            <button type="button" disabled
                                    title="{{ $trainingFinished ? 'Sertifikat hanya dapat diterbitkan untuk peserta yang hadir' : 'Sertifikat hanya dapat diterbitkan setelah pelatihan selesai' }}"
                                    aria-label="Sertifikat {{ $participant->user->name }} belum dapat diterbitkan"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l4 4v4M14 3v5h5M5 12h10M5 16h10m-9 5 2-1 2 1 2-1 2 1v-8H6v8Z" />
                                </svg>
                            </button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
    <x-pagination :paginator="$participants" compact always-show-summary />
@endif
@endsection
