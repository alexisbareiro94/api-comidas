@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ showLoadingModal: false, calculateWithIa: {{ old('calculate_macros_with_ia', 'false') ? 'true' : 'false' }} }">
    <!-- Header -->
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <span class="text-xs font-semibold tracking-wider text-brand-cyan uppercase bg-brand-cyan/10 px-2.5 py-1 rounded-full">
                Configuración
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Perfil Deportivo
        </h2>
        <p class="text-xs text-slate-400">
            Ajusta tus parámetros físicos y objetivos de entrenamiento
        </p>
    </div>

    <!-- Main Configuration Form -->
    <form action="{{ route('profile.config.update') }}" method="POST" @submit="showLoadingModal = true" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Physical Metrics Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
            <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
                <span class="w-1.5 h-3 rounded-full bg-brand-cyan"></span>
                Métricas Físicas
            </h3>

            <div class="grid grid-cols-2 gap-4">
                <!-- Weight -->
                <div class="space-y-1.5">
                    <label for="weight_kg" class="text-xs font-semibold text-slate-300">Peso (kg)</label>
                    <input type="number" step="0.1" name="weight_kg" id="weight_kg"
                           value="{{ old('weight_kg', $user->weight_kg) }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                           placeholder="75.0">
                </div>

                <!-- Height -->
                <div class="space-y-1.5">
                    <label for="height_cm" class="text-xs font-semibold text-slate-300">Altura (cm)</label>
                    <input type="number" step="0.1" name="height_cm" id="height_cm"
                           value="{{ old('height_cm', $user->height_cm) }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                           placeholder="175.0">
                </div>

                <!-- Age -->
                <div class="space-y-1.5">
                    <label for="age" class="text-xs font-semibold text-slate-300">Edad</label>
                    <input type="number" name="age" id="age"
                           value="{{ old('age', $user->age) }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                           placeholder="28">
                </div>

                <!-- Gender -->
                <div class="space-y-1.5">
                    <label for="gender" class="text-xs font-semibold text-slate-300">Sexo</label>
                    <select name="gender" id="gender"
                            class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors">
                        <option value="male" {{ old('gender', $user->gender) === 'male' ? 'selected' : '' }}>Masculino</option>
                        <option value="female" {{ old('gender', $user->gender) === 'female' ? 'selected' : '' }}>Femenino</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Goals & Targets Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
            <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
                <span class="w-1.5 h-3 rounded-full bg-brand-purple"></span>
                Objetivos y Macronutrientes
            </h3>

            <!-- Target Objective Dropdown -->
            <div class="space-y-1.5">
                <label for="target" class="text-xs font-semibold text-slate-300">Objetivo Deportivo</label>
                <select name="target" id="target"
                        class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors">
                    <option value="maintenance" {{ old('target', $user->target) === 'maintenance' ? 'selected' : '' }}>Mantener peso / Acondicionamiento</option>
                    <option value="muscle_gain" {{ old('target', $user->target) === 'muscle_gain' ? 'selected' : '' }}>Ganar masa muscular (Volumen)</option>
                    <option value="fat_loss" {{ old('target', $user->target) === 'fat_loss' ? 'selected' : '' }}>Pérdida de grasa (Definición)</option>
                </select>
            </div>

            <!-- IA Calculations Switch -->
            <div class="flex items-center justify-between bg-slate-950/40 p-4 rounded-2xl border border-slate-800/40">
                <div class="space-y-0.5">
                    <h4 class="text-xs font-bold text-slate-200">Cálculo Inteligente de Macros</h4>
                    <p class="text-[10px] text-slate-400">Usar IA (Gemini/DeepSeek) para calcular objetivos ideales</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox" name="calculate_macros_with_ia" value="1"
                           x-model="calculateWithIa"
                           class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-300 after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-purple"></div>
                </label>
            </div>

            <!-- Nutrient Targets Inputs (Collapses if IA checked) -->
            <div x-show="!calculateWithIa" x-transition class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <!-- Calories -->
                    <div class="space-y-1.5">
                        <label for="daily_calorie_target" class="text-xs font-semibold text-slate-300">Calorías Diarias</label>
                        <input type="number" name="daily_calorie_target" id="daily_calorie_target"
                               value="{{ old('daily_calorie_target', $user->daily_calorie_target) }}"
                               class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                               placeholder="2400">
                    </div>

                    <!-- Protein -->
                    <div class="space-y-1.5">
                        <label for="protein_target" class="text-xs font-semibold text-slate-300">Proteína (g)</label>
                        <input type="number" name="protein_target" id="protein_target"
                               value="{{ old('protein_target', $user->protein_target) }}"
                               class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                               placeholder="150">
                    </div>

                    <!-- Carbs -->
                    <div class="space-y-1.5">
                        <label for="carbs_target" class="text-xs font-semibold text-slate-300">Carbohidratos (g)</label>
                        <input type="number" name="carbs_target" id="carbs_target"
                               value="{{ old('carbs_target', $user->carbs_target) }}"
                               class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                               placeholder="280">
                    </div>

                    <!-- Fats -->
                    <div class="space-y-1.5">
                        <label for="fats_target" class="text-xs font-semibold text-slate-300">Grasas (g)</label>
                        <input type="number" name="fats_target" id="fats_target"
                               value="{{ old('fats_target', $user->fats_target) }}"
                               class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors"
                               placeholder="75">
                    </div>
                </div>
            </div>
        </div>

        <!-- Preferences & Supplements Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-6"
             x-data="{
                 newSupplement: '',
                 supplements: {{ json_encode(old('regular_supplements', $user->regular_supplements ?? [])) }},
                 addSupplement() {
                     let val = this.newSupplement.trim();
                     if (val && !this.supplements.includes(val)) {
                         this.supplements.push(val);
                     }
                     this.newSupplement = '';
                 },
                 removeSupplement(index) {
                     this.supplements.splice(index, 1);
                 },

                 newAllergy: '',
                 allergiesList: {{ json_encode(old('allergies', $allergies ?? [])) }},
                 addAllergy() {
                     let val = this.newAllergy.trim().toLowerCase();
                     if (val && !this.allergiesList.includes(val)) {
                         this.allergiesList.push(val);
                     }
                     this.newAllergy = '';
                 },
                 removeAllergy(index) {
                     this.allergiesList.splice(index, 1);
                 },

                 newDisliked: '',
                 dislikedList: {{ json_encode(old('disliked_foods', $dislikedFoods ?? [])) }},
                 addDisliked() {
                     let val = this.newDisliked.trim().toLowerCase();
                     if (val && !this.dislikedList.includes(val)) {
                         this.dislikedList.push(val);
                     }
                     this.newDisliked = '';
                 },
                 removeDisliked(index) {
                     this.dislikedList.splice(index, 1);
                 }
             }">
            <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
                <span class="w-1.5 h-3 rounded-full bg-brand-purple"></span>
                Preferencias y Suplementación
            </h3>

            <!-- Regular Supplements -->
            <div class="space-y-2">
                <label class="text-xs font-semibold text-slate-300 flex justify-between items-center">
                    <span>Suplementación Regular</span>
                    <span class="text-[10px] text-slate-500">Ej. Creatina, Proteína de Suero</span>
                </label>
                <div class="flex gap-2">
                    <input type="text" x-model="newSupplement" @keydown.enter.prevent="addSupplement()" @keydown.comma.prevent="addSupplement()"
                           class="flex-1 bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-purple transition-colors"
                           placeholder="Escribe un suplemento y presiona Enter o coma">
                    <button type="button" @click="addSupplement()"
                            class="bg-brand-purple/20 hover:bg-brand-purple/30 text-brand-purple font-semibold px-4 rounded-xl text-sm transition-colors cursor-pointer">
                        Agregar
                    </button>
                </div>
                <!-- Hidden inputs for submission -->
                <template x-for="(item, index) in supplements" :key="'supp-' + index">
                    <input type="hidden" name="regular_supplements[]" :value="item">
                </template>
                <!-- Chips container -->
                <div class="flex flex-wrap gap-1.5 pt-1">
                    <template x-for="(item, index) in supplements" :key="'supp-chip-' + index">
                        <span class="inline-flex items-center gap-1.5 bg-slate-950/60 text-slate-200 border border-slate-800 text-xs px-3 py-1.5 rounded-xl">
                            <span x-text="item"></span>
                            <button type="button" @click="removeSupplement(index)" class="text-slate-500 hover:text-rose-400 font-bold transition-colors cursor-pointer">
                                &times;
                            </button>
                        </span>
                    </template>
                    <template x-if="supplements.length === 0">
                        <span class="text-[10px] text-slate-500 italic">Ningún suplemento registrado</span>
                    </template>
                </div>
            </div>

            <!-- Allergies -->
            <div class="space-y-2">
                <label class="text-xs font-semibold text-slate-300 flex justify-between items-center">
                    <span>Alergias Alimentarias</span>
                    <span class="text-[10px] text-slate-500">Ej. Maní, Lactosa, Mariscos</span>
                </label>
                <div class="flex gap-2">
                    <input type="text" x-model="newAllergy" @keydown.enter.prevent="addAllergy()" @keydown.comma.prevent="addAllergy()"
                           class="flex-1 bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-purple transition-colors"
                           placeholder="Escribe una alergia y presiona Enter o coma">
                    <button type="button" @click="addAllergy()"
                            class="bg-brand-purple/20 hover:bg-brand-purple/30 text-brand-purple font-semibold px-4 rounded-xl text-sm transition-colors cursor-pointer">
                        Agregar
                    </button>
                </div>
                <!-- Hidden inputs for submission -->
                <template x-for="(item, index) in allergiesList" :key="'allergy-' + index">
                    <input type="hidden" name="allergies[]" :value="item">
                </template>
                <!-- Chips container -->
                <div class="flex flex-wrap gap-1.5 pt-1">
                    <template x-for="(item, index) in allergiesList" :key="'allergy-chip-' + index">
                        <span class="inline-flex items-center gap-1.5 bg-slate-950/60 text-slate-200 border border-slate-800 text-xs px-3 py-1.5 rounded-xl">
                            <span x-text="item"></span>
                            <button type="button" @click="removeAllergy(index)" class="text-slate-500 hover:text-rose-400 font-bold transition-colors cursor-pointer">
                                &times;
                            </button>
                        </span>
                    </template>
                    <template x-if="allergiesList.length === 0">
                        <span class="text-[10px] text-slate-500 italic">Ninguna alergia registrada</span>
                    </template>
                </div>
            </div>

            <!-- Disliked Foods -->
            <div class="space-y-2">
                <label class="text-xs font-semibold text-slate-300 flex justify-between items-center">
                    <span>Alimentos a Evitar / Comidas No Deseadas</span>
                    <span class="text-[10px] text-slate-500">Ej. Cebolla, Hígado, Berenjena</span>
                </label>
                <div class="flex gap-2">
                    <input type="text" x-model="newDisliked" @keydown.enter.prevent="addDisliked()" @keydown.comma.prevent="addDisliked()"
                           class="flex-1 bg-slate-950/80 border border-slate-800/60 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-brand-purple transition-colors"
                           placeholder="Escribe un alimento y presiona Enter o coma">
                    <button type="button" @click="addDisliked()"
                            class="bg-brand-purple/20 hover:bg-brand-purple/30 text-brand-purple font-semibold px-4 rounded-xl text-sm transition-colors cursor-pointer">
                        Agregar
                    </button>
                </div>
                <!-- Hidden inputs for submission -->
                <template x-for="(item, index) in dislikedList" :key="'disliked-' + index">
                    <input type="hidden" name="disliked_foods[]" :value="item">
                </template>
                <!-- Chips container -->
                <div class="flex flex-wrap gap-1.5 pt-1">
                    <template x-for="(item, index) in dislikedList" :key="'disliked-chip-' + index">
                        <span class="inline-flex items-center gap-1.5 bg-slate-950/60 text-slate-200 border border-slate-800 text-xs px-3 py-1.5 rounded-xl">
                            <span x-text="item"></span>
                            <button type="button" @click="removeDisliked(index)" class="text-slate-500 hover:text-rose-400 font-bold transition-colors cursor-pointer">
                                &times;
                            </button>
                        </span>
                    </template>
                    <template x-if="dislikedList.length === 0">
                        <span class="text-[10px] text-slate-500 italic">Ningún alimento a evitar registrado</span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Schedule & Routine Card -->
        <div class="bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-6 shadow-md space-y-4">
            <h3 class="text-sm font-bold tracking-wider uppercase text-slate-300 flex items-center gap-2">
                <span class="w-1.5 h-3 rounded-full bg-brand-neon"></span>
                Horarios y Entrenamientos
            </h3>

            <!-- Training Days Checkboxes -->
            <div class="space-y-2">
                <span class="text-xs font-semibold text-slate-300">Días de Entrenamiento Activos</span>
                <div class="grid grid-cols-3 gap-2.5">
                    @php
                        $days = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                        $userDays = is_array($user->training_days) ? $user->training_days : [];
                    @endphp
                    @foreach($days as $day)
                        <label class="flex items-center gap-2 bg-slate-950/50 p-2.5 border border-slate-800/60 rounded-xl cursor-pointer select-none">
                            <input type="checkbox" name="training_days[]" value="{{ strtolower($day) }}"
                                   {{ in_array(strtolower($day), array_map('strtolower', $userDays)) ? 'checked' : '' }}
                                   class="rounded text-brand-neon border-slate-800 bg-slate-950 focus:ring-0">
                            <span class="text-xs text-slate-300">{{ $day }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <!-- Training Time -->
                <div class="space-y-1.5">
                    <label for="preferred_training_time" class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Hora Entrenamiento</label>
                    <input type="time" name="preferred_training_time" id="preferred_training_time"
                           value="{{ old('preferred_training_time', $user->preferred_training_time ?? '08:00') }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-2.5 py-2 text-xs text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors">
                </div>

                <!-- Sleep Time -->
                <div class="space-y-1.5">
                    <label for="sleep_time" class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Hora Acostarse</label>
                    <input type="time" name="sleep_time" id="sleep_time"
                           value="{{ old('sleep_time', $user->sleep_time ?? '23:00') }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-2.5 py-2 text-xs text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors">
                </div>

                <!-- Wake Time -->
                <div class="space-y-1.5">
                    <label for="wake_time" class="text-[10px] font-bold tracking-wider uppercase text-slate-400">Hora Levantarse</label>
                    <input type="time" name="wake_time" id="wake_time"
                           value="{{ old('wake_time', $user->wake_time ?? '07:00') }}"
                           class="w-full bg-slate-950/80 border border-slate-800/60 rounded-xl px-2.5 py-2 text-xs text-slate-100 focus:outline-none focus:border-brand-cyan transition-colors">
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit"
                class="w-full bg-gradient-to-r from-brand-cyan via-brand-neon to-brand-cyan text-slate-950 font-bold py-3.5 px-6 rounded-3xl transition-transform active:scale-95 shadow-xl glow-neon flex items-center justify-center gap-2 hover:opacity-90">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
            </svg>
            Guardar Configuración
        </button>
    </form>

    <!-- Loading Modal -->
    <div x-show="showLoadingModal" x-cloak
         class="fixed inset-0 flex flex-col items-center justify-center gap-4 z-50 transition-all duration-300"
         style="background-color: rgba(2, 6, 23, 0.762); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
        <!-- SVG Spinner -->
        <svg class="animate-spin h-10 w-10 text-brand-cyan" style="color: #00F0FF;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <div class="text-center space-y-1 px-4">
            <h4 class="text-sm font-bold text-slate-200">Configurando perfil...</h4>
            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider leading-relaxed"
               x-text="calculateWithIa ? 'Optimizando tus macros ideales mediante Inteligencia Artificial 🤖⚡' : 'Guardando tus parámetros físicos y preferencias de entrenamiento'"></p>
        </div>
    </div>
</div>
@endsection
