# 📋 Plan de Trabajo: App Mobile Flutter (Frontend)
## Asistencia Nutricional y Rendimiento Deportivo Inteligente

Este documento define la hoja de ruta, la arquitectura de software, el diseño de UI/UX y la estrategia de integración para el desarrollo de la aplicación móvil en **Flutter** que consumirá la API del backend (`api-comidas`).

---

## 🏗️ 1. Arquitectura del Proyecto Flutter

Para garantizar la escalabilidad, facilidad de pruebas (testing) y un desacoplamiento limpio, implementaremos una **Clean Architecture** combinada con una organización **Feature-First** (por características).

### Estructura de Carpetas Propuesta

```text
lib/
├── app/
│   ├── config/          # Rutas (GoRouter), Temas (Colores, Tipografías)
│   ├── constants/       # Assets, Strings constantes
│   └── network/         # Cliente HTTP (Dio), Interceptores de Auth
├── core/
│   ├── errors/          # Clases de fallos y excepciones
│   ├── theme/           # Sistema de diseño (Dark Mode, Glassmorphism)
│   └── utils/           # Extensiones y formateadores
└── features/            # Módulos del negocio
    ├── auth/            # Registro, Login, Recuperación
    ├── dashboard/       # Pantalla principal unificada (Métricas rápidas)
    ├── nutrition/       # Registro semántico, Historial de macros
    ├── pantry/          # Gestión de alacena, Recetas inteligentes
    ├── sports_profile/  # Configuración de perfil, Cálculo de macros por IA
    ├── sleep/           # Temporizador de sueño, Historial, Métricas de fatiga
    ├── water/           # Registro de hidratación diaria
    ├── workouts/        # Registro de entrenamientos en tiempo real
    └── ai_assistant/    # Chat de IA, Planes pre-workout, Auditoría semanal
        ├── data/        # Repositorios y fuentes de datos (API/Local)
        ├── domain/      # Entidades y Casos de uso
        └── presentation/# Controladores de estado (Riverpod/Bloc), Pantallas y Widgets
```

---

## 🛠️ 2. Pila Tecnológica del Frontend

Selección de paquetes de Flutter de nivel de producción para una experiencia fluida y moderna:

| Categoría | Paquete | Propósito |
| :--- | :--- | :--- |
| **Gestión de Estado** | `flutter_riverpod` & `riverpod_generator` | Inyección de dependencias reactiva y gestión de estado robusta. |
| **Enrutamiento** | `go_router` | Navegación declarativa y soporte nativo para deep links. |
| **Cliente HTTP** | `dio` | Consumo de API, manejo de reintentos, interceptores para tokens Bearer. |
| **Persistencia Local** | `isar` o `hive` | Caché local ultrarrápido para offline-first (sueño, entrenamientos activos). |
| **Gráficos y Datos** | `fl_chart` | Visualización hermosa y fluida de macros, hidratación y sueño. |
| **Animaciones** | `flutter_animate` & `lottie` | Micro-interacciones interactivas y pantallas de carga con IA. |
| **Diseño y Estilo** | `google_fonts` & `flutter_svg` | Tipografía moderna (Inter/Outfit) y soporte para iconos vectoriales. |

---

## 🎨 3. Lineamientos de Diseño UI/UX (Premium Aesthetics)

Para lograr un diseño impactante y de alta gama:
- **Color Palette (Dark Mode por defecto)**:
  - Fondo: Neutro ultra-oscuro (`#0C0F14`).
  - Tarjetas: Vidrio esmerilado / Glassmorphism (`rgba(30, 37, 48, 0.7)` con desenfoque de fondo).
  - Acentos deportivos: Verde neón (`#CCFF00`) para entrenamientos o Cian eléctrico (`#00F0FF`) para hidratación.
- **Feedback Háptico**: Vibraciones sutiles al registrar agua, iniciar temporizadores de sueño o finalizar entrenamientos.
- **Transiciones**: Animaciones fluidas de entrada y salida basadas en *View Transitions* utilizando `GoRouter`.

---

## 📅 4. Cronograma de Desarrollo (Fases)

### Fase 1: Cimientos, Autenticación y Perfil Deportivo 🔐
*Foco: Establecer la base técnica y la configuración inicial.*

- **Paso 1.1: Configuración Core**:
  - Inicializar proyecto Flutter, configurar temas oscuros premium y configurar cliente `Dio` con interceptor para tokens de Sanctum.
- **Paso 1.2: Pantallas de Autenticación**:
  - `POST api/register` y `POST api/login`.
  - Guardado seguro del token Bearer en `flutter_secure_storage`.
- **Paso 1.3: Perfil Deportivo & IA**:
  - Formulario estético de perfil (peso, altura, alergias, alimentos no deseados).
  - Integración del switch `"calculate_macros_with_ia": true` para delegar el cálculo al backend y renderizar una animación premium mientras la IA responde.
  - **Endpoints**: `GET api/profile/config`, `PUT api/profile/config`.

---

### Fase 2: Métricas de Salud y Hábitos Rápidos (Agua y Sueño) 💧😴
*Foco: Crear interacciones diarias rápidas e intuitivas.*

- **Paso 2.1: Módulo de Hidratación**:
  - Widget circular progresivo con soporte táctil.
  - Atajos rápidos (+250ml, +500ml) y listado del historial diario.
  - **Endpoints**: `POST api/water`, `GET api/water/history`, `DELETE api/water/{id}`.
- **Paso 2.2: Monitor de Sueño y Diagnóstico de Fatiga**:
  - Botón de acción rápida para iniciar/finalizar sesión de sueño ("Me voy a dormir" / "Me desperté") con selector estético de calidad de sueño.
  - Gráfico de horas dormidas vs. deuda acumulada.
  - **Endpoints**: `POST api/sleep/start`, `POST api/sleep/end`, `GET api/sleep/history`, `GET api/assistant/fatigue-status`.

---

### Fase 3: Registro de Entrenamientos y Actividad Física 🏋️
*Foco: Control del entrenamiento diario en tiempo real.*

- **Paso 3.1: Pantalla de Entrenamiento Activo**:
  - Flujo dinámico que detecta si hay una sesión activa y muestra un cronómetro en tiempo real.
  - Opción de omitir entrenamiento con retroalimentación visual (`skipped: true`).
- **Paso 3.2: Modal de Finalización**:
  - Selector de grupos musculares entrenados (badges táctiles) e intensidad (escala visual).
  - **Endpoints**: `POST api/workouts/start`, `POST api/workouts/end`, `POST api/workouts/skip`.

---

### Fase 4: Registro Nutricional Semántico y Alacena Inteligente 🍳🥫
*Foco: La funcionalidad estrella: entrada por lenguaje natural y gestión de stock.*

- **Paso 4.1: Meal Parser (Lenguaje Natural)**:
  - Textarea con placeholder dinámico para describir la comida en texto libre (ej: *"Comí 2 huevos y un plátano"*).
  - Indicador de carga holográfico mientras la IA procesa.
  - Vista previa interactiva de los ingredientes detectados, gramos y macros calculados por la IA antes de confirmar el guardado.
  - **Endpoints**: `POST api/meals`.
- **Paso 4.2: Gestión de Alacena (Pantry)**:
  - Lista de ingredientes con buscador y filtros por stock.
  - Sistema dinámico para agregar/acumular ingredientes.
- **Paso 4.3: Recetas de Alacena e Integración de Consumo**:
  - Pantalla que muestra las recetas recomendadas por la IA basándose solo en los ingredientes disponibles.
  - Botón "Cocinar / Consumir receta": realiza la resta del stock local/servidor y genera la comida automáticamente en un solo paso.
  - **Endpoints**: `GET api/pantry`, `POST api/pantry`, `PUT api/pantry/{id}`, `DELETE api/pantry/{id}`, `GET api/assistant/pantry-recipes`, `POST api/pantry/consume-recipe`, `POST api/pantry/save-recipe`.

---

### Fase 5: Asistente Conversacional, Planes Deportivos y Auditoría Semanal 🤖📊
*Foco: Concentrar el poder de la Inteligencia Artificial del backend en la app.*

- **Paso 5.1: Chat del Asistente Deportivo**:
  - Interfaz de chat fluida (estilo burbujas con soporte para Markdown) para hacer preguntas de entrenamiento o nutrición libremente al bot.
  - **Endpoints**: `POST api/ask`.
- **Paso 5.2: Plan Pre-Entrenamiento**:
  - Pantalla interactiva que genera y desglosa el plan de alimentación y suplementación óptimo antes del entrenamiento del día.
  - **Endpoints**: `GET api/assistant/pre-workout`.
- **Paso 5.3: Dashboard de Auditoría Semanal**:
  - Visualización del "Puntaje de Consistencia" (0-100) con animaciones de anillos de progreso.
  - Tarjetas informativas de "Diagnóstico Conductual" y "Punto Crítico de Falla" con diseño destacado de advertencia.
  - Checklist interactivo para el "Plan de Acción" propuesto por la IA.
  - **Endpoints**: `GET api/assistant/weekly-audit`.

---

## 🧪 5. Estrategia de Testing en Flutter

Para alinearse con la calidad del backend (Pest PHP), el frontend contará con:
1. **Unit Tests (Pruebas Unitarias)**: Validación de parseadores JSON, mapeo de modelos y lógica pura en los controladores de estado (Riverpod Providers).
2. **Widget Tests (Pruebas de Componentes)**: Validar el correcto comportamiento visual de botones reactivos (como agregar agua) y barras de progreso de macros.
3. **Integration Tests (Pruebas de Integración)**: Simulación de flujos de usuario completos (Auth -> Registro Semántico de Comidas -> Actualización de macros).

---

> [!TIP]
> **Estrategia Offline-First Recomendada**: 
> Dado que los entrenamientos y el sueño ocurren en momentos donde la conectividad puede fallar, se aconseja almacenar localmente en caché los estados activos de `workouts/start` y `sleep/start` utilizando `Isar`. Al recuperar la conexión o abrir la app, se sincronizarán con los endpoints correspondientes en segundo plano de manera transparente para el usuario.
