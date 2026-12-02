<!DOCTYPE html>
<html lang="id" class="h-full bg-[#0d2f31]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') - CareerUp</title>
    <meta name="description" content="@yield('meta_description', 'Masuk atau buat akun CareerUp untuk menemukan peluang karier.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CareerUp">
    <meta property="og:title" content="@yield('og_title', 'CareerUp')">
    <meta property="og:description" content="@yield('og_description', 'Temukan peluang karier bersama CareerUp.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    @include('components.font-preload')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#0d2f31] font-sans text-slate-100 antialiased selection:bg-[#F4A261] selection:text-white">
    <x-toast />
    <div class="min-h-full flex flex-col justify-center py-6 sm:py-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-4xl">
            <div class="flex h-[min(42rem,calc(100dvh-7rem))] flex-col overflow-hidden rounded-2xl bg-[#124143] shadow-2xl ring-1 ring-white/10 md:flex-row">
                <div class="relative hidden md:flex md:w-1/2 flex-col justify-between overflow-hidden bg-[#0b2f31] p-7 lg:p-9">
                    <img src="@yield('visual_image', asset('images/auth-login.jpg'))" alt="@yield('visual_alt', 'Tampilan CareerUp untuk menemukan peluang karier')" class="absolute inset-0 z-0 h-full w-full object-cover">
                    <div class="absolute inset-0 z-10 bg-gradient-to-b from-[#0a2324]/85 via-[#124143]/25 to-transparent" aria-hidden="true"></div>
                    <div class="absolute inset-0 z-10 bg-gradient-to-t from-[#0a2324]/90 via-[#124143]/45 to-transparent" aria-hidden="true"></div>
                    <div class="relative z-20 drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)]">
                        <a href="{{ route('landing') }}" aria-label="CareerUp - Beranda">
                            <x-logo variant="light" size="sm" />
                        </a>
                    </div>

                    <div class="relative z-20 text-[#F5F3EE] space-y-3">
                        <h2 class="font-heading text-2xl font-bold leading-snug text-white drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)]">
                            Temukan peluang yang menunjang kariermu.
                        </h2>
                        <p class="text-sm text-slate-200/90 leading-relaxed drop-shadow-[0_2px_8px_rgba(0,0,0,0.7)]">
                            Jelajahi lowongan pekerjaan, magang, dan pelatihan untuk langkah berikutnya.
                        </p>
                    </div>
                </div>

                <div class="flex min-h-0 w-full flex-col overflow-y-auto p-5 text-[#F5F3EE] sm:p-7 md:w-1/2 lg:p-9">
                    @yield('content')
                    <a href="{{ route('landing') }}" class="mt-4 inline-flex min-h-10 items-center text-xs font-semibold text-[#F4A261] hover:text-white">Kembali ke situs</a>
                </div>
            </div>

            <!-- Footer note -->
            <p class="mt-4 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} CareerUp Indonesia. Hak Cipta Dilindungi.
            </p>
        </div>
    </div>
</body>
</html>
