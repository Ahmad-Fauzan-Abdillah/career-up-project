@props(['training' => null, 'detailUrl' => null, 'layout' => 'default'])

@php
    if (! $training) {
        throw new \InvalidArgumentException('Komponen kartu pelatihan membutuhkan data pelatihan.');
    }

    $url = $detailUrl ?? route('pelatihan.show', $training);
    $startAt = $training->startAt();
    $endAt = $training->endAt();
    $isFinished = $endAt && now()->greaterThan($endAt);
    $isOngoing = $startAt && $endAt && now()->between($startAt, $endAt);
    $enrollmentCount = $training->enrollments_count ?? $training->enrollments()->count();
    $isFull = $training->quota !== null && $enrollmentCount >= $training->quota;
    $thumbnail = $training->thumbnail
        ? (\Illuminate\Support\Str::startsWith($training->thumbnail, ['http://', 'https://'])
            ? $training->thumbnail
            : (\Illuminate\Support\Str::startsWith($training->thumbnail, 'images/')
                ? asset($training->thumbnail)
                : asset('storage/'.$training->thumbnail)))
        : null;
    $initials = \Illuminate\Support\Str::of($training->title)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('');
@endphp

    <article @class([
        'group flex h-full overflow-hidden rounded-panel border border-brand-line bg-white shadow-card transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-float',
        'flex-col' => $layout !== 'horizontal',
        'flex-col lg:flex-row' => $layout === 'horizontal',
    ])>
        <a
            href="{{ $url }}"
            aria-label="Lihat detail {{ $training->title }}"
            @class([
                'relative block aspect-[16/9] shrink-0 overflow-hidden bg-gradient-to-br from-brand-teal to-emerald-700',
                'lg:aspect-auto lg:min-h-[190px] lg:w-[40%]' => $layout === 'horizontal',
            ])>
            @if($thumbnail)
                <img src="{{ $thumbnail }}" alt="{{ $training->title }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
            @else
                <span class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-brand-teal via-teal-700 to-emerald-500 text-4xl font-bold tracking-widest text-white/90" aria-hidden="true">
                    {{ $initials ?: 'CU' }}
                </span>
            @endif
            <span class="absolute left-3 top-3">
                <x-badge :variant="$training->category === 'Premium' ? 'premium' : 'gratis'" size="sm">{{ $training->category }}</x-badge>
            </span>
        </a>

        <div class="flex min-w-0 flex-1 flex-col p-4">
            <div class="flex flex-wrap gap-1.5">
                @if($isFinished)
                    <x-badge variant="default" size="sm">Selesai</x-badge>
                @elseif($isOngoing)
                    <x-badge variant="success" size="sm">Berlangsung</x-badge>
                @else
                    <x-badge variant="teal-light" size="sm">Segera</x-badge>
                @endif
                @if($isFull)
                    <x-badge variant="danger" size="sm">Kuota penuh</x-badge>
                @endif
            </div>

            <h3 class="mt-2 line-clamp-2 font-heading text-base font-bold leading-snug text-brand-teal">
                <a href="{{ $url }}" class="hover:underline focus-visible:rounded-sm">{{ $training->title }}</a>
            </h3>

            <div class="mt-3 grid gap-1.5 text-xs text-slate-600">
                <p class="flex items-center gap-2">
                    <svg class="h-3.5 w-3.5 shrink-0 text-brand-teal" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 2a1 1 0 00-1 1v1H3a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H6V3a1 1 0 00-1-1zM3 8h14v8H3V8z" clip-rule="evenodd" /></svg>
                    <span>{{ $training->formatted_schedule_date ?: 'Jadwal belum tersedia' }}</span>
                </p>
                @if($training->formatted_schedule_time)
                    <p class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 shrink-0 text-brand-teal" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-12a.75.75 0 00-1.5 0v4.5c0 .25.125.484.334.624l3 2a.75.75 0 10.832-1.248l-2.666-1.777V6z" clip-rule="evenodd" /></svg>
                        <span>{{ $training->formatted_schedule_time }}</span>
                    </p>
                @endif
                @if($training->mentor_name)
                    <p class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 shrink-0 text-brand-teal" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 2a4 4 0 100 8 4 4 0 000-8zM3 16a7 7 0 1114 0v1H3v-1z" clip-rule="evenodd" /></svg>
                        <span class="truncate">Mentor: {{ $training->mentor_name }}</span>
                    </p>
                @endif
            </div>

            @if($startAt && now()->lessThan($startAt))
                <p class="mt-2 text-xs font-semibold text-brand-teal" x-data='trainingCountdown(@js($startAt->toIso8601String()))' x-text="label" aria-live="off"></p>
            @endif

            <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                <p class="text-xs font-medium text-slate-600">
                    {{ $enrollmentCount }} / {{ $training->quota ?? 'Tanpa batas' }} peserta
                </p>
                <a href="{{ $url }}" class="shrink-0 text-xs font-bold text-brand-teal hover:underline">Lihat detail</a>
            </div>
        </div>
    </article>
