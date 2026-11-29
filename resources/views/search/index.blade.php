@extends('layouts.app')

@section('title', 'Hasil pencarian')

@section('content')
<div class="space-y-8">
    <x-page-header variant="user" title="Hasil pencarian" :description="'Hasil untuk \''.$keyword.'\''" />

    @if($jobs->isEmpty() && $internships->isEmpty() && $trainings->isEmpty())
        <x-empty-state
            variant="compact"
            icon="search"
            title="Tidak ada hasil"
            :description="'Tidak ada hasil untuk \''.$keyword.'\'.'" />
    @else
        @foreach([
            ['title' => 'Lowongan', 'items' => $jobs, 'route' => 'lowongan.index', 'layout' => 'listing'],
            ['title' => 'Magang', 'items' => $internships, 'route' => 'magang.index', 'layout' => 'landing'],
        ] as $section)
            @if($section['items']->isNotEmpty())
                <section class="space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="font-heading text-xl font-bold text-brand-teal">{{ $section['title'] }}</h2>
                        <a href="{{ route($section['route'], ['q' => $keyword]) }}" class="text-sm font-semibold text-brand-teal hover:underline">Lihat semua</a>
                    </div>
                    <div class="{{ $section['layout'] === 'listing' ? 'space-y-3' : 'grid gap-4 md:grid-cols-2 xl:grid-cols-3' }}">
                        @foreach($section['items'] as $job)
                            <x-job-card :job="$job" :layout="$section['layout']" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        @if($trainings->isNotEmpty())
            <section class="space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-heading text-xl font-bold text-brand-teal">Pelatihan</h2>
                    <a href="{{ route('pelatihan.index', ['q' => $keyword]) }}" class="text-sm font-semibold text-brand-teal hover:underline">Lihat semua</a>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($trainings as $training)
                        <x-training-card :training="$training" />
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
