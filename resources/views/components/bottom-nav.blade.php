@php
    $currentPath = request()->path();
    $isHome = request()->routeIs('dashboard') || $currentPath === '/' || $currentPath === 'dashboard';
    $isNutrition = request()->routeIs('meals.*') || request()->is('meals*');
    $isWorkout = request()->routeIs('workouts.*') || request()->is('workouts*');
    $isPantry = request()->routeIs('pantry.*') || request()->is('pantry*');
    $isAssistant = request()->routeIs('assistant.*') || request()->is('assistant*');
@endphp

<nav class="fixed bottom-0 left-0 right-0 max-w-md mx-auto h-20 bg-slate-950/85 backdrop-blur-xl border-t border-slate-900/80 flex items-center justify-around px-2 z-50 pb-safe">
    
    <!-- Inicio (Dashboard) -->
    <a href="{{ Route::has('dashboard') ? route('dashboard') : '/dashboard' }}" 
       class="flex flex-col items-center justify-center w-16 h-16 rounded-2xl transition-all duration-300 relative group">
        <div class="p-1.5 rounded-xl transition-all duration-300 {{ $isHome ? 'text-brand-neon scale-110' : 'text-slate-500 group-hover:text-slate-300' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </div>
        <span class="text-[10px] font-medium tracking-wide mt-0.5 {{ $isHome ? 'text-brand-neon font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
            Inicio
        </span>
        @if($isHome)
            <span class="absolute bottom-1 w-1 h-1 rounded-full bg-brand-neon shadow-sm glow-neon"></span>
        @endif
    </a>

    <!-- Nutrición (Meals) -->
    <a href="{{ Route::has('meals.index') ? route('meals.index') : '/meals' }}" 
       class="flex flex-col items-center justify-center w-16 h-16 rounded-2xl transition-all duration-300 relative group">
        <div class="p-1.5 rounded-xl transition-all duration-300 {{ $isNutrition ? 'text-brand-cyan scale-110' : 'text-slate-500 group-hover:text-slate-300' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
        </div>
        <span class="text-[10px] font-medium tracking-wide mt-0.5 {{ $isNutrition ? 'text-brand-cyan font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
            Nutrición
        </span>
        @if($isNutrition)
            <span class="absolute bottom-1 w-1 h-1 rounded-full bg-brand-cyan shadow-sm glow-cyan"></span>
        @endif
    </a>

    <!-- Entrenamiento (Workouts) -->
    <a href="{{ Route::has('workouts.index') ? route('workouts.index') : '/workouts' }}" 
       class="flex flex-col items-center justify-center w-16 h-16 rounded-2xl transition-all duration-300 relative group">
        <div class="p-1.5 rounded-xl transition-all duration-300 {{ $isWorkout ? 'text-amber-400 scale-110' : 'text-slate-500 group-hover:text-slate-300' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <span class="text-[10px] font-medium tracking-wide mt-0.5 {{ $isWorkout ? 'text-amber-400 font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
            Entrenar
        </span>
        @if($isWorkout)
            <span class="absolute bottom-1 w-1 h-1 rounded-full bg-amber-400 shadow-sm shadow-amber-400/50"></span>
        @endif
    </a>

    <!-- Alacena (Pantry) -->
    <a href="{{ Route::has('pantry.index') ? route('pantry.index') : '/pantry' }}" 
       class="flex flex-col items-center justify-center w-16 h-16 rounded-2xl transition-all duration-300 relative group">
        <div class="p-1.5 rounded-xl transition-all duration-300 {{ $isPantry ? 'text-emerald-400 scale-110' : 'text-slate-500 group-hover:text-slate-300' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
        </div>
        <span class="text-[10px] font-medium tracking-wide mt-0.5 {{ $isPantry ? 'text-emerald-400 font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
            Alacena
        </span>
        @if($isPantry)
            <span class="absolute bottom-1 w-1 h-1 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400/50"></span>
        @endif
    </a>

    <!-- Asistente IA (Chat) -->
    <a href="{{ Route::has('assistant.chat') ? route('assistant.chat') : '/assistant' }}" 
       class="flex flex-col items-center justify-center w-16 h-16 rounded-2xl transition-all duration-300 relative group">
        <div class="p-1.5 rounded-xl transition-all duration-300 {{ $isAssistant ? 'text-brand-purple scale-110' : 'text-slate-500 group-hover:text-slate-300' }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
            </svg>
        </div>
        <span class="text-[10px] font-medium tracking-wide mt-0.5 {{ $isAssistant ? 'text-brand-purple font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
            Asistente IA
        </span>
        @if($isAssistant)
            <span class="absolute bottom-1 w-1 h-1 rounded-full bg-brand-purple shadow-sm glow-purple"></span>
        @endif
    </a>

</nav>
