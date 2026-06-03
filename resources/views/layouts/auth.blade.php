<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-brand-bg select-none">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Antigravity Fitness') }} - Autenticación</title>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Extra Styles / Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    
    <!-- Alpine.js Cloak Cloaking -->
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full bg-brand-bg text-slate-100 font-sans antialiased overflow-hidden flex items-center justify-center">
    <!-- Main Auth Wrapper (Centered Mobile Screen mockup) -->
    <div class="w-full max-w-md h-full flex flex-col justify-between bg-brand-bg relative px-6 py-12 md:border-x md:border-slate-800/60 shadow-2xl overflow-y-auto no-scrollbar">
        
        <!-- Elegant Logo / Header -->
        <div class="flex flex-col items-center mt-8">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-brand-neon via-brand-cyan to-brand-purple flex items-center justify-center shadow-xl glow-neon mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9 text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
                Antigravity AI
            </h1>
            <p class="text-xs text-slate-400 mt-1 font-medium tracking-wide">
                Rendimiento Deportivo y Nutrición Inteligente
            </p>
        </div>

        <!-- Auth Body Content -->
        <div class="my-auto py-8">
            @yield('content')
        </div>

        <!-- Auth Footer -->
        <div class="text-center mt-auto">
            <p class="text-[10px] text-slate-500 font-medium tracking-wider uppercase">
                &copy; {{ date('Y') }} Antigravity Corp. Todos los derechos reservados.
            </p>
        </div>

    </div>
</body>
</html>
