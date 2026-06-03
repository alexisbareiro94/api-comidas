@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-amber-400 uppercase bg-amber-400/10 px-2.5 py-1 rounded-full">
                Descanso
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Registro de Sueño
        </h2>
        <p class="text-xs text-slate-400">
            Regula tu recuperación muscular y energía diaria
        </p>
    </div>

    <!-- Active Sleep Session Control (Alpine.js State) -->
    <div x-data="{ wokeUpMode: false }" class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-8 shadow-md flex flex-col items-center justify-center gap-6 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-amber-400/5 rounded-full blur-2xl"></div>

        @if($activeSleepLog)
            <!-- Sleeping State View -->
            <div x-show="!wokeUpMode" class="flex flex-col items-center justify-center gap-4 text-center">
                <div class="w-24 h-24 rounded-full bg-slate-950 flex items-center justify-center border-4 border-amber-400/80 shadow-2xl glow-neon relative animate-pulse">
                    <span class="text-4xl">💤</span>
                </div>
                <div class="space-y-1">
                    <h4 class="text-lg font-bold text-slate-100">Sesión de Sueño Activa</h4>
                    <p class="text-xs text-slate-400">
                        Iniciado anoche a las {{ \Carbon\Carbon::parse($activeSleepLog->went_to_sleep_at)->format('H:i') }}
                    </p>
                </div>

                <button @click="wokeUpMode = true"
                        class="mt-4 bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-bold py-3 px-8 rounded-2xl shadow-xl transition-all duration-300 active:scale-95 text-sm tracking-wide">
                    Despertarme y Registrar Calidad
                </button>
            </div>

            <!-- Wake Up Quality Selector Form -->
            <div x-show="wokeUpMode" x-cloak class="w-full space-y-4">
                <h3 class="text-sm font-bold text-center text-slate-200">¿Cómo dormiste anoche?</h3>
                <form action="{{ route('sleep.end') }}" method="POST" class="space-y-5">
                    @csrf
                    
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex flex-col items-center justify-center p-4 bg-slate-950/60 border border-slate-800 rounded-2xl cursor-pointer hover:border-amber-400/30 transition-all select-none">
                            <input type="radio" name="quality" value="excelente" checked class="sr-only peer">
                            <span class="text-2xl mb-1">🤩</span>
                            <span class="text-xs font-semibold text-slate-300 peer-checked:text-amber-400">Excelente</span>
                        </label>
                        <label class="flex flex-col items-center justify-center p-4 bg-slate-950/60 border border-slate-800 rounded-2xl cursor-pointer hover:border-amber-400/30 transition-all select-none">
                            <input type="radio" name="quality" value="buena" class="sr-only peer">
                            <span class="text-2xl mb-1">😊</span>
                            <span class="text-xs font-semibold text-slate-300 peer-checked:text-amber-400">Buena</span>
                        </label>
                        <label class="flex flex-col items-center justify-center p-4 bg-slate-950/60 border border-slate-800 rounded-2xl cursor-pointer hover:border-amber-400/30 transition-all select-none">
                            <input type="radio" name="quality" value="regular" class="sr-only peer">
                            <span class="text-2xl mb-1">😐</span>
                            <span class="text-xs font-semibold text-slate-300 peer-checked:text-amber-400">Regular</span>
                        </label>
                        <label class="flex flex-col items-center justify-center p-4 bg-slate-950/60 border border-slate-800 rounded-2xl cursor-pointer hover:border-amber-400/30 transition-all select-none">
                            <input type="radio" name="quality" value="mala" class="sr-only peer">
                            <span class="text-2xl mb-1">🥱</span>
                            <span class="text-xs font-semibold text-slate-300 peer-checked:text-amber-400">Mala</span>
                        </label>
                    </div>

                    <div class="flex gap-3">
                        <button type="button" @click="wokeUpMode = false" 
                                class="flex-1 bg-slate-950 border border-slate-800 hover:bg-slate-850 text-slate-300 font-bold py-3 px-4 rounded-xl text-xs">
                            Atrás
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold py-3 px-4 rounded-xl text-xs shadow-md shadow-amber-400/20">
                            Finalizar Registro
                        </button>
                    </div>
                </form>
            </div>
        @else
            <!-- Sleep Offline State (Start sleep) -->
            <div class="flex flex-col items-center justify-center gap-4 text-center">
                <div class="w-24 h-24 rounded-full bg-slate-950 flex items-center justify-center border-4 border-slate-850 shadow-inner relative hover:border-amber-400/40 transition-colors duration-500">
                    <span class="text-4xl opacity-75">🌙</span>
                </div>
                <div class="space-y-1">
                    <h4 class="text-lg font-bold text-slate-300">Descanso Inactivo</h4>
                    <p class="text-xs text-slate-500">¿Listo para ir a descansar y permitir que tus fibras musculares se reparen?</p>
                </div>

                <form action="{{ route('sleep.start') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="mt-4 bg-gradient-to-r from-slate-950 to-slate-900 hover:from-slate-900 hover:to-slate-850 text-amber-400 font-bold py-3 px-8 rounded-2xl border border-slate-800 shadow-xl transition-all duration-300 active:scale-95 text-sm tracking-wide glow-purple">
                        Ir a Dormir Now 💤
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Sleep History list -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-amber-400"></span>
            Historial de Descanso
        </h3>

        <!-- Table list -->
        <div class="space-y-2.5 max-h-56 overflow-y-auto no-scrollbar">
            @if($logs->isEmpty())
                <p class="text-xs text-slate-500 text-center py-4 font-medium">Aún no hay registros de sueño completados. ¡Que descanses bien!</p>
            @else
                @foreach($logs as $log)
                    @php
                        $qualityEmojis = [
                            'excelente' => '🤩',
                            'buena' => '😊',
                            'regular' => '😐',
                            'mala' => '🥱'
                        ];
                    @endphp
                    <div class="flex items-center justify-between bg-slate-950/40 border border-slate-800/40 p-4 rounded-2xl">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400">
                                <span class="text-lg">{{ $qualityEmojis[strtolower($log->quality)] ?? '😊' }}</span>
                            </div>
                            <div>
                                <span class="text-sm font-black text-slate-200">
                                    {{ round($log->duration_minutes / 60, 1) }} horas
                                </span>
                                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                    {{ \Carbon\Carbon::parse($log->date)->format('d M, Y') }} • Calidad {{ ucfirst($log->quality) }}
                                </p>
                            </div>
                        </div>

                        <div class="text-[10px] text-slate-400 font-semibold bg-slate-900 border border-slate-800/60 px-2.5 py-1 rounded-lg">
                            {{ \Carbon\Carbon::parse($log->went_to_sleep_at)->format('H:i') }} - {{ \Carbon\Carbon::parse($log->woke_up_at)->format('H:i') }}
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
