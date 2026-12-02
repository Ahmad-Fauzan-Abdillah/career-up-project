<!DOCTYPE html>
<html lang="id" class="h-full bg-brand-cream">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - CareerUp</title>
    <meta name="description" content="@yield('meta_description', 'Kelola CareerUp.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CareerUp">
    <meta property="og:title" content="@yield('og_title', 'Beranda - CareerUp')">
    <meta property="og:description" content="@yield('og_description', 'Panel manajemen CareerUp.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('components.font-preload')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-dvh overflow-hidden bg-[#F5F3EE] font-sans text-slate-800 antialiased selection:bg-[#F4A261] selection:text-[#124143]" style="--topbar-h: 4rem" x-data="{ adminMenuOpen: false }" @keydown.escape.window="adminMenuOpen = false">
    <x-toast />
    <div
        x-show="adminMenuOpen"
        x-cloak
        @click="adminMenuOpen = false"
        class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden"
        aria-hidden="true"></div>
    <div class="flex h-full min-h-0">
        <aside
            id="admin-navigation"
            :class="adminMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="x-sidebar fixed inset-y-0 left-0 z-50 flex h-full w-64 shrink-0 -translate-x-full flex-col justify-between overflow-x-hidden overflow-y-hidden bg-[#124143] px-4 py-6 text-[#F5F3EE] shadow-xl transition-transform duration-200 ease-in-out lg:translate-x-0">
            <div class="min-h-0 min-w-0 flex-1 overflow-x-hidden overflow-y-auto">
                <div class="mb-8 flex min-w-0 items-center justify-between gap-2 px-2">
                    <a href="{{ route('admin.dashboard') }}" aria-label="CareerUp Beranda admin" class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
                        <span class="min-w-0 shrink"><x-logo variant="light" size="sm" /></span>
                        <span class="min-w-0 rounded-md bg-white/10 px-1.5 py-1 text-center text-[11px] font-semibold leading-tight text-slate-100">Admin</span>
                    </a>
                    <button
                        type="button"
                        @click="adminMenuOpen = false"
                        class="rounded-lg p-2 text-slate-200 hover:bg-white/10 hover:text-white lg:hidden"
                        aria-controls="admin-navigation"
                        aria-label="Tutup menu admin">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav id="admin-menu" aria-label="Navigasi admin" class="space-y-1.5 text-sm font-medium">
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Beranda
                    </a>
                    <a href="{{ route('admin.jobs.index', ['type' => 'lowongan']) }}" @if(request()->routeIs('admin.jobs.*') && request('type', request()->route('type')) === 'lowongan') aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.jobs.*') && request('type', request()->route('type')) === 'lowongan' ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Lowongan
                    </a>
                    <a href="{{ route('admin.jobs.index', ['type' => 'magang']) }}" @if(request()->routeIs('admin.jobs.*') && request('type', request()->route('type')) === 'magang') aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.jobs.*') && request('type', request()->route('type')) === 'magang' ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Magang
                    </a>
                    <a href="{{ route('admin.trainings.index') }}" @if(request()->routeIs('admin.trainings.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.trainings.*') ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Pelatihan
                    </a>
                    <a href="{{ route('admin.applications.index') }}" @if(request()->routeIs('admin.applications.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.applications.*') ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Pelamar
                    </a>
                    <a href="{{ route('admin.subscriptions.index') }}" @if(request()->routeIs('admin.subscriptions.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.subscriptions.*') ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Langganan
                    </a>
                    <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs('admin.users.*') ? 'bg-white/15 font-bold text-white ring-1 ring-white/15' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        Pengguna
                    </a>
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0 border-t border-white/10 pt-4">
                @csrf
                <button type="submit" class="w-full rounded-2xl px-4 py-3 text-left text-base font-semibold text-slate-200 transition-colors hover:bg-white/10 hover:text-white">
                    Keluar
                </button>
            </form>
        </aside>

        <div class="ml-0 flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto lg:ml-64">
            <header class="x-topbar sticky top-0 z-30 shrink-0 border-b border-slate-200/80 bg-white">
                <div class="x-container flex h-16 items-center gap-4">
                    <button
                        type="button"
                        @click="adminMenuOpen = true"
                        :aria-expanded="adminMenuOpen.toString()"
                        aria-controls="admin-navigation"
                        aria-label="Buka menu admin"
                        class="rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 hover:text-brand-teal focus-visible:ring-2 focus-visible:ring-brand-teal lg:hidden">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @hasSection('admin-search')
                        <div class="min-w-0 flex-1">
                            @yield('admin-search')
                        </div>
                    @else
                        <div class="min-w-0 flex-1"></div>
                    @endif

                    @php
                        $adminName = auth()->user()->name;
                        $adminInitials = \Illuminate\Support\Str::of($adminName)->trim()->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
                    @endphp
                    <div class="ml-auto flex min-w-0 shrink-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-teal text-sm font-bold text-white ring-2 ring-slate-200" aria-label="Avatar {{ $adminName }}">
                            @if(auth()->user()->avatar)
                                <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="" class="h-full w-full object-cover">
                            @else
                                {{ $adminInitials }}
                            @endif
                        </span>
                        <span class="hidden max-w-48 truncate text-sm font-semibold text-slate-800 sm:block">{{ $adminName }}</span>
                    </div>
                </div>
            </header>

            <main class="min-h-0 flex-1 bg-[#F5F3EE] py-6 pb-10">
                <div class="x-container">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
