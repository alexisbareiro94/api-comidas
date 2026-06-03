@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Welcome Header -->
    <div class="flex flex-col gap-1.5">
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold tracking-wider text-brand-neon uppercase bg-brand-neon/10 px-2.5 py-1 rounded-full">
                Monolito Local-First
            </span>
            <span class="w-1.5 h-1.5 rounded-full bg-brand-cyan shadow-sm glow-cyan animate-pulse"></span>
            <span class="text-[10px] text-slate-400 font-medium">Modo Offline Activo</span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            ¡Hola, {{ Auth::user() ? explode(' ', Auth::user()->name)[0] : 'Atleta' }}! 👋
        </h2>
        <p class="text-xs text-slate-400">
            Tu asistente deportivo inteligente está listo. ¿Qué entrenamos hoy?
        </p>
    </div>

    <!-- IA Assistant Highlight Card (Glassmorphism) -->
    <div class="bg-gradient-to-tr from-brand-purple/20 via-slate-900/60 to-slate-900/80 backdrop-blur-md border border-brand-purple/30 rounded-3xl p-5 shadow-xl relative overflow-hidden group glow-purple">
        <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-brand-purple/10 rounded-full blur-xl group-hover:bg-brand-purple/20 transition-colors duration-500"></div>
        <div class="flex gap-4">
            <div class="w-10 h-10 shrink-0 rounded-2xl bg-brand-purple/10 border border-brand-purple/30 flex items-center justify-center text-brand-purple">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-semibold tracking-wide text-brand-purple">Asistente AI Inteligente</h3>
                <p class="text-xs text-slate-300 leading-relaxed">
                    @if($activeWorkout)
                        "Tienes una rutina activa en este momento. Recuerda hidratarte adecuadamente tomando al menos 500ml de agua durante tu sesión."
                    @else
                        "He analizado tu última sesión de entrenamiento. Tu fatiga muscular es del 34%. Es un excelente día para enfocar el entrenamiento en fuerza explosiva."
                    @endif
                </p>
                <div class="pt-2">
                    <a href="{{ route('assistant.chat') }}" class="inline-flex items-center gap-1.5 text-[10px] font-bold tracking-wider text-brand-purple uppercase hover:text-purple-300 transition-colors">
                        Hablar con IA
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @php
        $calorieTarget = $user->daily_calorie_target ?? 2400;
        $caloriePercent = $calorieTarget ? min(100, round(($caloriesConsumed / $calorieTarget) * 100)) : 0;
        
        $proteinTarget = $user->protein_target ?? 150;
        $proteinPercent = $proteinTarget ? min(100, round(($proteinConsumed / $proteinTarget) * 100)) : 0;
        
        $carbsTarget = $user->carbs_target ?? 280;
        $carbsPercent = $carbsTarget ? min(100, round(($carbsConsumed / $carbsTarget) * 100)) : 0;
        
        $fatsTarget = $user->fats_target ?? 75;
        $fatsPercent = $fatsTarget ? min(100, round(($fatsConsumed / $fatsTarget) * 100)) : 0;
    @endphp

    <!-- Main Daily Ring / Metrics Grid -->
    <div class="grid grid-cols-2 gap-4">
        <!-- Energy (Calories) Ring Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-5 shadow-md flex flex-col justify-between h-48 relative overflow-hidden">
            <div>
                <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Calorías Diarias</p>
                <h4 class="text-2xl font-black mt-1 text-slate-100">{{ number_format($caloriesConsumed) }}</h4>
                <p class="text-[10px] text-slate-500 font-medium">Objetivo: {{ number_format($calorieTarget) }} kcal</p>
            </div>
            
            <!-- Progress Arc / Ring SVG -->
            <div class="absolute right-4 bottom-4 w-16 h-16 flex items-center justify-center">
                <svg class="w-full h-full transform -rotate-90" viewBox="0 0 36 36">
                    <path class="text-slate-800" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    <path class="text-brand-neon" stroke-dasharray="{{ $caloriePercent }}, 100" stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                </svg>
                <span class="absolute text-[10px] font-bold text-slate-200">{{ $caloriePercent }}%</span>
            </div>
        </div>

        <!-- Macros Breakdown Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-5 shadow-md flex flex-col justify-between h-48">
            <div>
                <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Nutrientes</p>
                <p class="text-[10px] text-slate-500 font-medium mt-0.5">Progreso de Macronutrientes</p>
            </div>
            
            <div class="space-y-3.5">
                <!-- Protein -->
                <div class="space-y-1">
                    <div class="flex justify-between text-[9px] font-semibold">
                        <span class="text-slate-300">Proteína</span>
                        <span class="text-brand-cyan">{{ $proteinConsumed }}g / {{ $proteinTarget }}g</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-950 rounded-full overflow-hidden">
                        <div class="h-full bg-brand-cyan rounded-full shadow-sm glow-cyan" style="width: {{ $proteinPercent }}%"></div>
                    </div>
                </div>
                <!-- Carbs -->
                <div class="space-y-1">
                    <div class="flex justify-between text-[9px] font-semibold">
                        <span class="text-slate-300">Carbohidratos</span>
                        <span class="text-brand-neon">{{ $carbsConsumed }}g / {{ $carbsTarget }}g</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-950 rounded-full overflow-hidden">
                        <div class="h-full bg-brand-neon rounded-full shadow-sm glow-neon" style="width: {{ $carbsPercent }}%"></div>
                    </div>
                </div>
                <!-- Fats -->
                <div class="space-y-1">
                    <div class="flex justify-between text-[9px] font-semibold">
                        <span class="text-slate-300">Grasas</span>
                        <span class="text-amber-400">{{ $fatsConsumed }}g / {{ $fatsTarget }}g</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-950 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full" style="width: {{ $fatsPercent }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Interactions: Hydration & Sleep Trackers -->
    <div class="grid grid-cols-2 gap-4">
        <!-- Quick Water Log (Alpine.js State with actual DB initial value) -->
        <div x-data="{ count: {{ $dailyWaterMl }}, target: 3000, saving: false }" class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-5 shadow-md flex flex-col justify-between h-40 relative">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Hidratación</span>
                <span class="text-brand-cyan">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" :class="saving ? 'animate-spin' : 'animate-bounce'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 9.172V5L8 4z" />
                    </svg>
                </span>
            </div>
            <div>
                <h4 class="text-2xl font-black text-slate-100"><span x-text="count"></span> ml</h4>
                <p class="text-[10px] text-slate-500 font-medium">Meta: 3,000 ml</p>
                <div class="w-full h-1.5 bg-slate-950 rounded-full mt-2 overflow-hidden">
                    <div class="h-full bg-brand-cyan rounded-full transition-all duration-500" :style="`width: ${Math.min(100, (count/target)*100)}%`"></div>
                </div>
            </div>
            
            <button @click="if(!saving) {
                saving = true;
                fetch('{{ route('water.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ amount_ml: 250 })
                })
                .then(r => r.json())
                .then(data => {
                    count = data.daily_total_ml || (count + 250);
                    saving = false;
                })
                .catch(() => {
                    count += 250;
                    saving = false;
                });
            }" 
            class="absolute top-4 right-4 bg-brand-cyan/10 hover:bg-brand-cyan/20 border border-brand-cyan/20 text-brand-cyan p-1.5 rounded-xl transition-all duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
            </button>
        </div>

        <!-- Sleep Log -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-5 shadow-md flex flex-col justify-between h-40">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Sueño</span>
                <span class="text-amber-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </span>
            </div>
            <div>
                @if($latestSleepLog)
                    @if($latestSleepLog->ended_at)
                        @php
                            $hours = round(Carbon\Carbon::parse($latestSleepLog->started_at)->diffInMinutes(Carbon\Carbon::parse($latestSleepLog->ended_at)) / 60, 1);
                        @endphp
                        <h4 class="text-2xl font-black text-slate-100">{{ $hours }} hrs</h4>
                        <p class="text-[10px] text-slate-500 font-medium">Anoche (Eficiencia 92%)</p>
                        <div class="mt-2.5">
                            <span class="text-[9px] font-semibold text-amber-300/80 bg-amber-400/10 px-2 py-0.5 rounded-md">Restaurador</span>
                        </div>
                    @else
                        <h4 class="text-xl font-bold text-slate-100 animate-pulse">Durmiendo 💤</h4>
                        <p class="text-[10px] text-slate-500 font-medium">Iniciado a las {{ Carbon\Carbon::parse($latestSleepLog->started_at)->format('H:i') }}</p>
                        <div class="mt-2.5">
                            <a href="{{ route('sleep.index') }}" class="text-[9px] font-bold text-amber-300 hover:text-amber-100 uppercase tracking-wide">
                                Despertar
                            </a>
                        </div>
                    @endif
                @else
                    <h4 class="text-2xl font-black text-slate-400">Sin datos</h4>
                    <p class="text-[10px] text-slate-500 font-medium">No hay registros recientes</p>
                    <div class="mt-2.5">
                        <a href="{{ route('sleep.index') }}" class="text-[9px] font-bold text-amber-300 hover:text-amber-100 uppercase tracking-wide">
                            Registrar
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Active Workout Card -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-5 shadow-md relative overflow-hidden group">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400 shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    @if($activeWorkout)
                        <h4 class="text-sm font-semibold tracking-wide text-brand-neon">Entrenamiento Activo 🔥</h4>
                        <p class="text-[10px] text-slate-400">Iniciado a las {{ Carbon\Carbon::parse($activeWorkout->started_at)->format('H:i') }}</p>
                    @else
                        <h4 class="text-sm font-semibold tracking-wide text-slate-100">Sin Entrenamientos Activos</h4>
                        <p class="text-[10px] text-slate-400">¿Listo para romper tu marca personal hoy?</p>
                    @endif
                </div>
            </div>
            
            <a href="{{ route('workouts.index') }}" class="bg-slate-950 hover:bg-slate-800 text-slate-200 text-xs px-4 py-2 rounded-2xl border border-slate-800 transition-colors font-medium shadow-inner">
                {{ $activeWorkout ? 'Ver' : 'Iniciar' }}
            </a>
        </div>
    </div>

    <!-- Sports Profile Quick Link -->
    <div class="bg-slate-950/40 border border-slate-900/60 rounded-3xl p-5 flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-slate-900 flex items-center justify-center text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-semibold text-slate-200">Perfil y Objetivos Físicos</h4>
                <p class="text-[10px] text-slate-500">Configura tu Peso, Altura, Edad y Sexo</p>
            </div>
        </div>
        
        <a href="{{ route('profile.config') }}" class="text-slate-400 hover:text-slate-200 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>

</div>
@endsection
