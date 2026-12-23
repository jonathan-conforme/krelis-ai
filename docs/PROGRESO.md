# Bitácora de Progreso y MVP — Asistente Personal Yonaté

Registro técnico del estado de desarrollo de **Yonaté** dentro de `aquarutatech-leads`, alineado con el Documento Maestro (MVP) y las restricciones de hardware del equipo.

---

## 1. Resumen Ejecutivo

- **Estado actual:** MVP núcleo operativo de extremo a extremo (chat conversacional + orquestación multi-IA + memoria persistente + control seguro de Windows 11 con confirmación explícita en UI).
- **Motor IA activo:** Groq (`qwen/qwen3.8-27b`) configurado como proveedor principal rápido y gratuito.
- **Hardware objetivo:** Windows 11 · AMD Ryzen 5 3500U (4C/8H) · 8 GB RAM físicos (~5.95 GB utilizables) · ~51 GB libres en disco.
- **Presupuesto:** $0 (herramientas gratuitas, capas free-tier y ejecución local).

---

## 2. Mapa General del MVP (Lo que llevo vs. Lo que falta)

| Módulo del MVP | Estado | Lo que ya está construido | Lo que hace falta |
| :--- | :--- | :--- | :--- |
| **0. Base Técnica y Entorno** | Completado | Laravel 12.69.3, PHP 8.2.12, React 19.0.0, Inertia 2.0, Tailwind 4.0.8, MySQL configurado, `.env` protegido en `.gitignore` y Python 3.15.2 instalado globalmente en Windows. | Crear entorno virtual (`venv`) aislado cuando se desarrollen scripts auxiliares en Python. |
| **1 y 2. Interfaz y Backend (`/jarvis`)** | Completado | Vista React en `resources/js/pages/jarvis/index.tsx` (historial de hilos, chat central y panel de recuerdos) conectada a `App\Http\Controllers\IA\JarvisController`. | Añadir atajos rápidos en la UI para las acciones más usadas. |
| **3. Sistema de Proveedores IA** | En progreso | `AIManager` operativo con selector en tiempo real (`GroqProvider` activo, `GeminiProvider` configurado y estructura lista para `OllamaProvider`). | Instalar **Ollama** en Windows (`irm https://ollama.com/install.ps1 \| iex` en PowerShell) y descargar un modelo liviano (`<= 1.5B`, como `qwen2.5:1.5b`) para respaldo offline. |
| **4. Agente Principal Yonaté** | Completado | `AgenteJarvisService` con limpieza de etiquetas `<think>`, extracción de propuestas `[ACCION_PC]` y reinyección del historial de acciones para mantener consistencia en conversaciones multi-turno. | Soportar propuestas múltiples o encadenadas dentro de una misma respuesta. |
| **5. Sistema de Memoria** | Completado | `MemoriaService` y modelos `JarvisConversacion`, `JarvisMensaje` (con cast `array` en `metadatos`) y `JarvisMemoria` (recuerdos por categoría inyectados en el prompt del sistema). | Implementar filtrado o búsqueda inteligente de recuerdos por contexto cuando crezca la base. |
| **6. Planificador de Tareas** | Pendiente | Base de Laravel Scheduler disponible en el proyecto. | Crear tareas programadas o recordatorios ejecutables y consultables desde el chat. |
| **7 y 8. Herramientas y Confirmaciones** | Operativo (Base) | `ControlPcService` con lista blanca estricta, entorno aislado de `System32` y tarjetas interactivas (`pendiente`, `ejecutada`, `rechazada`, `error`) con botones **Confirmar** y **Cancelar**. | Ampliar la lista blanca con Git Bash, comandos seguros de Git, lectura de logs de Laravel y monitoreo de procesos/disco. |
| **9. Integración de Voz** | Pendiente | Python 3.15.2 disponible globalmente en el sistema. | Integrar entrada de voz (`Whisper.cpp` o Web Speech API) y síntesis de voz local gratuita (`Piper`). |
| **10 y 11. Automatizaciones e Integración PC** | Pendiente | Apertura individual de aplicaciones y ejecución de Artisan aprobadas por el usuario. | Crear rutinas compuestas bajo una sola confirmación (ej. *"Modo desarrollo"* abre VS Code + Git Bash + navegador en localhost). |

---

## 3. Detalle Técnico de lo Completado

### Endpoints Activos (`routes/web.php` → `JarvisController`)
- `GET /jarvis` (`jarvis.index`): carga la vista principal, conversaciones, historial activo y recuerdos.
- `POST /jarvis/mensaje` (`jarvis.mensaje`): procesa el mensaje del usuario con el proveedor seleccionado y detecta propuestas `[ACCION_PC]`.
- `POST /jarvis/mensajes/{mensaje}/accion` (`jarvis.mensajes.accion`): aprueba o rechaza una acción pendiente guardada en `metadatos`.
- `POST /jarvis/memoria` (`jarvis.memoria`): registra nuevos recuerdos persistentes por categoría (`general`, `proyecto`, `preferencia`, `perfil`).
- `DELETE /jarvis/conversaciones/{conversacion}` (`jarvis.conversaciones.destroy`): elimina un hilo de conversación.

### Acciones Operativas en `ControlPcService.php`
- `estado_sistema`: consulta memoria física y virtual mediante `C:\Windows\System32\systeminfo.exe` con limpieza UTF-8.
- `abrir_aplicacion`: inicia aplicaciones permitidas (`vscode`, `chrome`, `explorador`, `calculadora`, `bloc_notas`, `terminal`).
- `abrir_url`: abre enlaces validados con `http://` o `https://` en el navegador predeterminado.
- `ejecutar_artisan`: ejecuta comandos seguros del proyecto (`route:list`, `optimize:clear`, `config:clear`, `cache:clear`, `migrate:status`).

---

## 4. Lista de Tareas Pendientes (Orden Recomendado)

### Fase 1 — Ampliar Control de PC y Diagnóstico (Corto Plazo)
- [ ] **Agregar Git Bash:** registrar `'git_bash' => 'C:\\Program Files\\Git\\git-bash.exe'` en `\$aplicacionesPermitidas` de `ControlPcService.php`.
- [ ] **Acción `ejecutar_git`:** permitir subcomandos seguros de solo lectura (`git status`, `git log -n 5 --oneline`, `git branch`) con confirmación en tarjeta.
- [ ] **Acción `leer_logs`:** leer las últimas 40 líneas de `storage/logs/laravel.log` para diagnosticar errores directamente desde el chat.
- [ ] **Acción `ver_procesos` / `espacio_disco`:** consultar procesos activos (`php.exe`, `node.exe`, `mysqld.exe`) y espacio libre en `C:` mediante comandos nativos de Windows.

### Fase 2 — Respaldo Offline Local (Mediano Plazo)
- [ ] **Instalar Ollama:** ejecutar `irm https://ollama.com/install.ps1 | iex` desde PowerShell en Windows.
- [ ] **Modelo ligero:** descargar `qwen2.5:1.5b` (`ollama pull qwen2.5:1.5b`) y verificar su funcionamiento sin Internet desde el selector de proveedores de `/jarvis`.

### Fase 3 — Rutinas, Planificador y Voz (Mediano / Largo Plazo)
- [ ] **Rutinas compuestas (`ejecutar_rutina`):** permitir que una sola confirmación ejecute varias acciones permitidas en secuencia (ej. *"Modo trabajo"*).
- [ ] **Planificador de tareas:** conectar Laravel Scheduler para recordatorios y verificaciones periódicas.
- [ ] **Voz bidireccional:** implementar transcripción de voz (`Whisper.cpp` o Web Speech API) y síntesis de voz local (`Piper`).
