# CLAUDE.md — Contexto y Reglas del Proyecto `aquarutatech-leads` (Yonaté IA)

Este archivo define las reglas de arquitectura, seguridad, hardware y estilo de desarrollo para trabajar en este repositorio.

---

## 1. Descripción del Proyecto

`aquarutatech-leads` es una aplicación full-stack en **Laravel 12 + React 19 (Inertia.js)** que integra gestión de leads, radar deportivo y a **Yonaté**, un asistente personal de IA inspirado en JARVIS con memoria persistente en MySQL y control seguro de Windows 11 mediante lista blanca y confirmación explícita del usuario.

---

## 2. Entorno, Hardware y Restricciones

- **Sistema Operativo:** Windows 11 (terminal habitual: Git Bash / MINGW64).
- **CPU / RAM:** AMD Ryzen 5 3500U (4C/8H) · 8 GB RAM físicos (~5.95 GB utilizables por gráficos integrados Radeon Vega 8).
- **Almacenamiento:** ~51 GB libres.
- **Presupuesto:** \$0 (priorizar APIs con capa gratuita y herramientas open source).
- **Reglas de hardware:**
  - Usar **Groq** (`qwen/qwen3.8-27b`) como proveedor principal en nube para no saturar la RAM local.
  - Si se usa **Ollama** local, elegir únicamente modelos ligeros (`<= 1.5B`, como `qwen2.5:1.5b`).
  - Los subprocesos ejecutados desde PHP en Windows deben usar rutas explícitas a `C:\Windows\System32` y variables de entorno explícitas (`SystemRoot`, `WINDIR`, `PATH`), evitando depender de PowerShell/.NET cuando el servidor web no carga el perfil de usuario.

---

## 3. Stack Tecnológico

- **Backend:** PHP 8.2.12 · Laravel 12.69.3 · Inertia Laravel 2.0.28 · MySQL.
- **Frontend:** React 19.0.0 · Inertia React 2.0.3 · TypeScript · Tailwind CSS 4.0.8 · Vite 6.1.1 · Lucide React.
- **Herramientas globales:** Python 3.15.2 (usar `venv` aislado si se crean scripts Python).

---

## 4. Arquitectura del Módulo Yonaté (`/jarvis`)

```text
app/
  Http/Controllers/IA/
    JarvisController.php          # index, enviar_mensaje, resolver_accion, guardar_memoria, eliminar_conversacion
  Models/
    JarvisConversacion.php        # Conversaciones por usuario
    JarvisMensaje.php             # Mensajes con cast 'metadatos' => 'array'
    JarvisMemoria.php             # Recuerdos persistentes categorizados
  Services/
    AI/
      AgenteJarvisService.php     # Orquestador principal, parser [ACCION_PC] y reinyección de historial
      Providers/
        AIManager.php             # Selector y fallback de proveedores
        GroqProvider.php
        GeminiProvider.php
        OllamaProvider.php
    Memory/
      MemoriaService.php          # Historial de chat y memorias activas
    System/
      ControlPcService.php        # Ejecución en Windows 11 bajo lista blanca estricta
resources/js/pages/jarvis/
  index.tsx                       # UI conversacional, selector de IA, panel de memoria y tarjetas de confirmación
routes/
  web.php                         # Grupo prefix('jarvis')->name('jarvis.')
