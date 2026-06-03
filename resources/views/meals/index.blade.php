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
            <span class="text-xs font-semibold tracking-wider text-brand-cyan uppercase bg-brand-cyan/10 px-2.5 py-1 rounded-full">
                Nutrición
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Diario de Nutrición
        </h2>
        <p class="text-xs text-slate-400">
            Controla tu ingesta calórica y distribución de macronutrientes
        </p>
    </div>

    <!-- Macros Dashboard Progress -->
    @php
        $calTarget = $targets['calories'] > 0 ? $targets['calories'] : 2000;
        $pctCal = min(100, round(($totals['calories'] / $calTarget) * 100));

        $pTarget = $targets['protein'] > 0 ? $targets['protein'] : 150;
        $pctP = min(100, round(($totals['protein'] / $pTarget) * 100));

        $cTarget = $targets['carbs'] > 0 ? $targets['carbs'] : 250;
        $pctC = min(100, round(($totals['carbs'] / $cTarget) * 100));

        $fTarget = $targets['fat'] > 0 ? $targets['fat'] : 70;
        $pctF = min(100, round(($totals['fat'] / $fTarget) * 100));
    @endphp
    
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-5 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-brand-cyan/5 rounded-full blur-2xl"></div>

        <div class="flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest block">Consumo Hoy</span>
                <span class="text-2xl font-black text-slate-200">
                    {{ $totals['calories'] }} <span class="text-sm font-semibold text-brand-cyan">/ {{ $calTarget }} kcal</span>
                </span>
            </div>
            <div class="w-12 h-12 rounded-full bg-slate-950 flex items-center justify-center border border-slate-800 shadow-inner">
                <span class="text-xs font-black text-brand-cyan font-mono">{{ $pctCal }}%</span>
            </div>
        </div>

        <!-- Global Calorie Progress Bar -->
        <div class="space-y-1">
            <div class="w-full bg-slate-950 rounded-full h-2.5 overflow-hidden border border-slate-800/50">
                <div class="bg-gradient-to-r from-brand-cyan to-cyan-500 h-full rounded-full transition-all duration-1000 shadow-[0_0_8px_rgba(6,182,212,0.3)]" style="width: {{ $pctCal }}%"></div>
            </div>
        </div>

        <!-- Individual Macros Progress bars -->
        <div class="grid grid-cols-3 gap-4 pt-2">
            <!-- Proteína -->
            <div class="space-y-1.5">
                <div class="flex justify-between items-baseline">
                    <span class="text-[10px] font-bold text-slate-400">Proteína</span>
                    <span class="text-[10px] font-bold text-slate-200">{{ $totals['protein'] }}g/{{ $pTarget }}g</span>
                </div>
                <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-red-400 h-full rounded-full" style="width: {{ $pctP }}%"></div>
                </div>
            </div>

            <!-- Carbohidratos -->
            <div class="space-y-1.5">
                <div class="flex justify-between items-baseline">
                    <span class="text-[10px] font-bold text-slate-400">Carbos</span>
                    <span class="text-[10px] font-bold text-slate-200">{{ $totals['carbs'] }}g/{{ $cTarget }}g</span>
                </div>
                <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-amber-400 h-full rounded-full" style="width: {{ $pctC }}%"></div>
                </div>
            </div>

            <!-- Grasas -->
            <div class="space-y-1.5">
                <div class="flex justify-between items-baseline">
                    <span class="text-[10px] font-bold text-slate-400">Grasas</span>
                    <span class="text-[10px] font-bold text-slate-200">{{ $totals['fat'] }}g/{{ $fTarget }}g</span>
                </div>
                <div class="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-400 h-full rounded-full" style="width: {{ $pctF }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex justify-center">
        <a href="{{ route('meals.create') }}" 
           class="w-full bg-gradient-to-r from-brand-cyan to-cyan-500 hover:from-cyan-400 hover:to-brand-cyan text-slate-950 font-black py-4 px-8 rounded-2xl shadow-xl transition-all duration-300 active:scale-95 text-xs tracking-wider uppercase text-center glow-cyan">
            Registrar Nueva Comida (IA / Manual) 🤖🍽️
        </a>
    </div>

    <!-- Today's Logged Meals -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-brand-cyan animate-pulse"></span>
            Comidas Registradas
        </h3>

        <div class="space-y-3 max-h-96 overflow-y-auto no-scrollbar">
            @if($meals->isEmpty())
                <p class="text-xs text-slate-500 text-center py-6 font-medium">No has registrado ninguna comida todavía. ¡Empieza escribiendo lo que comiste!</p>
            @else
                @foreach($meals as $meal)
                    <div x-data="{ expanded: false }" class="bg-slate-950/40 border border-slate-800/40 rounded-2xl overflow-hidden transition-all duration-300">
                        <div @click="expanded = !expanded" class="flex items-center justify-between p-4 cursor-pointer hover:bg-slate-950/60 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-brand-cyan/10 border border-brand-cyan/20 flex items-center justify-center text-brand-cyan">
                                    <span class="text-base">🥗</span>
                                </div>
                                <div class="max-w-[180px]">
                                    <span class="text-sm font-black text-slate-200 block truncate">
                                        {{ $meal->description }}
                                    </span>
                                    <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                        {{ \Carbon\Carbon::parse($meal->eaten_at)->format('H:i') }} • Hambre: {{ ucfirst($meal->hunger_level) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <div class="text-right">
                                    <span class="text-sm font-black text-slate-200 block">
                                        {{ $meal->macros['kcal'] ?? 0 }} <span class="text-[10px] font-bold text-slate-400">kcal</span>
                                    </span>
                                    <p class="text-[9px] text-slate-500 font-semibold tracking-wider">
                                        P:{{ $meal->macros['P'] ?? 0 }}g • C:{{ $meal->macros['C'] ?? 0 }}g • G:{{ $meal->macros['G'] ?? 0 }}g
                                    </p>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Expanded details showing ingredients -->
                        <div x-show="expanded" x-cloak x-collapse class="border-t border-slate-900/60 bg-slate-950/20 px-4 py-3 space-y-2">
                            <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Alimentos e Ingredientes</h4>
                            <div class="space-y-1.5">
                                @forelse($meal->items as $item)
                                    <div class="flex items-center justify-between text-xs py-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-brand-cyan/40"></span>
                                            <span class="font-bold text-slate-350 capitalize">{{ $item->food->name }}</span>
                                            <span class="text-[10px] text-slate-500 font-bold">({{ round($item->grams) }}g)</span>
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-350">
                                            P:{{ round($item->calculated_protein) }}g • C:{{ round($item->calculated_carbs) }}g • G:{{ round($item->calculated_fats) }}g • {{ $item->calculated_kcal }} kcal
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-[10px] text-slate-600 font-semibold italic">No se detallaron alimentos individuales.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
