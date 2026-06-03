<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-brand-bg select-none">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Antigravity Fitness') }}</title>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Extra Styles / Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    
    <!-- Alpine.js Cloak Cloaking -->
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full bg-brand-bg text-slate-100 font-sans antialiased overflow-hidden">
    <!-- Main Mobile Shell -->
    <div class="mx-auto max-w-md h-full flex flex-col bg-brand-bg relative shadow-2xl md:border-x md:border-slate-800/60">
        
        <!-- Elegant Top Header -->
        <header class="pt-safe shrink-0 bg-slate-950/40 backdrop-blur-md border-b border-slate-900/60 flex items-center justify-between px-6 z-40" style="height: calc(4rem + env(safe-area-inset-top, 0px));">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-neon to-brand-cyan flex items-center justify-center font-bold text-slate-950 text-sm shadow-md glow-neon">
                    {{ Auth::user() ? strtoupper(substr(Auth::user()->name, 0, 2)) : 'FIT' }}
                </div>
                <div>
                    <h1 class="text-sm font-semibold tracking-wide text-slate-100">
                        {{ Auth::user() ? Auth::user()->name : 'Invitado' }}
                    </h1>
                    <p class="text-[10px] text-slate-400 font-medium tracking-wider uppercase">
                        {{ Auth::user()?->profile?->level ?? 'Novato' }}
                    </p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- Notifications button -->
                <button class="relative p-2 text-slate-400 hover:text-slate-200 transition-colors rounded-xl bg-slate-900/50 border border-slate-800/40">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-brand-cyan shadow-sm glow-cyan"></span>
                </button>
            </div>
        </header>

        <!-- Dynamic Page Notifications (Toast Alerts) -->
        @if (session('success'))
            <div x-data="{ show: true }" 
                 x-show="show" 
                 x-init="setTimeout(() => show = false, 4000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="absolute left-4 right-4 bg-slate-900/90 backdrop-blur border border-brand-neon/30 text-slate-100 px-4 py-3 rounded-2xl shadow-xl z-50 flex items-center justify-between"
                 style="top: calc(5rem + env(safe-area-inset-top, 0px));"
                 x-cloak>
                <div class="flex items-center gap-2.5">
                    <span class="text-brand-neon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-slate-400 hover:text-slate-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div x-data="{ show: true }" 
                 x-show="show" 
                 x-init="setTimeout(() => show = false, 5000)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-2"
                 class="absolute left-4 right-4 bg-slate-900/90 backdrop-blur border border-red-500/30 text-slate-100 px-4 py-3 rounded-2xl shadow-xl z-50 flex items-center justify-between"
                 style="top: calc(5rem + env(safe-area-inset-top, 0px));"
                 x-cloak>
                <div class="flex items-center gap-2.5">
                    <span class="text-red-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="text-sm font-medium">{{ session('error') }}</span>
                </div>
                <button @click="show = false" class="text-slate-400 hover:text-slate-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <!-- Scrollable Main Content -->
        <main class="flex-1 overflow-y-auto no-scrollbar pb-24 relative">
            <div class="p-6">
                @yield('content')
            </div>
        </main>

        <!-- Bottom Navigation Bar component -->
        <x-bottom-nav />

    </div>
</body>
</html>
