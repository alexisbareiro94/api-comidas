@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    showAddForm: false, 
    editingItemId: null,
    editingName: '',
    editingGrams: 0,
    editingQty: 0
}">
    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-emerald-400 uppercase bg-emerald-400/10 px-2.5 py-1 rounded-full">
                Alacena Virtual
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Mi Alacena Inteligente
        </h2>
        <p class="text-xs text-slate-400">
            Gestiona tus ingredientes disponibles y cocina recetas al instante
        </p>
    </div>

    <!-- Toggle Add Ingredient Button -->
    <div class="flex justify-between items-center bg-slate-905 border border-slate-900 rounded-2xl p-4">
        <span class="text-xs font-bold text-slate-300">¿Compraste alimentos nuevos?</span>
        <button @click="showAddForm = !showAddForm" 
                class="bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black px-4 py-2 rounded-xl text-[10px] tracking-wide uppercase transition-all">
            <span x-text="showAddForm ? 'Cerrar' : '+ Agregar Alimento'"></span>
        </button>
    </div>

    <!-- Add Ingredient Form -->
    <div x-show="showAddForm" x-collapse x-cloak
         class="bg-slate-900/60 backdrop-blur-md border border-emerald-400/30 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-xs font-black uppercase text-slate-200 tracking-wider">Nuevo Ingrediente</h3>
        <form action="{{ route('pantry.store') }}" method="POST" class="space-y-4">
            @csrf
            
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-slate-400 uppercase">Nombre del Ingrediente</label>
                <input type="text" name="name" required placeholder="Ej: Pechuga de Pollo, Arroz, Huevo"
                       class="w-full bg-slate-950 border border-slate-850 rounded-xl px-4 py-3 text-xs text-slate-200 placeholder-slate-600 focus:outline-none focus:border-emerald-400/40">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 uppercase">Gramos en Stock (opcional)</label>
                    <input type="number" name="grams" min="1" placeholder="Ej: 500"
                           class="w-full bg-slate-950 border border-slate-850 rounded-xl px-4 py-3 text-xs text-slate-200 placeholder-slate-600 focus:outline-none focus:border-emerald-400/40">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 uppercase">Unidades (opcional)</label>
                    <input type="number" step="0.05" name="quantity" min="0.01" placeholder="Ej: 6"
                           class="w-full bg-slate-950 border border-slate-850 rounded-xl px-4 py-3 text-xs text-slate-200 placeholder-slate-600 focus:outline-none focus:border-emerald-400/40">
                </div>
            </div>

            <button type="submit" 
                    class="w-full bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-black py-3 px-4 rounded-xl text-xs uppercase tracking-wider shadow-md shadow-emerald-400/20 active:scale-95 transition-all">
                Guardar en Alacena 🥬
            </button>
        </form>
    </div>

    <!-- Available Ingredients stock -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-emerald-400 animate-pulse"></span>
            Ingredientes en Stock
        </h3>

        <div class="space-y-2 max-h-60 overflow-y-auto no-scrollbar">
            @if($items->isEmpty())
                <p class="text-xs text-slate-500 text-center py-6 font-medium">Tu alacena está vacía. ¡Agrega algunos ingredientes para que la IA sugiera recetas!</p>
            @else
                @foreach($items as $item)
                    <div class="bg-slate-950/40 border border-slate-800/40 p-4 rounded-2xl transition-all duration-300">
                        <!-- Display Row -->
                        <div x-show="editingItemId !== {{ $item->id }}" class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-emerald-400/10 border border-emerald-400/20 flex items-center justify-center text-emerald-400">
                                    <span class="text-sm">🥫</span>
                                </div>
                                <div>
                                    <span class="text-sm font-black text-slate-200 capitalize">
                                        {{ $item->name }}
                                    </span>
                                    <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                        @if($item->grams !== null && $item->grams > 0)
                                            {{ $item->grams }} gramos
                                        @endif
                                        @if($item->grams !== null && $item->grams > 0 && $item->quantity !== null && $item->quantity > 0)
                                            •
                                        @endif
                                        @if($item->quantity !== null && $item->quantity > 0)
                                            {{ $item->quantity }} unidades
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button @click="editingItemId = {{ $item->id }}; editingName = '{{ $item->name }}'; editingGrams = {{ $item->grams ?? 0 }}; editingQty = {{ $item->quantity ?? 0 }}"
                                        class="p-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-slate-400 hover:text-slate-200">
                                    ✏️
                                </button>
                                <form action="{{ route('pantry.destroy', $item->id) }}" method="POST" onsubmit="return confirm('¿Eliminar ingrediente?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-red-400 hover:text-red-300">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Alpine Inline Edit Form -->
                        <div x-show="editingItemId === {{ $item->id }}" x-cloak>
                            <form action="{{ route('pantry.update', $item->id) }}" method="POST" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" x-model="editingName">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-[9px] font-bold text-slate-500 uppercase">Gramos</label>
                                        <input type="number" name="grams" x-model.number="editingGrams" class="w-full bg-slate-950 border border-slate-850 rounded-lg px-2 py-1.5 text-xs text-slate-200">
                                    </div>
                                    <div>
                                        <label class="text-[9px] font-bold text-slate-500 uppercase">Unidades</label>
                                        <input type="number" step="0.05" name="quantity" x-model.number="editingQty" class="w-full bg-slate-950 border border-slate-850 rounded-lg px-2 py-1.5 text-xs text-slate-200">
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" @click="editingItemId = null" class="flex-1 bg-slate-900 border border-slate-800 text-slate-400 py-1.5 rounded-lg text-[10px] font-bold">Cancelar</button>
                                    <button type="submit" class="flex-1 bg-emerald-400 text-slate-950 py-1.5 rounded-lg text-[10px] font-black uppercase">Guardar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <!-- Suggested Cookable Recipes -->
    <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
            <span class="w-1.5 h-3 rounded-full bg-emerald-400 animate-pulse"></span>
            Recetas Cocinables Ahora 🍳
        </h3>

        <div class="space-y-4 max-h-[36rem] overflow-y-auto no-scrollbar">
            @if(empty($recipeSuggestions))
                <p class="text-xs text-slate-500 text-center py-6 font-medium">No se encontraron recetas cocinables con tu stock actual de ingredientes. ¡Agrega más alimentos arriba!</p>
            @else
                @foreach($recipeSuggestions as $recipeIdx => $rec)
                    <div x-data="{ expanded: false }" class="bg-slate-950/40 border border-slate-850/60 rounded-2xl overflow-hidden transition-all duration-300">
                        <div @click="expanded = !expanded" class="flex items-center justify-between p-4 cursor-pointer hover:bg-slate-950/60 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-emerald-400/10 border border-emerald-400/20 flex items-center justify-center text-emerald-400">
                                    <span class="text-base">🍳</span>
                                </div>
                                <div class="max-w-[180px]">
                                    <span class="text-sm font-black text-slate-200 block truncate">
                                        {{ $rec['nombre'] }}
                                    </span>
                                    <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                        Macros: {{ $rec['macros_estimados']['kcal'] ?? 0 }} kcal
                                    </p>
                                </div>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>

                        <!-- Expanded recipe details -->
                        <div x-show="expanded" x-cloak x-collapse class="border-t border-slate-900/60 bg-slate-950/20 p-4 space-y-4">
                            <!-- Macro breakdown chips -->
                            <div class="grid grid-cols-4 gap-2 text-center text-xs">
                                <div class="bg-slate-950/80 p-2 rounded-xl border border-slate-900">
                                    <span class="text-[8px] font-bold text-slate-500 uppercase block">Kcal</span>
                                    <span class="font-black text-emerald-400">{{ $rec['macros_estimados']['kcal'] }}</span>
                                </div>
                                <div class="bg-slate-950/80 p-2 rounded-xl border border-slate-900">
                                    <span class="text-[8px] font-bold text-slate-500 uppercase block">Prot</span>
                                    <span class="font-black text-slate-200">{{ $rec['macros_estimados']['P'] }}g</span>
                                </div>
                                <div class="bg-slate-950/80 p-2 rounded-xl border border-slate-900">
                                    <span class="text-[8px] font-bold text-slate-500 uppercase block">Carbs</span>
                                    <span class="font-black text-slate-200">{{ $rec['macros_estimados']['C'] }}g</span>
                                </div>
                                <div class="bg-slate-950/80 p-2 rounded-xl border border-slate-900">
                                    <span class="text-[8px] font-bold text-slate-500 uppercase block">Grasas</span>
                                    <span class="font-black text-slate-200">{{ $rec['macros_estimados']['G'] }}g</span>
                                </div>
                            </div>

                            <!-- Ingredients mapping -->
                            <div class="space-y-1.5">
                                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Ingredientes Utilizados de Alacena</h4>
                                <div class="space-y-1">
                                    @foreach($rec['ingredientes_alacena_usados'] as $ing)
                                        <div class="flex justify-between items-center text-xs font-semibold text-slate-350">
                                            <span class="capitalize">• {{ $ing['nombre'] }}</span>
                                            <span class="text-[10px] text-slate-500">
                                                @if(isset($ing['gramos'])) {{ $ing['gramos'] }}g @endif
                                                @if(isset($ing['gramos']) && isset($ing['cantidad'])) / @endif
                                                @if(isset($ing['cantidad'])) {{ $ing['cantidad'] }} ud @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Additional ingredients mapping -->
                            @if(!empty($rec['ingredientes_adicionales_necesarios']))
                                <div class="space-y-1.5">
                                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-sans">Condimentos / Adicionales necesarios</h4>
                                    <p class="text-xs text-slate-500 font-semibold capitalize leading-relaxed">
                                        {{ implode(', ', $rec['ingredientes_adicionales_necesarios']) }}
                                    </p>
                                </div>
                            @endif

                            <!-- Step-by-step cooking instructions -->
                            <div class="space-y-2">
                                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Instrucciones de Preparación</h4>
                                <div class="space-y-1.5 text-xs text-slate-350 font-medium leading-relaxed">
                                    @foreach($rec['instrucciones'] as $stepIdx => $inst)
                                        <p><span class="text-emerald-400 font-black mr-1">{{ $stepIdx + 1 }}.</span> {{ $inst }}</p>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Interactive Buttons: Consume / Save Recipe -->
                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <!-- Save Recipe Form -->
                                <form action="{{ route('pantry.save-recipe') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="nombre_receta" value="{{ $rec['nombre'] }}">
                                    @foreach($rec['ingredientes_alacena_usados'] as $ingIdx => $ing)
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][nombre]" value="{{ $ing['nombre'] }}">
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][gramos]" value="{{ $ing['gramos'] ?? 100 }}">
                                        @if(isset($ing['cantidad']))
                                            <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][cantidad]" value="{{ $ing['cantidad'] }}">
                                        @endif
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][macros_estimados][kcal]" value="{{ round($rec['macros_estimados']['kcal'] / count($rec['ingredientes_alacena_usados'])) }}">
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][macros_estimados][P]" value="{{ round($rec['macros_estimados']['P'] / count($rec['ingredientes_alacena_usados'])) }}">
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][macros_estimados][C]" value="{{ round($rec['macros_estimados']['C'] / count($rec['ingredientes_alacena_usados'])) }}">
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][macros_estimados][G]" value="{{ round($rec['macros_estimados']['G'] / count($rec['ingredientes_alacena_usados'])) }}">
                                    @endforeach
                                    <button type="submit" 
                                            class="w-full bg-slate-950 border border-slate-850 hover:bg-slate-900 text-emerald-400 font-bold py-2.5 px-3 rounded-xl text-[10px] uppercase tracking-wider select-none text-center active:scale-95 transition-all">
                                        Guardar Receta 💾
                                    </button>
                                </form>

                                <!-- Consume Recipe Form -->
                                <form action="{{ route('pantry.consume-recipe') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="nombre_receta" value="{{ $rec['nombre'] }}">
                                    @foreach($rec['ingredientes_alacena_usados'] as $ingIdx => $ing)
                                        <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][nombre]" value="{{ $ing['nombre'] }}">
                                        @if(isset($ing['gramos']))
                                            <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][gramos]" value="{{ $ing['gramos'] }}">
                                        @endif
                                        @if(isset($ing['cantidad']))
                                            <input type="hidden" name="ingredientes_alacena_usados[{{ $ingIdx }}][cantidad]" value="{{ $ing['cantidad'] }}">
                                        @endif
                                    @endforeach
                                    <input type="hidden" name="macros_estimados[kcal]" value="{{ $rec['macros_estimados']['kcal'] }}">
                                    <input type="hidden" name="macros_estimados[P]" value="{{ $rec['macros_estimados']['P'] }}">
                                    <input type="hidden" name="macros_estimados[C]" value="{{ $rec['macros_estimados']['C'] }}">
                                    <input type="hidden" name="macros_estimados[G]" value="{{ $rec['macros_estimados']['G'] }}">
                                    <button type="submit" 
                                            class="w-full bg-emerald-400 hover:bg-emerald-350 text-slate-950 font-black py-2.5 px-3 rounded-xl text-[10px] uppercase tracking-wider select-none text-center shadow-md shadow-emerald-400/10 active:scale-95 transition-all">
                                        Cocinar y Comer 🍽️
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
