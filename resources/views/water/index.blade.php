@extends('layouts.app')

@section('content')
<div x-data="{ 
    count: {{ $dailyTotalMl }}, 
    target: 3000, 
    saving: false,
    logs: @js($logs),
    async addWater(amount) {
        if (this.saving) return;
        this.saving = true;
        try {
            let res = await fetch('{{ route('water.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ amount_ml: amount })
            });
            let data = await res.json();
            this.count = data.daily_total_ml;
            
            // Add new log to the list
            this.logs.unshift({
                id: data.water_log.id,
                amount_ml: data.water_log.amount_ml,
                logged_at: data.water_log.logged_at
            });
        } catch(e) {
            console.error('Failed to log water', e);
        } finally {
            this.saving = false;
        }
    },
    async deleteLog(id, index) {
        try {
            let res = await fetch(`/water/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            let data = await res.json();
            this.count = data.daily_total_ml;
            this.logs.splice(index, 1);
        } catch(e) {
            console.error('Failed to delete log', e);
        }
    },
    formatTime(dateTimeStr) {
        if (!dateTimeStr) return '';
        let t = new Date(dateTimeStr);
        return t.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-brand-cyan uppercase bg-brand-cyan/10 px-2.5 py-1 rounded-full">
                Nutrición
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Registro de Hidratación
        </h2>
        <p class="text-xs text-slate-400">
            Mantén tu rendimiento físico en niveles óptimos
        </p>
    </div>

    <!-- Interactive Animated Cup Card -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md flex flex-col items-center gap-6 relative overflow-hidden">
        
        <!-- Water Cylinder Animation -->
        <div class="w-36 h-48 bg-slate-950/80 rounded-2xl border-4 border-slate-800 flex items-end justify-center overflow-hidden relative shadow-inner">
            <!-- Bubbles background -->
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_var(--tw-gradient-stops))] from-slate-950/10 via-slate-950/60 to-slate-950 opacity-40 z-10"></div>
            
            <!-- Fluid Volume -->
            <div class="w-full bg-gradient-to-t from-brand-cyan/80 to-brand-cyan shadow-[0_0_20px_rgba(0,240,255,0.4)] transition-all duration-1000 ease-out relative"
                 :style="`height: ${Math.min(100, (count/target)*100)}%`">
                
                <!-- Dynamic Wave Effect using simple wave mask -->
                <div class="absolute -top-3 left-0 w-[200%] h-4 bg-brand-cyan opacity-90 rounded-full animate-pulse transform -translate-x-1/4"></div>
            </div>

            <!-- Absolute overlay showing percentage -->
            <div class="absolute inset-0 flex flex-col items-center justify-center z-20">
                <span class="text-3xl font-black text-slate-100 drop-shadow-md" x-text="`${Math.round(Math.min(100, (count/target)*100))}%`"></span>
                <span class="text-[10px] text-slate-300 font-bold uppercase tracking-wider mt-1 drop-shadow" x-text="`${count} / ${target} ml`"></span>
            </div>
        </div>

        <!-- Quick Log Actions -->
        <div class="w-full grid grid-cols-3 gap-3">
            <button @click="addWater(250)" 
                    class="bg-slate-950 hover:bg-slate-850 border border-slate-800 text-brand-cyan hover:border-brand-cyan/40 px-3 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all active:scale-95">
                <span class="text-sm font-black">+250</span>
                <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wide">Vaso</span>
            </button>
            <button @click="addWater(500)" 
                    class="bg-slate-950 hover:bg-slate-850 border border-slate-800 text-brand-cyan hover:border-brand-cyan/40 px-3 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all active:scale-95 shadow-md glow-cyan">
                <span class="text-sm font-black">+500</span>
                <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wide">Botella</span>
            </button>
            <button @click="addWater(1000)" 
                    class="bg-slate-950 hover:bg-slate-850 border border-slate-800 text-brand-cyan hover:border-brand-cyan/40 px-3 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all active:scale-95">
                <span class="text-sm font-black">+1000</span>
                <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wide">Termo</span>
            </button>
        </div>
    </div>

    <!-- Logs History Card -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-brand-cyan"></span>
            Historial de Hoy
        </h3>

        <!-- Logs Container -->
        <div class="space-y-2.5 max-h-56 overflow-y-auto no-scrollbar">
            <template x-if="logs.length === 0">
                <p class="text-xs text-slate-500 text-center py-4 font-medium">Aún no has registrado agua hoy. ¡Mantente hidratado!</p>
            </template>
            <template x-for="(log, idx) in logs" :key="log.id">
                <div class="flex items-center justify-between bg-slate-950/40 border border-slate-800/40 p-4 rounded-2xl transition-all duration-300 hover:border-brand-cyan/20">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-brand-cyan/10 border border-brand-cyan/20 flex items-center justify-center text-brand-cyan shadow-inner">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 9.172V5L8 4z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-sm font-black text-slate-200" x-text="`${log.amount_ml} ml`"></span>
                            <p class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider mt-0.5" x-text="formatTime(log.logged_at)"></p>
                        </div>
                    </div>

                    <!-- Deletion button -->
                    <button @click="deleteLog(log.id, idx)" 
                            class="text-slate-500 hover:text-red-400 p-2 rounded-xl bg-slate-900/40 hover:bg-red-500/10 border border-slate-800/40 hover:border-red-500/20 transition-all active:scale-95">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
