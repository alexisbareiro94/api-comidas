@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'ia', recipeId: '', recipeQty: 1.0, showLoader: false, loaderTitle: 'Analizando Alimentos...', loaderSubtitle: 'Nuestro Asistente de IA está calculando porciones y macronutrientes' }">
    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('meals.index') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-brand-cyan uppercase bg-brand-cyan/10 px-2.5 py-1 rounded-full">
                Registrar Comida
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            ¿Qué has comido?
        </h2>
        <p class="text-xs text-slate-400">
            Usa el parseador por Inteligencia Artificial o selecciona tus recetas guardadas
        </p>
    </div>

    <!-- Mode Selector Tabs -->
    <div class="flex bg-slate-950 p-1 rounded-2xl border border-slate-900">
        <button @click="activeTab = 'ia'"
                :class="activeTab === 'ia' ? 'bg-slate-900 text-brand-cyan shadow-md' : 'text-slate-500 hover:text-slate-300'"
                class="flex-1 py-2.5 rounded-xl text-xs font-bold transition-all duration-300">
            🤖 Parsear por IA
        </button>
        <button @click="activeTab = 'recipes'"
                :class="activeTab === 'recipes' ? 'bg-slate-900 text-brand-cyan shadow-md' : 'text-slate-500 hover:text-slate-300'"
                class="flex-1 py-2.5 rounded-xl text-xs font-bold transition-all duration-300">
            📖 Recetas Compuestas
        </button>
    </div>

    <!-- tab 1: AI PARSER FORM -->
    <div x-show="activeTab === 'ia'" class="space-y-6">
        @if(!$parsedMeal)
            <!-- RAW TEXT INPUT -->
            <form action="{{ route('meals.create') }}" method="GET" @submit="loaderTitle = 'Analizando Alimentos...'; loaderSubtitle = 'Nuestro Asistente de IA está calculando porciones y macronutrientes'; showLoader = true" class="space-y-5">
                <input type="hidden" name="preview" value="1">

                <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Describe tu comida en lenguaje natural</label>
                        <textarea name="raw_description" rows="4" required
                                  placeholder="Ej: Desayuné 3 huevos revueltos con una cucharadita de manteca, una tostada de pan integral y café negro."
                                  class="w-full bg-slate-950 border border-slate-850 rounded-2xl p-4 text-xs text-slate-200 placeholder-slate-650 focus:outline-none focus:border-brand-cyan/40 leading-relaxed min-h-[120px]">{{ $rawDescription }}</textarea>
                    </div>

                    <!-- Hunger Level -->
                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Nivel de Hambre previo</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(['baja' => '😌 Ligera', 'media' => '😋 Moderada', 'alta' => '🦁 Extrema'] as $level => $label)
                                <label class="flex flex-col items-center justify-center p-3 bg-slate-950/60 border border-slate-800 rounded-xl cursor-pointer hover:border-brand-cyan/30 transition-all select-none">
                                    <input type="radio" name="hunger_level" value="{{ $level }}" {{ $level === 'media' ? 'checked' : '' }} class="sr-only peer">
                                    <span class="text-xs font-bold text-slate-450 peer-checked:text-brand-cyan">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-brand-cyan to-cyan-500 hover:from-cyan-400 hover:to-brand-cyan text-slate-950 font-black py-4 px-8 rounded-2xl shadow-xl transition-all duration-300 active:scale-95 text-xs tracking-wider uppercase text-center glow-cyan">
                    Analizar Comida con IA 🤖⚡
                </button>
            </form>
        @else
            <!-- INTERMEDIATE CONFIRMATION / PREVIEW SCREEN -->
            <div class="bg-slate-900 backdrop-blur-md border border-brand-cyan/30 rounded-3xl p-6 shadow-md space-y-6 relative overflow-hidden">
                <div class="absolute -right-10 -top-10 w-32 h-32 bg-brand-cyan/5 rounded-full blur-2xl"></div>

                <div class="flex items-center gap-3 pb-3 border-b border-slate-850/60">
                    <div class="w-10 h-10 rounded-2xl bg-brand-cyan/15 flex items-center justify-center text-brand-cyan">
                        <span class="text-lg">🤖</span>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-200">Vista Previa de Alimentos</h3>
                        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">Identificado por nuestro motor de IA</p>
                    </div>
                </div>

                <!-- Original text quote -->
                <div class="bg-slate-950/60 border border-slate-900 rounded-2xl p-4">
                    <span class="text-[9px] font-bold text-slate-500 uppercase block mb-1">Descripción Original</span>
                    <p class="text-xs text-slate-400 italic">"{{ $rawDescription }}"</p>
                </div>

                <!-- Estimated Macros Summary -->
                <div class="bg-slate-950/40 border border-slate-850 p-4 rounded-2xl space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-black text-slate-200">Energía Estimada</span>
                        <span class="text-base font-black text-brand-cyan">{{ $parsedMeal['total_macros']['kcal'] ?? 0 }} kcal</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center pt-1">
                        <div class="bg-slate-950/80 p-2.5 rounded-xl border border-slate-900">
                            <span class="text-[9px] font-black text-slate-500 uppercase block">Proteína</span>
                            <span class="text-sm font-black text-slate-200">{{ $parsedMeal['total_macros']['protein'] ?? 0 }}g</span>
                        </div>
                        <div class="bg-slate-950/80 p-2.5 rounded-xl border border-slate-900">
                            <span class="text-[9px] font-black text-slate-500 uppercase block">Carbos</span>
                            <span class="text-sm font-black text-slate-200">{{ $parsedMeal['total_macros']['carbs'] ?? 0 }}g</span>
                        </div>
                        <div class="bg-slate-950/80 p-2.5 rounded-xl border border-slate-900">
                            <span class="text-[9px] font-black text-slate-500 uppercase block">Grasas</span>
                            <span class="text-sm font-black text-slate-200">{{ $parsedMeal['total_macros']['fat'] ?? 0 }}g</span>
                        </div>
                    </div>
                </div>

                <!-- Detailed items list -->
                <div class="space-y-2">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Alimentos Detectados</span>
                    <div class="space-y-2 max-h-48 overflow-y-auto no-scrollbar">
                        @forelse($parsedMeal['items'] ?? [] as $item)
                            <div class="flex items-center justify-between bg-slate-950/40 border border-slate-800/40 p-3 rounded-xl text-xs">
                                <div>
                                    <span class="font-bold text-slate-250 capitalize block">{{ $item['name'] }}</span>
                                    <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Porción: {{ $item['quantity'] }} unidad(es) • {{ $item['grams'] }}g</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-black text-slate-250 block">{{ $item['kcal'] }} kcal</span>
                                    <span class="text-[9px] text-slate-500 font-semibold">P:{{ $item['protein'] }}g • C:{{ $item['carbs'] }}g • G:{{ $item['fat'] }}g</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 text-center py-2 font-medium">No se identificaron ingredientes individuales.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Confirmation form -->
                <form action="{{ route('meals.store') }}" method="POST" @submit="loaderTitle = 'Guardando Comida...'; loaderSubtitle = 'Registrando macros y calorías en tu diario de hoy'; showLoader = true" class="pt-2">
                    @csrf
                    <input type="hidden" name="raw_description" value="{{ $rawDescription }}">
                    <input type="hidden" name="hunger_level" value="{{ request()->input('hunger_level', 'media') }}">
                    <input type="hidden" name="eaten_at" value="{{ now()->toDateTimeString() }}">

                    <div class="flex gap-3">
                        <a href="{{ route('meals.create') }}"
                           class="flex-1 bg-slate-950 border border-slate-850 hover:bg-slate-900 text-slate-400 font-black py-3.5 px-4 rounded-xl text-xs tracking-wider uppercase text-center active:scale-95 transition-all">
                            Modificar Texto
                        </a>
                        <button type="submit"
                                class="flex-1 bg-gradient-to-r from-brand-cyan to-cyan-500 hover:from-cyan-400 hover:to-brand-cyan text-slate-950 font-black py-3.5 px-4 rounded-xl text-xs tracking-wider uppercase text-center shadow-md shadow-brand-cyan/20 active:scale-95 transition-all">
                            Confirmar y Guardar 💾
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <!-- tab 2: COMPOSITE RECIPES FORM -->
    <div x-show="activeTab === 'recipes'" x-cloak class="space-y-6">
        <form action="{{ route('meals.store') }}" method="POST" @submit="loaderTitle = 'Guardando Comida...'; loaderSubtitle = 'Deduciendo ingredientes de la alacena y registrando macros'; showLoader = true" class="space-y-5">
            @csrf

            <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
                <!-- Select Recipe -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Selecciona la Receta</label>
                    <select name="recipe_id" x-model="recipeId" required
                            class="w-full bg-slate-950 border border-slate-850 rounded-xl px-4 py-3 text-sm text-slate-300 focus:outline-none focus:border-brand-cyan/40">
                        <option value="">-- Elige una receta compuestas --</option>
                        @foreach($recipes as $recipe)
                            <option value="{{ $recipe->id }}">{{ $recipe->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Recipe Quantity Scale Factor -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Cantidad o Factor de Escala (Porciones)</label>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="recipeQty = Math.max(0.1, parseFloat((recipeQty - 0.25).toFixed(2)))"
                                class="w-10 h-10 bg-slate-950 rounded-xl border border-slate-850 flex items-center justify-center font-bold text-slate-200 text-sm hover:bg-slate-900 select-none">-</button>
                        <input type="number" name="recipe_quantity" step="0.05" min="0.1" x-model.number="recipeQty"
                               class="flex-1 bg-slate-950 border border-slate-850 rounded-xl py-3 text-center text-sm font-black text-slate-200 focus:outline-none focus:border-brand-cyan/40">
                        <button type="button" @click="recipeQty = parseFloat((recipeQty + 0.25).toFixed(2))"
                                class="w-10 h-10 bg-slate-950 rounded-xl border border-slate-850 flex items-center justify-center font-bold text-slate-200 text-sm hover:bg-slate-900 select-none">+</button>
                    </div>
                </div>

                <!-- Hunger Level -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Nivel de Hambre previo</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['baja' => '😌 Ligera', 'media' => '😋 Moderada', 'alta' => '🦁 Extrema'] as $level => $label)
                            <label class="flex flex-col items-center justify-center p-3 bg-slate-950/60 border border-slate-800 rounded-xl cursor-pointer hover:border-brand-cyan/30 transition-all select-none">
                                <input type="radio" name="hunger_level" value="{{ $level }}" {{ $level === 'media' ? 'checked' : '' }} class="sr-only peer">
                                <span class="text-xs font-bold text-slate-450 peer-checked:text-brand-cyan">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <button type="submit" :disabled="!recipeId"
                    class="w-full bg-gradient-to-r from-brand-cyan to-cyan-500 hover:from-cyan-400 hover:to-brand-cyan disabled:opacity-40 disabled:pointer-events-none text-slate-950 font-black py-4 px-8 rounded-2xl shadow-xl transition-all duration-300 active:scale-95 text-xs tracking-wider uppercase text-center glow-cyan">
                Registrar Porción de Receta 🍽️💾
            </button>
        </form>
    </div>

    <!-- Micro-animation spinner for loading IA / Saving -->
    <div x-show="showLoader" x-cloak 
         class="fixed inset-0 flex flex-col items-center justify-center gap-4 z-50 transition-all duration-300"
         style="background-color: rgba(2, 6, 23, 0.93); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
        <!-- SVG Spinner -->
        <svg class="animate-spin h-10 w-10 text-brand-cyan" style="color: #00F0FF;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <div class="text-center space-y-1 px-4">
            <h4 class="text-sm font-bold text-slate-200" x-text="loaderTitle">Analizando Alimentos...</h4>
            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider leading-relaxed" x-text="loaderSubtitle">Nuestro Asistente de IA está calculando porciones y macronutrientes</p>
        </div>
    </div>
</div>
@endsection
