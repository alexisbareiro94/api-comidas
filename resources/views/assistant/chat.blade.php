@extends('layouts.app')

@section('content')
<div class="h-[calc(100vh-10rem)] flex flex-col space-y-4" x-data="{
    messages: [
        { sender: 'ai', text: '¡Hola! Soy tu Asistente Deportivo Inteligente. Pregúntame sobre tus macros, entrenamientos de hoy, alacena o pautas de recuperación. ¿En qué te puedo ayudar hoy?' }
    ],
    question: '',
    hunger: 'media',
    isLoading: false,
    csrfToken: '{{ csrf_token() }}',
    sendMessage() {
        if (!this.question.trim() || this.isLoading) return;
        
        const userText = this.question;
        this.messages.push({ sender: 'user', text: userText });
        this.question = '';
        this.isLoading = true;
        this.scrollToBottom();

        // Perform AJAX request to /ask
        fetch('{{ route('ask') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
                'Accept': 'text/plain'
            },
            body: JSON.stringify({
                pregunta_usuario: userText,
                hambre: this.hunger
            })
        })
        .then(response => {
            if (!response.ok) throw new Error('Error en el servidor');
            return response.text();
        })
        .then(text => {
            this.messages.push({ sender: 'ai', text: text });
        })
        .catch(err => {
            this.messages.push({ sender: 'ai', text: 'Lo siento, ocurrió un error temporal al procesar tu solicitud. Por favor intenta de nuevo.' });
        })
        .finally(() => {
            this.isLoading = false;
            this.scrollToBottom();
        });
    },
    scrollToBottom() {
        this.$nextTick(() => {
            const container = this.$refs.chatContainer;
            container.scrollTop = container.scrollHeight;
        });
    },
    formatMessage(text) {
        // Simple formatter for line breaks and basic bullet points
        let formatted = text.replace(/\n/g, '<br>');
        formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        formatted = formatted.replace(/-\s(.*?)<br>/g, '• $1<br>');
        return formatted;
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
            <span class="text-xs font-semibold tracking-wider text-brand-purple uppercase bg-brand-purple/10 px-2.5 py-1 rounded-full">
                Asistente Deportivo IA
            </span>
        </div>
        <h2 class="text-2xl font-bold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 bg-clip-text text-transparent">
            Conversación Activa
        </h2>
        <p class="text-xs text-slate-400">
            Resuelve dudas nutricionales, optimiza tus rutinas y gestiona tu salud
        </p>
    </div>

    <!-- Chat Container -->
    <div class="flex-1 bg-slate-900/60 backdrop-blur-md border border-slate-800/40 rounded-3xl p-4 shadow-md flex flex-col overflow-hidden relative">
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-brand-purple/5 rounded-full blur-2xl"></div>

        <!-- Scrollable bubble log -->
        <div class="flex-1 overflow-y-auto no-scrollbar space-y-4 pr-1 pb-4" x-ref="chatContainer">
            <template x-for="(msg, index) in messages" :key="index">
                <div :class="msg.sender === 'user' ? 'justify-end' : 'justify-start'" class="flex items-start gap-2.5">
                    
                    <!-- AI Avatar -->
                    <template x-if="msg.sender === 'ai'">
                        <div class="w-8 h-8 rounded-xl bg-brand-purple/10 border border-brand-purple/20 flex items-center justify-center text-brand-purple shrink-0">
                            <span class="text-xs">🤖</span>
                        </div>
                    </template>

                    <!-- Bubble -->
                    <div :class="msg.sender === 'user' 
                         ? 'bg-brand-purple text-slate-950 rounded-2xl rounded-tr-none px-4 py-3 max-w-[80%] font-semibold shadow-md text-xs' 
                         : 'bg-slate-950/60 border border-slate-850/60 text-slate-200 rounded-2xl rounded-tl-none px-4 py-3 max-w-[85%] leading-relaxed text-xs'"
                         class="transition-all duration-300">
                        <p x-html="formatMessage(msg.text)"></p>
                    </div>

                    <!-- User Avatar (optional, omitted for space) -->
                </div>
            </template>

            <!-- Typing Indicator -->
            <div x-show="isLoading" x-cloak class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-brand-purple/10 border border-brand-purple/20 flex items-center justify-center text-brand-purple shrink-0">
                    <span class="text-xs animate-bounce">🤖</span>
                </div>
                <div class="bg-slate-950/60 border border-slate-850/60 text-slate-400 rounded-2xl rounded-tl-none px-4 py-3.5 flex items-center gap-1.5 shadow-md">
                    <span class="w-2 h-2 rounded-full bg-brand-purple animate-pulse"></span>
                    <span class="w-2 h-2 rounded-full bg-brand-purple animate-pulse" style="animation-delay: 0.2s"></span>
                    <span class="w-2 h-2 rounded-full bg-brand-purple animate-pulse" style="animation-delay: 0.4s"></span>
                </div>
            </div>
        </div>

        <!-- Quick actions buttons in chat footer -->
        <div class="flex gap-2 overflow-x-auto no-scrollbar py-2 border-t border-slate-850/40 select-none">
            <button @click="question = '¿Qué recetas puedo cocinar hoy con mi alacena?'; sendMessage()"
                    class="bg-slate-950 border border-slate-850 hover:border-brand-purple/30 text-slate-400 hover:text-slate-200 px-3 py-1.5 rounded-full text-[9px] font-bold tracking-wide uppercase shrink-0 transition-all">
                🍳 Recetas de Alacena
            </button>
            <button @click="question = 'Dame mi plan de preparación pre-entrenamiento'; sendMessage()"
                    class="bg-slate-950 border border-slate-850 hover:border-brand-purple/30 text-slate-400 hover:text-slate-200 px-3 py-1.5 rounded-full text-[9px] font-bold tracking-wide uppercase shrink-0 transition-all">
                🏋️ Plan Pre-Entreno
            </button>
            <button @click="question = '¿Cómo va mi deuda de sueño y fatiga hoy?'; sendMessage()"
                    class="bg-slate-950 border border-slate-850 hover:border-brand-purple/30 text-slate-400 hover:text-slate-200 px-3 py-1.5 rounded-full text-[9px] font-bold tracking-wide uppercase shrink-0 transition-all">
                🥱 Fatiga y Descanso
            </button>
        </div>

        <!-- Input Bar -->
        <form @submit.prevent="sendMessage()" class="flex items-center gap-2 pt-2">
            <input type="text" x-model="question" placeholder="Escribe tu consulta deportiva..." required
                   class="flex-1 bg-slate-950 border border-slate-850 rounded-2xl px-4 py-3.5 text-xs text-slate-200 placeholder-slate-600 focus:outline-none focus:border-brand-purple/40">
            <button type="submit" :disabled="!question.trim() || isLoading"
                    class="w-12 h-12 bg-brand-purple hover:bg-purple-400 disabled:opacity-40 disabled:pointer-events-none text-slate-950 rounded-2xl flex items-center justify-center shadow-lg shadow-brand-purple/10 active:scale-95 transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 transform rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
            </button>
        </form>
    </div>
</div>
@endsection
