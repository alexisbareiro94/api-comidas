# Guía de Configuración de la API Key de Google Gemini (1.5 Flash / 2.5 Flash)

Esta guía te guiará paso a paso sobre cómo obtener una clave de API gratuita de Google Gemini y configurarla de manera correcta en el entorno de tu backend Laravel (`.env`) para habilitar las recomendaciones del asistente nutricional y el historial inteligente.

---

## 📋 Requisitos Previos
1. Una cuenta de Google (Gmail).
2. El proyecto de Laravel configurado localmente.

---

## 🛠️ Paso 1: Obtener tu API Key Gratuita en Google AI Studio

1. **Ingresa a Google AI Studio:**
   Abre tu navegador y entra en [Google AI Studio](https://aistudio.google.com/).
2. **Inicia sesión con tu cuenta de Google:**
   Usa tu cuenta estándar de Gmail o Google Workspace.
3. **Crea tu API Key:**
   * Haz clic en el botón principal **"Get API key"** (ubicado arriba a la izquierda).
   * Haz clic en **"Create API key"**.
   * Puedes elegir crear la clave en un proyecto de Google Cloud existente o crear un proyecto nuevo de forma automática.
   * **Copia la clave generada** (se verá similar a `AIzaSy...`). Guárdala en un lugar seguro temporalmente.

---

## ⚙️ Paso 2: Configurar las Variables de Entorno en tu Archivo `.env`

1. Abre el archivo **`.env`** en la raíz de tu proyecto Laravel.
2. Añade las siguientes dos variables de entorno al final del archivo para apuntar a Gemini (puedes elegir **Gemini 1.5 Flash** o el nuevo **Gemini 2.5 Flash**):

```env
# ==============================================================================
# CONFIGURACIÓN DE GOOGLE GEMINI
# ==============================================================================
GEMINI_API_KEY="pega_aqui_tu_api_key_de_google_ai_studio"

# URL del Modelo (Por defecto apunta a Gemini 2.5 Flash, pero puedes usar 1.5 Flash cambiando la URL):
# Opción 1 (Gemini 1.5 Flash):
GEMINI_API_URL="https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent"

# Opción 2 (Gemini 2.5 Flash - Recomendado por velocidad y calidad):
# GEMINI_API_URL="https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent"
```

> [!IMPORTANT]
> Reemplaza `"pega_aqui_tu_api_key_de_google_ai_studio"` por tu API Key real de AI Studio (sin comillas si no contienen caracteres especiales, pero se recomienda ponerlas para evitar problemas de parseo).

---

## 🚀 Paso 3: Limpiar Caché de Configuración en Laravel

Para asegurar que Laravel lea las nuevas variables del archivo `.env` en lugar de una configuración antigua en caché, ejecuta los siguientes comandos en tu terminal desde la raíz del proyecto:

```bash
# Limpiar la caché de configuración
php artisan config:clear

# Opcional (si estás en producción, vuelve a cachear):
# php artisan config:cache
```

---

## 🧪 Paso 4: Validar el Funcionamiento de la API

### Opción A: Correr los Tests del Sistema
Para validar que el backend compile correctamente las llamadas y se conecte a la API de Gemini:
```bash
./vendor/bin/pest
```

### Opción B: Hacer una Consulta Real vía `curl` o Postman
Una vez levantado tu servidor de desarrollo (`php artisan serve`), puedes hacer una petición real al endpoint de preguntas libres que acabamos de crear para validar que la IA real responda con las 5 líneas estructuradas.

**Ejemplo de petición `POST /api/ask`:**
```bash
curl -X POST http://127.0.0.1:8000/api/ask \
     -H "Authorization: Bearer <pega_el_token_de_sanctum_aqui>" \
     -H "Content-Type: application/json" \
     -d '{
           "pregunta_usuario": "¿Me conviene desayunar avena con huevo hoy?",
           "hambre": "alta"
         }'
```

**Respuesta Esperada de la IA real (Texto Plano):**
```text
DECISION: SÍ - Excelente combinación pre-entrenamiento
HIDRATACION/SUPLEMENTOS: Agua 300ml
OPCION_COMIDA: Avena con Huevo - P:20 C:35 G:12 kcal:328 - Aporte completo
TIMING: Consumir 1 hora antes de entrenar
AJUSTE_DIARIO: Quedan 130g de proteína para alcanzar tu objetivo de 150g.
```

---

## 💡 Consejos Importantes
* **Seguridad:** Nunca subas tu archivo `.env` o tu API Key al repositorio de Git. El archivo `.gitignore` ya protege el `.env` por defecto.
* **Límites de Uso Gratuito:** El nivel gratuito de Google AI Studio en Gemini 1.5/2.5 Flash permite hasta **15 RPM (peticiones por minuto)** y **1,000 RPD (peticiones por día)**, lo cual es más que suficiente para pruebas locales, desarrollo de la tesis e integraciones iniciales.
