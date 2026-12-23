<!-- ══════════════════ CABECERA ══════════════════ -->
<p align="center">
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:0f172a,50:0f766e,100:14b8a6&height=180&section=header&text=aquarutatech-leads&fontColor=ffffff&fontSize=42&fontAlignY=36&desc=Plataforma%20Laravel%2012%20%2B%20React%2019%20%C2%B7%20Asistente%20Personal%20Yonat%C3%A9%20IA&descSize=16&descAlignY=58&animation=fadeIn" alt="aquarutatech-leads — Yonaté IA" />
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.69-FF2D20?style=for-the-badge&logo=laravel&logoColor=white&labelColor=0F172A" alt="Laravel 12.69" />
  <img src="https://img.shields.io/badge/React-19.0-61DAFB?style=for-the-badge&logo=react&logoColor=black&labelColor=0F172A" alt="React 19" />
  <img src="https://img.shields.io/badge/Inertia-2.0-9553E9?style=for-the-badge&logo=inertia&logoColor=white&labelColor=0F172A" alt="Inertia 2.0" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-4.0-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white&labelColor=0F172A" alt="Tailwind CSS 4" />
  <img src="https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white&labelColor=0F172A" alt="PHP 8.2" />
  <img src="https://img.shields.io/badge/Python-3.15-3776AB?style=for-the-badge&logo=python&logoColor=white&labelColor=0F172A" alt="Python 3.15" />
</p>

<p align="center">
  <a href="#-01-arquitectura-modular"><img src="https://img.shields.io/badge/%F0%9F%A7%A0%20Arquitectura-14B8A6?style=for-the-badge&labelColor=0F172A" alt="Arquitectura" /></a>
  <a href="#-02-seguridad-y-control-de-pc"><img src="https://img.shields.io/badge/%F0%9F%9B%A1%EF%B8%8F%20Lista%20Blanca-0F766E?style=for-the-badge&labelColor=0F172A" alt="Seguridad" /></a>
  <a href="#-03-progreso-y-hoja-de-ruta"><img src="https://img.shields.io/badge/%F0%9F%93%8B%20Progreso%20y%20Pendientes-84CC16?style=for-the-badge&labelColor=0F172A" alt="Progreso" /></a>
</p>

---

<!-- ══════════════════ INTRO ══════════════════ -->
<h3 align="center">Aplicación web full-stack en Laravel 12 + React 19 que integra gestión de leads, radar deportivo y a <code>Yonaté</code>, un asistente personal de IA con control seguro sobre Windows 11.</h3>

<p align="center">
  Orquestación multi-proveedor (Groq, Gemini, Ollama), memoria persistente en MySQL<br />
  y ejecución de comandos locales mediante lista blanca con confirmación explícita en pantalla.
</p>

<p align="center">
  <sub>Multi-Proveedor IA · Memoria Persistente · Control de PC con Lista Blanca · Confirmación Humana · Presupuesto \$0</sub>
</p>

<br />

<!-- ══════════════════ INICIO RÁPIDO ══════════════════ -->
<table align="center">
  <tr>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Levantar%20Entorno-14B8A6?style=for-the-badge&logo=laravel&logoColor=white" alt="" /><br /><br />
      <b>Servidor local</b><br />
      <code>php artisan serve</code><br />
      <code>npm run dev</code><br /><br />
      <sub>Abre el panel del asistente en<br /><a href="http://127.0.0.1:8000/jarvis">http://127.0.0.1:8000/jarvis</a></sub>
    </td>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Limpiar%20Cach%C3%A9-84CC16?style=for-the-badge&logo=probot&logoColor=white" alt="" /><br /><br />
      <b>Diagnóstico rápido</b><br />
      <code>php artisan config:clear</code><br />
      <code>php artisan route:clear</code><br /><br />
      <sub>Refresca rutas <code>jarvis.*</code> y<br />configuración de proveedores IA</sub>
    </td>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Hardware%20Objetivo-0F766E?style=for-the-badge&logo=windows&logoColor=white" alt="" /><br /><br />
      <b>Windows 11 · 8 GB RAM</b><br />
      <code>Ryzen 5 3500U</code> · <code>~51 GB libres</code><br /><br />
      <sub>Groq como motor principal para<br />conservar memoria RAM local</sub>
    </td>
  </tr>
</table>

<br />

---

<!-- ══════════════════ 01 ARQUITECTURA ══════════════════ -->

## <img src="https://img.shields.io/badge/-01-14B8A6?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Arquitectura Modular

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>Orquestación y Proveedores de IA</h3>
      <p><code>AgenteJarvisService</code> coordina el contexto de conversación, inyecta recuerdos activos y enruta peticiones a través de <code>AIManager</code> hacia <b>Groq</b> (principal actual con <code>qwen/qwen3.8-27b</code>), <b>Gemini</b> o <b>Ollama</b> (local).</p>
      <p>
        <img src="https://img.shields.io/badge/AIManager-Multi--LLM-0F172A?style=flat-square" alt="" />
        <img src="https://img.shields.io/badge/Groq-qwen3.8--27b-0F172A?style=flat-square" alt="" />
        <img src="https://img.shields.io/badge/MemoriaService-MySQL-0F172A?style=flat-square" alt="" />
      </p>
    </td>
    <td width="50%" valign="top">
      <h3>Control de Sistema y Confirmación UI</h3>
      <p>Cuando Yonaté propone una acción local, emite una etiqueta estructurada <code>[ACCION_PC]</code>. El backend la valida contra <code>ControlPcService</code>, la guarda en <code>metadatos</code> como <code>pendiente</code> y React muestra una tarjeta con botones <b>Confirmar</b> y <b>Cancelar</b>.</p>
      <p>
        <img src="https://img.shields.io/badge/ControlPcService-Whitelist-0F172A?style=flat-square" alt="" />
        <img src="https://img.shields.io/badge/React_19-Confirmation_Card-0F172A?style=flat-square" alt="" />
        <img src="https://img.shields.io/badge/Windows_11-System32_Safe-0F172A?style=flat-square" alt="" />
      </p>
    </td>
  </tr>
</table>

```text
app/
  Http/Controllers/IA/
    JarvisController.php          # Endpoints: index, mensaje, memoria, acciones, conversaciones
  Models/
    JarvisConversacion.php        # Hilos de chat por usuario
    JarvisMensaje.php             # Mensajes, tokens y metadatos JSON (accion_pc)
    JarvisMemoria.php             # Recuerdos persistentes categorizados
  Services/
    AI/
      AgenteJarvisService.php     # Cerebro principal, parser [ACCION_PC] y resolución de acciones
      Providers/                  # AIManager, GroqProvider, GeminiProvider, OllamaProvider
    Memory/
      MemoriaService.php          # Gestión de historial, conversaciones y memorias activas
    System/
      ControlPcService.php        # Ejecución segura en Windows 11 bajo lista blanca estricta
resources/js/pages/jarvis/
  index.tsx                       # Interfaz conversacional, selector de motor IA, memoria y tarjetas PC
```

<br />

---

<!-- ══════════════════ 02 SEGURIDAD ══════════════════ -->

## <img src="https://img.shields.io/badge/-02-84CC16?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Seguridad y Control de PC

<table align="center">
  <tr>
    <td align="center" width="25%">
      <b>Lista Blanca</b><br /><sub>Solo acciones y apps<br />registradas explícitamente</sub>
    </td>
    <td align="center" width="25%">
      <b>Confirmación Manual</b><br /><sub>Ningún comando corre<br />sin clic en <b>Confirmar</b></sub>
    </td>
    <td align="center" width="25%">
      <b>Entorno Aislado</b><br /><sub>Rutas explícitas a<br /><code>C:\Windows\System32</code></sub>
    </td>
    <td align="center" width="25%">
      <b>Secretos en .env</b><br /><sub>Claves API fuera de Git<br />y sin exposición externa</sub>
    </td>
  </tr>
</table>

| Acción permitida | Descripción | Parámetros aceptados |
| :--- | :--- | :--- |
| `abrir_aplicacion` | Inicia programas autorizados en Windows 11 | `vscode`, `chrome`, `explorador`, `calculadora`, `bloc_notas`, `terminal` |
| `abrir_url` | Abre enlaces `http://` o `https://` en el navegador | `{"url": "https://..."}` |
| `estado_sistema` | Consulta memoria física y virtual mediante `systeminfo.exe` | `{}` |
| `ejecutar_artisan` | Ejecuta comandos seguros de mantenimiento en Laravel | `route:list`, `optimize:clear`, `config:clear`, `cache:clear`, `migrate:status` |

<br />

---

<!-- ══════════════════ 03 PROGRESO Y HOJA DE RUTA ══════════════════ -->

## <img src="https://img.shields.io/badge/-03-0F766E?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Progreso y Hoja de Ruta

### Completado hasta ahora

- **Entorno y Base:** Laravel 12.69.3, PHP 8.2.12, React 19, Inertia 2.0, Tailwind 4, MySQL configurado, `.env` protegido en `.gitignore` y Python 3.15.2 instalado globalmente en Windows.
- **Interfaz y Backend (`/jarvis`):** Chat conversacional en `resources/js/pages/jarvis/index.tsx` conectado a `JarvisController` (`index`, `mensaje`, `mensajes/{mensaje}/accion`, `memoria`, `conversaciones/{conversacion}`).
- **Orquestación Multi-IA:** `AIManager` operativo con cambio de motor en vivo (Groq `qwen/qwen3.8-27b` activo como principal, Gemini y estructura lista para Ollama).
- **Memoria Persistente:** `MemoriaService` guardando conversaciones, mensajes y recuerdos categorizados (`general`, `proyecto`, `preferencia`, `perfil`) inyectados en el prompt del sistema.
- **Control Seguro de Windows 11:** `ControlPcService` con lista blanca estricta, entorno `System32` aislado y tarjetas de confirmación interactivas (`pendiente`, `ejecutada`, `rechazada`, `error`) con reinyección de historial para encadenar acciones.

### Pendiente (Próximos Pasos)

- [ ] **Ampliar lista blanca de apps y Git (Corto plazo):** añadir `git_bash` (`C:\Program Files\Git\git-bash.exe`) a `\$aplicacionesPermitidas` y crear la acción `ejecutar_git` para comandos seguros (`git status`, `git log -n 5 --oneline`, `git branch`).
- [ ] **Diagnóstico avanzado del proyecto y PC (Corto plazo):** añadir acciones en `ControlPcService` para leer últimas líneas de `storage/logs/laravel.log`, revisar procesos activos (`php.exe`, `node.exe`, `mysqld.exe`) y consultar espacio libre en disco.
- [ ] **IA Local Offline con Ollama (Mediano plazo):** instalar Ollama en Windows desde PowerShell (`irm https://ollama.com/install.ps1 | iex`) y descargar un modelo ligero (`<= 1.5B`, como `qwen2.5:1.5b`) como respaldo sin Internet.
- [ ] **Voz y Rutinas Automatizadas (Mediano/Largo plazo):** integrar reconocimiento de voz (`Whisper.cpp` o Web Speech API), síntesis de voz local gratuita (`Piper`) y rutinas compuestas bajo una sola confirmación (ej. *"Modo desarrollo"*).

<p align="center">
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:0f172a,50:0f766e,100:14b8a6&height=90&section=footer" alt="" />
</p>
