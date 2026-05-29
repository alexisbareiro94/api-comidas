# API de Asistencia Nutricional y Rendimiento Deportivo (`api-comidas`)

Este proyecto es un backend API desarrollado con **Laravel 13** enfocado en el seguimiento nutricional inteligente, el registro de entrenamientos, la monitorización de hábitos de sueño, la gestión de inventario en alacena y la asistencia de rendimiento deportivo mediante Inteligencia Artificial. 

Está diseñado bajo una arquitectura limpia y altamente acoplada con servicios de IA de última generación (como **Gemini 2.5 Flash** y **DeepSeek Chat**) para resolver tareas complejas mediante un procesamiento de contexto unificado.

---

## 🚀 Características Principales

1. **Autenticación Segura**: Implementación robusta de tokens mediante **Laravel Sanctum**.
2. **Asistente Nutricional por IA**: Genera recomendaciones deportivas y nutricionales personalizadas basándose en el historial de 3 días, la hidratación diaria, el estatus de fatiga, el entrenamiento de hoy y las restricciones del perfil (alergias y alimentos no deseados).
3. **Registro Flexible de Comidas**:
   - **Procesamiento por Lenguaje Natural (NLP)**: Convierte texto libre (por ejemplo, *"Desayuné 2 huevos fritos, 100g de avena y una banana"*) en ingredientes desglosados y macros calculados automáticamente gracias a la IA.
   - **Consumo de Recetas**: Permite registrar la ingesta a partir de recetas guardadas privadas, aplicando opcionalmente factores de escala en las porciones.
   - **Registro Manual**: Detalla porciones precisas de alimentos de la base de datos o crea porciones con macros personalizados en tiempo real.
4. **Sincronización Dinámica de Métricas Agregadas (Observers)**:
   - Los eventos de creación, actualización o eliminación en comidas (`Meal`), hidratación (`WaterLog`) o entrenamientos (`Workout`) activan **Eloquent Observers** que recalculan dinámicamente los totales diarios agregados en la tabla `daily_logs`.
   - Cálculo automático de calorías quemadas en entrenamientos aplicando factores metabólicos basados en intensidad y duración (Baja: `6 kcal/min`, Media: `9 kcal/min`, Alta: `12 kcal/min`).
5. **Motor de Alertas y Recordatorios Inteligentes (Reminder Engine)**:
   - El comando de consola de fondo `php artisan app:check-reminders` escanea a los usuarios activos para evaluar su adherencia en tiempo real.
   - Cuenta con restricción automática de sueño (evita perturbar al usuario en sus horas de descanso preestablecidas).
   - Envía alertas contextuales personalizadas y motivadoras generadas por Gemini ante:
     - **Inactividad nutricional**: 5+ horas transcurridas desde la última ingesta de comida.
     - **Déficit proteico**: Entrenamiento registrado hoy, habiendo pasado de las 16:00, con consumo proteico inferior al 60% del objetivo diario.
     - **Déficit de carbohidratos**: Pasadas las 18:00 con consumo de carbohidratos inferior al 50% de la meta diaria.
     - Sigue reglas de mitigación de spam para no saturar al usuario con avisos repetitivos.
6. **Inventario Inteligente de Alacena (Pantry)**: 
   - Control de inventario en gramos y unidades físicas.
   - Acumulación automática de stock al agregar ingredientes ya existentes.
   - Descuento automático de existencias al consumir recetas inteligentes recomendadas por la IA.
   - Limpieza automática (auto-limpieza) cuando las existencias de un ingrediente llegan a cero.
7. **Planes de Pre-Entrenamiento y Auditorías Semanales**:
   - Generación de planes pre-entreno en tiempo real según el momento del día y grupo muscular a entrenar.
   - Auditorías semanales detalladas con puntuaciones de consistencia, diagnósticos conductuales, puntos críticos de falla y recomendaciones metabólicas generadas bajo un esquema estricto de IA.
8. **Métricas de Salud Integradas**:
   - **Sueño y Fatiga**: Registros de sueño con cálculo dinámico de deuda de sueño y estado de fatiga en base a la configuración ideal del usuario.
   - **Hidratación**: Historial de consumo de agua con acumulación de consumo diario automatizada.
   - **Entrenamientos (Workouts)**: Seguimiento de sesiones en tiempo real (inicio, finalización por grupos musculares e intensidad, o inasistencias/skip).
9. **Perfiles con Ajuste Inteligente**: Configuración completa del perfil físico y objetivos de entrenamiento, permitiendo el cálculo automatizado de calorías y macros optimizados por IA.

---

## 🛠️ Pila Tecnológica

- **PHP 8.3**
- **Laravel 13.x** (Sanctum, Tinker, Pint, Pail, Boost)
- **PostgreSQL** (Base de datos relacional)
- **Pest PHP 4.x** (Framework de pruebas de última generación)
- **LlmService**: Integración nativa con **Gemini API** (por defecto) y **DeepSeek API** usando respuestas estructuradas en JSON mediante `responseSchema` o `json_object`.

---

## 📦 Configuración del Proyecto

### Requisitos Previos

- PHP 8.3 o superior con extensiones necesarias (`pdo_pgsql`, `mbstring`, `openssl`, etc.)
- Composer
- Node.js y npm (para compilación de assets si aplica)
- PostgreSQL corriendo localmente o en un contenedor docker.

### Pasos de Instalación

1. **Clonar e instalar dependencias:**
   ```bash
   composer install
   npm install
   ```

2. **Configurar el archivo `.env`:**
   Copia el archivo de ejemplo y rellena los datos correspondientes (base de datos, variables de IA, etc.):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Asegúrate de configurar adecuadamente las credenciales de tu base de datos PostgreSQL:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=api_comidas
   DB_USERNAME=tu_usuario
   DB_PASSWORD=tu_contraseña
   ```
   Y las credenciales del proveedor de IA:
   ```env
   LLM_PROVIDER=gemini # O 'deepseek'
   GEMINI_API_KEY="TU_API_KEY_AQUÍ"
   ```

3. **Ejecutar migraciones y seeders:**
   ```bash
   php artisan migrate --seed
   ```

4. **Levantar el servidor de desarrollo:**
   Puedes usar el comando consolidado de desarrollo:
   ```bash
   composer run dev
   ```
   O de forma individual:
   ```bash
   php artisan serve
   ```

---

## 🧪 Pruebas y Calidad de Código

El proyecto cuenta con una cobertura exhaustiva de pruebas unitarias y de integración desarrolladas con **Pest PHP**.

- **Ejecutar todas las pruebas:**
  ```bash
  php artisan test --compact
  ```
- **Formatear el código de acuerdo con los estándares del proyecto (Laravel Pint):**
  ```bash
  vendor/bin/pint --format agent
  ```

---

## 📡 Catálogo de Endpoints

Todos los endpoints (excepto `/api/register` y `/api/login`) requieren autenticación mediante un Token de Portador (**Bearer Token**) de Sanctum en la cabecera `Authorization`:
```http
Authorization: Bearer <tu_token_aqui>
Accept: application/json
```

---

### 🔑 1. Autenticación y Cuenta

#### `POST api/register`
* **Descripción**: Registra un nuevo usuario en el sistema deportivo. Crea automáticamente el perfil Legacy asociado para evitar inconsistencias en cascada.
* **Autenticación**: Ninguna.
* **Payload (JSON)**:
  ```json
  {
    "name": "Alexis",
    "email": "alexis@example.com",
    "password": "password123",
    "peso_kg": 75.5,         // Opcional [30 a 300]
    "altura_cm": 178,        // Opcional [100 a 250]
    "objetivo": "muscle_gain" // Opcional: muscle_gain, fat_loss, bienestar, musculatura
  }
  ```
* **Respuesta Exitosa (`201 Created` / `200 OK`)**:
  ```json
  {
    "message": "Usuario registrado con éxito",
    "user": {
      "id": 1,
      "name": "Alexis",
      "email": "alexis@example.com",
      "profile": {
        "user_id": 1,
        "peso_kg": 75.5,
        "altura_cm": 178,
        "objetivo": "muscle_gain"
      }
    },
    "access_token": "1|abcdefg...",
    "token_type": "Bearer"
  }
  ```

#### `POST api/login`
* **Descripción**: Autentica un usuario existente y devuelve su Bearer Token.
* **Autenticación**: Ninguna.
* **Payload (JSON)**:
  ```json
  {
    "email": "alexis@example.com",
    "password": "password123"
  }
  ```
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "message": "Inicio de sesión exitoso",
    "user": { ... },
    "access_token": "2|hijklmn...",
    "token_type": "Bearer"
  }
  ```

#### `POST api/logout`
* **Descripción**: Revoca el token actual del usuario, cerrando su sesión de forma segura.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "message": "Sesión cerrada con éxito"
  }
  ```

#### `GET api/user`
* **Descripción**: Devuelve la información del usuario autenticado actualmente.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**: Devuelve el modelo del usuario actual.

---

### 🤖 2. Asistente Inteligente (IA)

#### `POST api/assistant/recommend`
* **Descripción**: Obtiene una recomendación altamente personalizada basada en el contexto nutricional de 3 días previos del usuario, su estado físico, hidratación actual, horas de sueño y grupo muscular a entrenar hoy.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "pregunta_usuario": "¿Qué debería merendar hoy antes de entrenar piernas?",
    "hambre": "alta" // Opcional: baja, media, alta (por defecto 'media')
  }
  ```
* **Respuesta Exitosa (`200 OK`)**: Retorna texto plano (`text/plain`) con la respuesta estructurada de la IA deportiva.

#### `POST api/ask`
* **Descripción**: Endpoint alternativo de texto libre directo para consultar cualquier duda al asistente nutricional.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "pregunta_usuario": "Tengo dolor de cabeza leve, ¿puede deberse a deshidratación?",
    "hambre": "media"
  }
  ```
* **Respuesta Exitosa (`200 OK`)**: Retorna la respuesta de la IA en formato `text/plain`.

#### `GET api/assistant/pre-workout`
* **Descripción**: Genera en tiempo real un plan pre-entrenamiento basado en las horas de entrenamiento preferidas del usuario y el grupo muscular a entrenar hoy.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**: Retorna un plan de entrenamiento detallado y sugerencias metabólicas en `text/plain`.

#### `GET api/assistant/pantry-recipes`
* **Descripción**: Analiza los ingredientes actuales del usuario en su alacena y sugiere de 1 a 3 recetas inteligentes con macros estimados basados única y exclusivamente en sus existencias físicas.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**: Devuelve un JSON con las recetas sugeridas y sus respectivos macros desglosados.

#### `GET api/assistant/fatigue-status`
* **Descripción**: Devuelve un diagnóstico dinámico del nivel de fatiga y deuda de sueño acumulada del usuario, analizando sus últimas sesiones de sueño comparadas con sus horas de sueño objetivo habituales.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "sleep_status": {
      "has_sufficient_sleep": false,
      "sleep_debt_hours": 2.5,
      "recent_average_hours": 5.5,
      "fatigue_index_percentage": 65
    }
  }
  ```

#### `GET api/assistant/weekly-audit`
* **Descripción**: Realiza una auditoría automatizada completa de los hábitos nutricionales, de hidratación y deportivos del usuario de los últimos 7 días.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "puntaje_consistencia": 85,
    "diagnostico_conductual": "Has mostrado una consistencia excelente en tus ingestas de proteínas y entrenamientos de fuerza, sin embargo, el consumo de agua ha estado por debajo del objetivo...",
    "punto_critico_falla": "Poca hidratación el día miércoles después de entrenar piernas.",
    "plan_de_accion": [
      "Llevar una botella de 1 litro al gimnasio.",
      "Añadir una porción de agua al levantarte."
    ],
    "recomendacion_metabolica": "Ajustar la ingesta proteica a 160g y priorizar sales minerales en los días calurosos."
  }
  ```

---

### 🍳 3. Registro y Macros de Comidas

#### `GET api/meals`
* **Descripción**: Obtiene la lista completa de todas las comidas registradas por el usuario, ordenadas por fecha en sentido descendente. Incluye los ingredientes y desglose de alimentos.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "meals": [ ... ]
  }
  ```

#### `POST api/meals`
* **Descripción**: Registra una comida utilizando uno de los tres modos flexibles de payload:
  
  **Modo 1: Procesamiento por Lenguaje Natural (NLP por IA)**
  ```json
  {
    "raw_description": "Me comí 200 gramos de pechuga de pollo a la plancha con una porción de arroz blanco y un aguacate mediano",
    "hunger_level": "alta", // Opcional: baja, media, alta
    "eaten_at": "2026-05-25 14:30:00" // Opcional
  }
  ```
  
  **Modo 2: Registro por Receta Compuesta Guardada**
  ```json
  {
    "recipe_id": 3,
    "recipe_quantity": 1.5, // Multiplicador / escala de la porción (por defecto 1.0)
    "description": "Comida de la tarde en la oficina", // Opcional
    "hunger_level": "media",
    "eaten_at": "2026-05-29 17:00:00"
  }
  ```

  **Modo 3: Registro Manual Directo (Alimentos y gramos)**
  ```json
  {
    "description": "Ensalada de Atún y Queso",
    "hunger_level": "media",
    "eaten_at": "2026-05-29 13:00:00",
    "items": [
      {
        "food_id": 1, // Alimento de la base de datos
        "grams": 150
      },
      {
        "name": "Queso Parmesano", // Alimento personalizado no existente
        "grams": 30,
        "protein": 11.5,
        "carbs": 1.2,
        "fat": 8.6,
        "kcal": 130
      }
    ]
  }
  ```
* **Respuesta Exitosa (`201 Created`)**:
  ```json
  {
    "message": "Meal logged successfully.",
    "meal": {
      "id": 12,
      "user_id": 1,
      "description": "Ensalada de Atún y Queso",
      "macros": {
        "P": 35,
        "C": 4,
        "G": 12,
        "kcal": 280
      },
      "hunger_level": "media",
      "eaten_at": "2026-05-29T13:00:00.000000Z",
      "items": [ ... ]
    }
  }
  ```

#### `GET api/meals/macros`
* **Descripción**: Proporciona un desglose detallado de los consumos acumulados comparados contra los objetivos metabólicos del usuario.
* **Autenticación**: Requerida.
* **Parámetros de Query**:
  - `date`: Opcional (`Y-m-d`). Por defecto retorna la información para el día de hoy.
  - `start_date` / `end_date`: Opcional (`Y-m-d`). Si se suministran, retorna el reporte diario agrupado paso a paso para **todo el rango de fechas** (inclusive días sin consumos registrados).
* **Respuesta Exitosa (Modo Rango - `200 OK`)**:
  ```json
  {
    "start_date": "2026-05-25",
    "end_date": "2026-05-27",
    "days": [
      {
        "date": "2026-05-25",
        "totals": {
          "calories": 2500,
          "protein": 165,
          "carbs": 240,
          "fat": 75
        },
        "targets": {
          "calories": 2800,
          "protein": 180,
          "carbs": 300,
          "fat": 80
        },
        "meals": [
          {
            "id": 15,
            "description": "Pollo con Arroz",
            "hunger_level": "media",
            "eaten_at": "2026-05-25T14:00:00.000000Z",
            "macros": {
              "kcal": 650,
              "P": 50,
              "C": 70,
              "G": 15
            }
          }
        ]
      },
      ...
    ]
  }
  ```

---

### 🥫 4. Gestión de Alacena (Pantry)

#### `GET api/pantry`
* **Descripción**: Obtiene la lista completa de alimentos en la alacena del usuario, ordenados alfabéticamente.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  [
    {
      "id": 5,
      "name": "avena en hojuelas",
      "grams": 500,
      "quantity": 1
    },
    {
      "id": 8,
      "name": "huevo",
      "grams": null,
      "quantity": 12
    }
  ]
  ```

#### `POST api/pantry`
* **Descripción**: Registra un ingrediente en la alacena. Si ya existe un ingrediente con el mismo nombre, se **acumula automáticamente** el stock (tanto en gramos como en cantidad).
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "name": "huevo",
    "grams": null,
    "quantity": 6
  }
  ```
* **Respuesta Exitosa (`201 Created` para nuevo o `200 OK` para acumulado)**:
  ```json
  {
    "message": "Ingrediente acumulado con éxito en tu alacena",
    "item": {
      "id": 8,
      "user_id": 1,
      "name": "huevo",
      "grams": null,
      "quantity": 18
    }
  }
  ```

#### `GET api/pantry/{id}`
* **Descripción**: Obtiene el detalle de un ingrediente específico de la alacena.
* **Autenticación**: Requerida.

#### `PUT api/pantry/{id}`
* **Descripción**: Actualiza el stock de un ingrediente. 
  - *Premium Cleanup*: Si ambos indicadores de stock (`grams` y `quantity`) se establecen en **0** o **nulos**, el ingrediente se **elimina automáticamente** del inventario.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "name": "avena en hojuelas",
    "grams": 250,
    "quantity": 1
  }
  ```
* **Respuesta Exitosa (`200 OK`)**: Devuelve la entidad actualizada o el indicador de eliminación si se quedó sin stock.

#### `DELETE api/pantry/{id}`
* **Descripción**: Elimina físicamente un ingrediente de la alacena.
* **Autenticación**: Requerida.

#### `POST api/pantry/consume-recipe`
* **Descripción**: Ejecuta el consumo de una receta recomendada de alacena. **Resta dinámicamente** los gramos/unidades indicados en los ingredientes del stock real y **crea un registro automático de comida (`Meal`)** con los macronutrientes estimados.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "nombre_receta": "Tortilla de avena y banana",
    "ingredientes_alacena_usados": [
      { "nombre": "huevo", "gramos": null, "cantidad": 2 },
      { "nombre": "avena en hojuelas", "gramos": 60, "cantidad": null }
    ],
    "macros_estimados": {
      "kcal": 320,
      "P": 18,
      "C": 42,
      "G": 8
    }
  }
  ```
* **Respuesta Exitosa (`201 Created`)**: Devuelve el registro de comida generado.

#### `POST api/pantry/save-recipe`
* **Descripción**: Guarda una receta sugerida por la IA en la base de datos personal del usuario para poder reutilizarla en el futuro. Resuelve cada ingrediente y calcula sus calorías base a 100g de forma automática.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "nombre_receta": "Tortilla de avena y banana",
    "ingredientes_alacena_usados": [
      {
        "nombre": "huevo",
        "gramos": 100,
        "macros_estimados": {
          "kcal": 155,
          "P": 13,
          "C": 1,
          "G": 11
        }
      }
    ]
  }
  ```
* **Respuesta Exitosa (`201 Created`)**: Devuelve el objeto de la receta compuesta guardada (`FoodRecipe`) con sus relaciones.

---

### 📖 5. Recetas Compuestas Guardadas

#### `GET api/recipes`
* **Descripción**: Obtiene la lista de recetas compuestas privadas que el usuario ha guardado.
* **Autenticación**: Requerida.

#### `POST api/recipes`
* **Descripción**: Crea una nueva receta compuesta indicando sus alimentos base (`food_id`) y las proporciones en gramos, o registrando alimentos personalizados no catalogados.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "name": "Licuado Pro de Avena",
    "items": [
      { "food_id": 1, "grams": 100 },
      {
        "name": "Proteína en Polvo sabor Vainilla",
        "grams": 30,
        "protein": 24,
        "carbs": 2.5,
        "fat": 1,
        "kcal": 115
      }
    ]
  }
  ```
* **Respuesta Exitosa (`201 Created`)**: Devuelve la receta creada con sus ingredientes detallados.

#### `GET api/recipes/{id}`
* **Descripción**: Muestra los detalles y componentes de una receta guardada.
* **Autenticación**: Requerida.

#### `PUT api/recipes/{id}`
* **Descripción**: Actualiza o redefine completamente una receta compuesta privada y sus componentes asociados.
* **Autenticación**: Requerida.

#### `DELETE api/recipes/{id}`
* **Descripción**: Elimina una receta compuesta guardada.
* **Autenticación**: Requerida.

#### `POST api/recipes/parse`
* **Descripción**: Analiza a través de Inteligencia Artificial un párrafo libre que describa los ingredientes o instrucciones de una receta y devuelve una estructura de datos normalizada con el nombre sugerido de la receta, ingredientes desglosados, pesos aproximados e inferencia de macros por porción.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "description": "Licuado con un plátano maduro, una taza de avena, 2 cucharadas de mantequilla de maní y 250ml de leche entera"
  }
  ```
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "name": "Licuado de Avena y Mantequilla de Maní",
    "items": [
      {
        "name": "plátano",
        "grams": 120,
        "protein": 1.3,
        "carbs": 27.6,
        "fat": 0.4,
        "kcal": 105
      },
      ...
    ]
  }
  ```

---

### ⚙️ 6. Configuración de Perfil Deportivo

#### `GET api/profile/config`
* **Descripción**: Recupera la información detallada del perfil físico y objetivos metabólicos del usuario.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "allergies": ["maní", "lactosa"],
    "disliked_foods": ["cebolla"],
    "regular_supplements": ["creatina monohidrato", "proteína whey"],
    "weight_kg": 75.5,
    "height_cm": 178,
    "age": 24,
    "target": "muscle_gain",
    "daily_calorie_target": 2800,
    "protein_target": 160,
    "carbs_target": 350,
    "fats_target": 80,
    "training_days": ["lunes", "miércoles", "viernes"],
    "preferred_training_time": "19:00",
    "sleep_time": "23:00",
    "wake_time": "07:00"
  }
  ```

#### `PUT api/profile/config`
* **Descripción**: Actualiza el perfil del usuario.
  - *IA Integrada*: Si envías `"calculate_macros_with_ia": true`, la IA calculará **automáticamente** los objetivos ideales de calorías, proteínas, carbohidratos y grasas basándose en la edad, peso, altura y meta seleccionada, aplicando una lógica de nutrición deportiva.
  - Sincroniza de forma transparente con los esquemas heredados (`UserProfile`) para mantener la integridad en todo el ecosistema.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "weight_kg": 76.2,
    "height_cm": 178,
    "age": 24,
    "target": "muscle_gain",
    "calculate_macros_with_ia": true,
    "training_days": {
      "lunes": "19:00",
      "miércoles": "18:30"
    },
    "sleep_time": "22:30",
    "wake_time": "06:30",
    "allergies": ["maní"],
    "disliked_foods": ["cebolla"]
  }
  ```
* **Respuesta Exitosa (`200 OK`)**: Devuelve el perfil completo actualizado con los macros recién computados.

---

### 😴 7. Gestión de Sueño

#### `POST api/sleep/start`
* **Descripción**: Registra el inicio de una sesión de sueño (*"Me fui a dormir"*). Evita duplicidades si hay una sesión activa sin finalizar.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`201 Created` o `200 OK` si ya estaba activo)**:
  ```json
  {
    "message": "Registro de sueño iniciado con éxito",
    "sleep_log": {
      "id": 4,
      "user_id": 1,
      "date": "2026-05-25",
      "went_to_sleep_at": "2026-05-25T23:00:00.000000Z",
      "woke_up_at": null,
      "duration_minutes": null,
      "quality": "buena"
    }
  }
  ```

#### `POST api/sleep/end`
* **Descripción**: Finaliza la sesión de sueño activa (*"Me desperté"*). Calcula automáticamente los minutos dormidos de forma exacta.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "quality": "excelente" // Opcional: excelente, buena, regular, mala (por defecto 'buena')
  }
  ```
* **Respuesta Exitosa (`200 OK`)**:
  ```json
  {
    "message": "Registro de sueño finalizado con éxito",
    "sleep_log": {
      "id": 4,
      "woke_up_at": "2026-05-26T07:15:00.000000Z",
      "duration_minutes": 495,
      "quality": "excelente",
      ...
    }
  }
  ```

#### `GET api/sleep/history`
* **Descripción**: Obtiene las últimas 7 sesiones completadas de sueño del usuario.
* **Autenticación**: Requerida.

---

### 💧 8. Hidratación (Agua)

#### `POST api/water`
* **Descripción**: Registra una ingesta de agua en mililitros. Acumula automáticamente al registro diario de agua mediante los Observers.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "amount_ml": 500,
    "date": "2026-05-25" // Opcional (por defecto hoy)
  }
  ```
* **Respuesta Exitosa (`201 Created`)**:
  ```json
  {
    "message": "Consumo de agua registrado con éxito",
    "water_log": {
      "id": 14,
      "amount_ml": 500,
      "date": "2026-05-25",
      "logged_at": "2026-05-25 18:30:00"
    },
    "daily_total_ml": 1500
  }
  ```

#### `GET api/water/history`
* **Descripción**: Obtiene los registros de ingesta de agua. Opcionalmente filtrado por una fecha específica.
* **Autenticación**: Requerida.
* **Parámetros de Query**: `?date=2026-05-25` (Opcional)

#### `DELETE api/water/{id}`
* **Descripción**: Elimina un registro de ingesta de agua y recalcula el consumo total diario.
* **Autenticación**: Requerida.

---

### 🏋️ 9. Registro de Entrenamientos (Workouts)

#### `POST api/workouts/start`
* **Descripción**: Inicia una sesión de entrenamiento activa (*"Empecé a entrenar"*). Calcula automáticamente el período (mañana, tarde o noche) según la hora local de inicio.
* **Autenticación**: Requerida.
* **Respuesta Exitosa (`201 Created`)**:
  ```json
  {
    "message": "Sesión de entrenamiento iniciada con éxito. ¡A darlo todo!",
    "workout": {
      "id": 8,
      "date": "2026-05-25",
      "start_time": "19:02:15",
      "period": "tarde",
      "duration_minutes": 0,
      "intensity": "media",
      "skipped": false
    }
  }
  ```

#### `POST api/workouts/end`
* **Descripción**: Finaliza una sesión de entrenamiento activa, calculando automáticamente la duración en minutos si no se especifica. Actualiza dinámicamente las calorías quemadas del día.
* **Autenticación**: Requerida.
* **Payload (JSON)**:
  ```json
  {
    "muscular_groups": ["pecho", "tríceps"], // Requerido (mínimo 1)
    "intensity": "alta", // Requerido: baja, media, alta
    "duration_minutes": 60 // Opcional (si se omite, se calcula desde start_time)
  }
  ```
* **Respuesta Exitosa (`200 OK`)**: Devuelve el registro del entrenamiento finalizado.

#### `POST api/workouts/skip`
* **Descripción**: Registra que hoy **no se asistió** al entrenamiento planificado (*"No fui a entrenar"*). Marca el registro correspondiente como `skipped: true` y resetea las calorías quemadas del entrenamiento a 0.
* **Autenticación**: Requerida.

---

### 🍎 10. Catálogo de Alimentos

#### `GET api/foods`
* **Descripción**: Devuelve la colección de todos los alimentos base disponibles en el sistema con sus respectivos alias para mapeos rápidos de búsqueda de ingredientes.
* **Autenticación**: Requerida.

---

## 💡 Notas de Arquitectura

El proyecto sigue una estructura limpia y desacoplada, separando los controladores HTTP de la lógica de negocio central mediante servicios de dominio y automatizaciones transparentes:
- **`MealParserService`**: Lógica de parseo semántico de lenguaje natural e interactuación estructural de ingredientes de recetas.
- **`NutritionalAssistantService`**: Orquesta la compilación y unificación de datos de hidratación, sueño, historial de comidas y entrenamiento para la IA.
- **`ReminderEngine`**: Servicio de motor reactivo de coaching que computa déficits y genera alertas de adherencia contextuales a través de la IA.
- **`WeeklyAuditService`**: Analiza matemáticamente y semánticamente la adherencia y progreso físico del usuario en periodos de 7 días.
- **`LlmService`**: Capa unificada que aísla las llamadas a las API de los proveedores de LLM, controlando las tolerancias a fallos de red, timeouts, y asegurando respuestas consistentes en JSON.
- **Observers (`MealObserver`, `WaterLogObserver`, `WorkoutObserver`)**: Lógica reactiva a nivel de base de datos que garantiza la consistencia del `DailyLog` y previene el desajuste de datos o desactualización (data drift).
