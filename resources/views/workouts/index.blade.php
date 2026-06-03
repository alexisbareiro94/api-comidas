@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    selectedMuscles: [], 
    intensity: 'media',
    startTimeStr: '{{ $activeWorkout ? $activeWorkout->date->toDateString() . ' ' . $activeWorkout->start_time : '' }}',
    elapsed: '00:00:00',
    init() {
        if (!this.startTimeStr) return;
        // Parse yyyy-mm-dd hh:mm:ss
        const start = new Date(this.startTimeStr.replace(/-/g, '/'));
        const updateTimer = () => {
            const diffMs = new Date() - start;
            if (diffMs < 0) {
                this.elapsed = '00:00:00';
                return;
            }
            const secs = Math.floor((diffMs / 1000) % 60);
            const mins = Math.floor((diffMs / (1000 * 60)) % 60);
            const hrs = Math.floor(diffMs / (1000 * 60 * 60));
            this.elapsed = [
                hrs.toString().padStart(2, '0'),
                mins.toString().padStart(2, '0'),
                secs.toString().padStart(2, '0')
            ].join(':');
        };
        updateTimer();
        setInterval(updateTimer, 1000);
    }
}">
    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-amber-400 uppercase bg-amber-400/10 px-2.5 py-1 rounded-full">
                Entrenamiento
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Registro de Actividad
        </h2>
        <p class="text-xs text-slate-400">
            Registra tu constancia y el estímulo muscular diario
        </p>
    </div>

    <!-- Active Session View vs Start Session -->
    @if($activeWorkout)
        <!-- ACTIVE WORKOUT: Chronometer + Completion Form -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-amber-400/30 rounded-3xl p-6 shadow-md space-y-6 relative overflow-hidden">
            <div class="absolute -right-10 -top-10 w-32 h-32 bg-amber-400/5 rounded-full blur-2xl"></div>

            <!-- Timer / Status -->
            <div class="flex flex-col items-center justify-center text-center gap-2 py-4">
                <div class="w-20 h-20 rounded-full bg-slate-950 flex items-center justify-center border-4 border-amber-400 shadow-2xl glow-neon relative animate-pulse">
                    <span class="text-3xl">⚡</span>
                </div>
                <div class="space-y-1 mt-2">
                    <h3 class="text-lg font-bold text-slate-100">Sesión en Curso</h3>
                    <p class="text-3xl font-mono font-black text-amber-400 tracking-wider" x-text="elapsed">
                        00:00:00
                    </p>
                    <p class="text-[10px] text-slate-500 font-bold uppercase">
                        Iniciado a las {{ \Carbon\Carbon::parse($activeWorkout->start_time)->format('H:i') }}
                    </p>
                </div>
            </div>

            <!-- Finish Form -->
            <form action="{{ route('workouts.end') }}" method="POST" class="space-y-5">
                @csrf
                
                <!-- Muscular Groups -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Grupos Musculares Entrenados</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['pecho', 'espalda', 'piernas', 'hombros', 'brazos', 'core'] as $group)
                            <label :class="selectedMuscles.includes('{{ $group }}') ? 'border-amber-400 text-amber-400 bg-amber-400/10' : 'border-slate-800 text-slate-400 bg-slate-950/60 hover:border-slate-700'"
                                   class="flex flex-col items-center justify-center p-3 border rounded-xl cursor-pointer select-none transition-all duration-300">
                                <input type="checkbox" name="muscular_groups[]" value="{{ $group }}" x-model="selectedMuscles" class="sr-only">
                                <span class="text-xs font-bold capitalize">{{ $group }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('muscular_groups')
                        <p class="text-xs text-red-500 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Intensity -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Intensidad Percibida</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['baja' => '😊', 'media' => '🔥', 'alta' => '💪'] as $level => $emoji)
                            <label :class="intensity === '{{ $level }}' ? 'border-amber-400 text-amber-400 bg-amber-400/10' : 'border-slate-800 text-slate-400 bg-slate-950/60 hover:border-slate-700'"
                                   class="flex flex-col items-center justify-center p-3 border rounded-xl cursor-pointer select-none transition-all duration-300">
                                <input type="radio" name="intensity" value="{{ $level }}" x-model="intensity" class="sr-only">
                                <span class="text-lg">{{ $emoji }}</span>
                                <span class="text-[10px] font-bold capitalize mt-0.5">{{ $level }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Duration (Optional override) -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Duración (opcional, en minutos)</label>
                    <input type="number" name="duration_minutes" placeholder="Auto-calculado si se deja vacío" 
                           class="w-full bg-slate-950 border border-slate-850 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-amber-400/40">
                </div>

                <!-- Buttons -->
                <div class="flex gap-3 pt-2">
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-bold py-3.5 px-4 rounded-xl text-xs shadow-md shadow-amber-400/20 active:scale-95 transition-all">
                        Terminar Entrenamiento 🏆
                    </button>
                </div>
            </form>

            <form action="{{ route('workouts.skip') }}" method="POST" class="text-center pt-2">
                @csrf
                <button type="submit" class="text-xs font-bold text-slate-500 hover:text-slate-400 tracking-wide underline">
                    Descartar/Saltar Sesión Hoy
                </button>
            </form>
        </div>
    @else
        <!-- INACTIVE WORKOUT: Start / Skip controls -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-8 shadow-md flex flex-col items-center justify-center gap-6 relative overflow-hidden">
            <div class="absolute -right-10 -top-10 w-32 h-32 bg-amber-400/5 rounded-full blur-2xl"></div>

            <div class="flex flex-col items-center justify-center gap-4 text-center">
                <div class="w-24 h-24 rounded-full bg-slate-950 flex items-center justify-center border-4 border-slate-850 shadow-inner relative hover:border-amber-400/40 transition-colors duration-500">
                    <span class="text-4xl opacity-75">🏋️</span>
                </div>
                <div class="space-y-1">
                    <h4 class="text-lg font-bold text-slate-300">Entrenamiento Inactivo</h4>
                    <p class="text-xs text-slate-500 px-4">
                        ¿Listo para activar tu metabolismo y desarrollar masa muscular hoy?
                    </p>
                </div>

                <div class="flex flex-col gap-3 w-full mt-4">
                    <form action="{{ route('workouts.start') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit"
                                class="w-full bg-gradient-to-r from-amber-400 to-amber-300 hover:from-amber-300 hover:to-amber-400 text-slate-950 font-black py-4 px-8 rounded-2xl shadow-xl transition-all duration-300 active:scale-95 text-xs tracking-wider uppercase">
                            Empezar Entrenamiento Now 🔥
                        </button>
                    </form>

                    <form action="{{ route('workouts.skip') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit"
                                class="w-full bg-slate-950 border border-slate-850 hover:bg-slate-900 text-slate-400 font-bold py-3 px-8 rounded-2xl transition-all duration-300 active:scale-95 text-xs tracking-wider uppercase">
                            Hoy No Voy a Entrenar 🛌
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Workout History -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-amber-400"></span>
            Historial de Sesiones
        </h3>

        <div class="space-y-2.5 max-h-60 overflow-y-auto no-scrollbar">
            @if($logs->isEmpty())
                <p class="text-xs text-slate-500 text-center py-4 font-medium">Aún no hay entrenamientos registrados. ¡Comienza uno hoy!</p>
            @else
                @foreach($logs as $log)
                    <div class="flex items-center justify-between bg-slate-950/40 border border-slate-800/40 p-4 rounded-2xl">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-400/10 border border-amber-400/20 flex items-center justify-center text-amber-400">
                                @if($log->skipped)
                                    <span class="text-base">🛌</span>
                                @else
                                    <span class="text-base">🏋️</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-sm font-black text-slate-200">
                                    @if($log->skipped)
                                        Sesión Saltada
                                    @else
                                        Entrenamiento • {{ $log->duration_minutes }} min
                                    @endif
                                </span>
                                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                    {{ \Carbon\Carbon::parse($log->date)->format('d M, Y') }} • {{ ucfirst($log->period) }}
                                </p>
                            </div>
                        </div>

                        @if(! $log->skipped)
                            <div class="flex flex-col items-end gap-1.5">
                                <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-amber-400/10 text-amber-400 border border-amber-400/20">
                                    Intensidad {{ ucfirst($log->intensity) }}
                                </span>
                                @if(count($log->muscular_groups ?? []) > 0)
                                    <p class="text-[9px] text-slate-400 max-w-[120px] truncate text-right font-medium capitalize">
                                        {{ implode(', ', $log->muscular_groups) }}
                                    </p>
                                @endif
                            </div>
                        @else
                            <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-slate-900 text-slate-500 border border-slate-850">
                                Ninguna
                            </span>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
