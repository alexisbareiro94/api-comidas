# 📋 Plan de Trabajo: App Mobile NativePHP (Monolito Local-First)
## Asistencia Nutricional y Rendimiento Deportivo Inteligente

Este documento define la hoja de ruta, la arquitectura de software, el diseño de UI/UX y la estrategia de migración para convertir el backend de `api-comidas` en una aplicación móvil monolítica utilizando **NativePHP** (específicamente la versión `nativephp/mobile`). 

En esta rama (`native`), el frontend móvil no es una aplicación externa (como Flutter); en su lugar, **el propio Laravel se ejecuta en el dispositivo** utilizando un servidor local embebido y renderiza interfaces de usuario directamente a través de **Blade Views** en lugar de retornar respuestas JSON.

---

## 🏗️ 1. Arquitectura de NativePHP Mobile

La arquitectura cambia de un modelo desacoplado (API JSON) a un modelo de aplicación autónoma y monolítica ejecutada en local:

```mermaid
graph TD
    subgraph Dispositivo Móvil / Aplicación
        NativeApp["📱 Wrapper Nativo (Capacitor/NativePHP)"] -- Monta ---> WebView["👁️ WebView (Interfaz de Usuario)"]
        WebView -- Solicitudes Internas --> LocalServer["⚙️ Servidor Local PHP (Dynamic Port)"]
        LocalServer -- Procesa --> Laravel["🔥 Laravel 13 Framework"]
        Laravel -- Rutas Web / Web Sessions --> Controllers["🎮 Controladores (Refactorizados)"]
        Controllers -- Compilan --> Views["🎨 Blade Views (HTML5 + Tailwind v4 + Alpine.js)"]
        Views -- Devuelve HTML a --> WebView
        Laravel -- Persistencia --> SQLite["💾 Base de Datos SQLite (.sqlite local)"]
    end
```

### Ventajas de este Enfoque
1. **Cero Latencia de Red:** Las consultas a la base de datos y la lógica del negocio se ejecutan localmente en el dispositivo de forma instantánea.
2. **Offline-First Nativo:** Al usar SQLite de forma local, toda la aplicación funciona sin internet por defecto.
3. **Simplicidad de Desarrollo:** No necesitas mantener dos proyectos separados (API y Frontend). Todo tu backend y frontend viven en el mismo repositorio y usan el mismo lenguaje (PHP / Blade / JS).
4. **Seguridad Simplificada:** La autenticación se maneja a través de sesiones web estándar de Laravel (`web` middleware). Ya no se necesitan tokens Sanctum en las cabeceras HTTP.

---

## 🛠️ 2. Pila Tecnológica Integrada

Al unificar backend y frontend en la misma base de código, nuestra pila tecnológica se compone de:

| Componente | Tecnología | Propósito / Función |
| :--- | :--- | :--- |
| **Framework Base** | `Laravel 13` | Lógica de negocio, enrutamiento, controladores e integraciones de IA. |
| **Runtime Desktop/Mobile** | `NativePHP Mobile 3.3` | Empaquetado nativo para Android/iOS, compilación del binario PHP y binding con el WebView del dispositivo. |
| **Base de Datos** | `SQLite` | Persistencia ultrarrápida y ligera integrada como archivo local en el dispositivo. |
| **Motor de Plantillas** | `Blade` + `Components` | Renderizado rápido de layouts, páginas y componentes interactivos desde el servidor local. |
| **Estilos (CSS)** | `Tailwind CSS v4` | Diseño de interfaz de usuario altamente optimizado, animado y moderno. |
| **Interactividad Frontend** | `Alpine.js` o JS Vanilla | Lógica en el cliente para micro-interacciones rápidas (modales, switches, menús) sin recargas. |
| **Gráficos** | `Chart.js` o `ApexCharts` | Renderizado interactivo en el cliente para visualización de macros, agua y sueño. |
| **Testing** | `Pest PHP v4` | Pruebas de integración para verificar el renderizado correcto de vistas HTML y flujos de usuario. |

---

## 🎨 3. Lineamientos de Diseño UI/UX (Premium Aesthetics)

Para garantizar que la aplicación móvil compilada se vea y se sienta como una aplicación nativa premium de alta gama en lugar de un sitio web móvil tradicional:

*   **Foco en Estética Oscura:**
    *   **Fondo Base:** Negro profundo / Neutro ultra-oscuro (`#0C0F14`).
    *   **Tarjetas y Paneles:** Efecto de vidrio esmerilado / Glassmorphism (`bg-slate-900/70 backdrop-blur-md border border-slate-800`).
    *   **Colores de Acento:** Verde neón (`#CCFF00`) para rendimiento y entrenamientos; Cian eléctrico (`#00F0FF`) para hidratación y métricas de agua; Morado IA (`#A855F7`) para el asistente virtual.
*   **Comportamiento Móvil:**
    *   **Sin scrollbars visibles:** Ocultar barras de desplazamiento nativas del navegador para simular una app móvil nativa.
    *   **Layout fijo:** Cabecera y barra de navegación inferior fijas (`fixed top-0`, `fixed bottom-0`), simulando la navegación de apps nativas en iOS y Android.
    *   **Prevención de gestos del navegador:** Bloquear el zoom táctil accidental y la recarga al arrastrar hacia abajo (*pull-to-refresh* nativo si no se requiere).
*   **Micro-animaciones de Carga:** Uso de animaciones sutiles y transiciones fluidas de Tailwind v4 para los estados de carga de la IA (por ejemplo, cuando se parsea una comida semántica).

---

## 📅 4. Cronograma de Desarrollo (Fases)

### Fase 1: Cimientos de NativePHP y Configuración de Base de Datos 🛠️
*Foco: Levantar la aplicación localmente en modo NativePHP, configurar la base de datos de producción SQLite en el dispositivo y preparar el esqueleto de vistas.*

*   **Paso 1.1: Inicialización y Estructura Web**
    *   Instalar dependencias necesarias (`npm install`, configurar assets de Tailwind v4 si no están configurados).
    *   Crear los layouts base en Blade: `resources/views/layouts/app.blade.php` (para el dashboard principal) y `resources/views/layouts/auth.blade.php` (para login/registro).
    *   Asegurar que los assets de CSS/JS estén enlazados usando Vite (`@vite(['resources/css/app.css', 'resources/js/app.js'])`).
*   **Paso 1.2: Configuración de la Base de Datos SQLite**
    *   Verificar que en producción local, NativePHP use una base de datos SQLite persistente almacenada en la ruta de datos del dispositivo (`storage_path('app/database.sqlite')`).
    *   Preparar un comando de migración automático que corra al iniciar la aplicación para asegurar que las tablas locales estén siempre actualizadas en el primer inicio del usuario.
*   **Paso 1.3: Creación del Router de Navegación Móvil**
    *   Configurar una barra de navegación inferior móvil (`Bottom Navigation Bar`) en Blade como un componente reutilizable (`<x-bottom-nav />`).
    *   Los botones principales de navegación serán: **Inicio (Dashboard)**, **Nutrición**, **Entrenamiento**, **Alacena**, y **Asistente IA**.

---

### Fase 2: Migración de Autenticación y Flujos de Sesión 🔐
*Foco: Reemplazar Sanctum por la autenticación basada en sesiones nativa de Laravel y diseñar pantallas de login estéticas.*

*   **Paso 2.1: Desactivación de Sanctum e Integración de Middleware Web**
    *   Eliminar el middleware `auth:sanctum` de las rutas y cambiarlo a `auth` (middleware de sesión web tradicional).
    *   Mover las rutas de `routes/api.php` a `routes/web.php` organizadas bajo el grupo de middleware `web` y `auth`.
*   **Paso 2.2: Refactor de AuthController**
    *   Modificar `AuthController::register` y `AuthController::login` para que inicien sesión usando `Auth::attempt()` y, en lugar de retornar tokens JSON, redirijan a las vistas web con redirect: `redirect()->route('dashboard')`.
    *   **Antes (API JSON):**
        ```php
        return response()->json(['token' => $token, 'user' => $user]);
        ```
    *   **Ahora (NativePHP Web):**
        ```php
        Auth::login($user);
        return redirect()->route('dashboard');
        ```
*   **Paso 2.3: Pantallas de Autenticación Estéticas**
    *   Crear `resources/views/auth/login.blade.php` y `resources/views/auth/register.blade.php` utilizando un diseño oscuro, elegante y responsivo adaptado para pantallas móviles.

---

### Fase 3: Refactor de Controladores a Vistas Blade (Módulos Core) 📊💧😴
*Foco: Convertir las respuestas de datos de los controladores principales a vistas de Blade.*

*   **Paso 3.1: Módulo de Perfil Deportivo e Inicio (Dashboard)**
    *   **Dashboard (`DashboardController`):** Crear una pantalla principal unificada que muestre el resumen del día (Macros consumidos vs. objetivo en un gráfico circular, hidratación acumulada, y estado del entrenamiento).
    *   **Perfil Deportivo:** Crear `resources/views/profile/config.blade.php`. Refactorizar `ProfileConfigController` para retornar esta vista y procesar actualizaciones mediante formularios tradicionales (o solicitudes AJAX ligeras a través de `fetch` / Alpine).
*   **Paso 3.2: Registro de Hidratación (WaterLog)**
    *   Crear la vista `resources/views/water/index.blade.php`.
    *   Refactorizar `WaterController` para que `index` y `history` retornen la vista con el historial de consumo del día y botones rápidos para registrar agua.
    *   Implementar un botón de acción rápida que realice un `POST` al controlador y actualice dinámicamente la barra de progreso sin recargar la página (usando Alpine.js y la API fetch de Javascript que apuntará al propio servidor Laravel local).
*   **Paso 3.3: Registro de Sueño (SleepLog)**
    *   Crear `resources/views/sleep/index.blade.php` con un selector estético y un botón holográfico para iniciar/detener el sueño.
    *   Refactorizar `SleepController` para retornar la vista y redirigir con mensajes de éxito (`back()->with('success', '...')`).

---

### Fase 4: Refactor de Controladores (Entrenamientos, Nutrición e IA) 🏋️🍳🤖
*Foco: Migrar los flujos interactivos de mayor complejidad y conectarlos con la lógica de Inteligencia Artificial de la aplicación.*

*   **Paso 4.1: Registro de Entrenamientos**
    *   Crear `resources/views/workouts/index.blade.php`.
    *   Refactorizar `WorkoutController` para retornar vistas del estado actual del entrenamiento (entrenamiento activo con cronómetro vs. pantalla para iniciar nuevo entrenamiento).
*   **Paso 4.2: Parseador Semántico de Comidas (Meal Parser)**
    *   Crear `resources/views/meals/create.blade.php` con un campo de texto amplio y estético para escribir en lenguaje natural (ej. *"Desayuné 3 huevos y café con leche"*).
    *   Mostrar una pantalla intermedia de confirmación en Blade con los alimentos detectados, gramos y macros correspondientes antes de guardarlos finalmente en la base de datos.
    *   Refactorizar `MealController` para manejar este flujo visual.
*   **Paso 4.3: Alacena Inteligente (Pantry) y Recetas**
    *   Crear `resources/views/pantry/index.blade.php` para gestionar los ingredientes y ver las recetas que se pueden cocinar con el stock actual.
    *   Modificar `PantryController` y la lógica de generación de recetas para retornar vistas enriquecidas con el inventario disponible.
*   **Paso 4.4: Asistente Conversacional (Chat de IA)**
    *   Crear `resources/views/assistant/chat.blade.php`.
    *   Diseñar una interfaz de chat tipo burbujas con soporte Markdown para que el usuario hable directamente con el Asistente Deportivo.
    *   Refactorizar `AssistantController::ask` para retornar fragmentos HTML (o respuestas en texto que Alpine.js renderice dinámicamente en el chat).

---

### Fase 5: Integración y Personalización Nativa con NativePHP 📲🔔
*Foco: Añadir interactividad nativa del dispositivo usando la API de NativePHP.*

*   **Paso 5.1: Notificaciones Locales de Hidratación y Sueño**
    *   Configurar notificaciones push locales que recuerden al usuario registrar su agua o ir a dormir, utilizando las APIs nativas de NativePHP.
    *   Ejemplo en PHP:
        ```php
        use Native\Laravel\Facade\Notification;
        
        Notification::title('Recordatorio de Hidratación 💧')
            ->message('Es momento de tomar un vaso de agua para mantener tu rendimiento físico.')
            ->show();
        ```
*   **Paso 5.2: Control de Ventanas y Menús en Desktop/Móvil**
    *   Personalizar la barra de menú o cabecera superior y ajustar las dimensiones de la aplicación para emular una proporción de aspecto móvil impecable.

---

### Fase 6: Adaptación de Pruebas de Software (Pest PHP) 🧪
*Foco: Modificar los tests existentes para que en lugar de esperar respuestas JSON, verifiquen el renderizado de vistas Blade y redirecciones exitosas.*

*   **Paso 6.1: Ajustar Asserts de API a Vistas**
    *   **Antes (Pest API Test):**
        ```php
        $response = $this->actingAs($user)->post('/api/water', ['amount_ml' => 250]);
        $response->assertStatus(201)
                 ->assertJsonPath('water_log.amount_ml', 250);
        ```
    *   **Ahora (Pest Native Web Test):**
        ```php
        $response = $this->actingAs($user)->post('/water', ['amount_ml' => 250]);
        $response->assertRedirect()
                 ->assertSessionHasNoErrors();
        
        $this->assertDatabaseHas('water_logs', [
            'user_id' => $user->id,
            'amount_ml' => 250,
        ]);
        ```
*   **Paso 6.2: Smoke Testing de Pantallas**
    *   Crear pruebas Pest que visiten todas las rutas principales de la aplicación (`/dashboard`, `/meals`, `/workouts`, `/pantry`, `/assistant`) y verifiquen que todas carguen con estado HTTP `200 OK`.

---

### Fase 7: Compilación, Empaquetado y Verificación Final 📦🚀
*Foco: Compilar la aplicación final y probarla directamente en dispositivos de prueba.*

*   **Paso 7.1: Servir la aplicación localmente en modo NativePHP**
    *   Correr el comando local para iniciar el servidor de desarrollo NativePHP:
        ```bash
        ./native run
        ```
*   **Paso 7.2: Compilación y Build Móvil**
    *   Ejecutar el proceso de compilación específico de NativePHP Mobile para empaquetar la aplicación en formatos instalables (.apk o simulador de iOS/Android):
        ```bash
        ./native build
        ```

---

## 📝 5. Comparativa de Cambios de Código (Antes vs. Después)

A continuación se muestra un ejemplo claro de cómo deben ser transformados los controladores en esta rama:

### ❌ Antes (Controlador API JSON)
```php
public function store(Request $request): JsonResponse
{
    $validator = Validator::make($request->all(), [
        'amount_ml' => ['required', 'integer', 'min:1'],
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    $waterLog = WaterLog::create([
        'user_id' => $request->user()->id,
        'amount_ml' => $request->input('amount_ml'),
        'date' => now()->toDateString(),
    ]);

    return response()->json([
        'message' => 'Consumo de agua registrado',
        'water_log' => $waterLog
    ], 201);
}
```

###  Ahora (Controlador Web Monolítico NativePHP)
```php
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

public function index(Request $request): View
{
    $user = $request->user();
    $logs = $user->waterLogs()->latest()->take(10)->get();
    $dailyTotalMl = (int) $user->dailyLogs()->whereDate('date', now()->toDateString())->value('water_ml');

    return view('water.index', compact('logs', 'dailyTotalMl'));
}

public function store(Request $request): RedirectResponse
{
    $request->validate([
        'amount_ml' => ['required', 'integer', 'min:1', 'max:10000'],
    ]);

    WaterLog::create([
        'user_id' => $request->user()->id,
        'amount_ml' => $request->input('amount_ml'),
        'date' => now()->toDateString(),
        'logged_at' => now()->toDateTimeString(),
    ]);

    return redirect()->route('water.index')
        ->with('success', '¡Consumo de agua registrado con éxito! 💧');
}
```

---

> [!IMPORTANT]
> **Estrategia de Navegación e Interactividad Fluida**: 
> Para evitar que la aplicación móvil se sienta tosca por recargas completas de pantalla al interactuar con botones simples (por ejemplo, registrar un vaso de agua o marcar un ingrediente en la alacena), se recomienda usar **Alpine.js** junto con solicitudes `fetch` asíncronas hacia las mismas rutas web de Laravel. Esto permite actualizar porciones de la interfaz de manera instantánea mientras se mantiene el enfoque monolítico de rutas web tradicionales en el backend.
