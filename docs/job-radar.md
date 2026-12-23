# Job Radar

Módulo aislado dentro de `aquarutatech-leads` para recolectar, filtrar, deduplicar y notificar ofertas de trabajo.

## 1. Configurar Bot de Telegram
1. Abre `@BotFather` en Telegram y envía `/newbot`.
2. Copia el token que te entrega (`JOBRADAR_TELEGRAM_TOKEN`).
3. Envíale un mensaje a tu bot.
4. Abre `https://api.telegram.org/bot<TU_TOKEN>/getUpdates` y copia `message.chat.id` (`JOBRADAR_TELEGRAM_CHAT_ID`).

## 2. Variables de entorno (`.env`)
- `JOBRADAR_TELEGRAM_TOKEN`
- `JOBRADAR_TELEGRAM_CHAT_ID`
- `JOBRADAR_MIN_SCORE` (default `40`)

## 3. Correr en local
- `php artisan migrate`
- `php artisan jobs:fetch --sync` (trae ofertas y notifica)
- `php artisan schedule:work` (scheduler diario a las 07:00 America/Guayaquil)

## 4. Agregar una fuente nueva
1. Crea una clase en `app/Services/JobSources/` que implemente `App\Contracts\JobSource`.
2. Agrégala al `match` de `FetchJobsFromSource::resolveSource()`.
3. Agrega su nombre a `FetchJobsCommand::SOURCES`.

## 5. Despliegue gratis con GitHub Actions + Postgres
El workflow `.github/workflows/jobs-fetch.yml` corre a las `12:00 UTC` (07:00 Guayaquil).
Como GitHub Actions no persiste SQLite entre ejecuciones, usa un Postgres gratuito (por ejemplo **Neon** o **Supabase**) y carga estos secrets en GitHub:
- `APP_KEY`
- `DB_URL` (connection string de Postgres)
- `JOBRADAR_TELEGRAM_TOKEN`
- `JOBRADAR_TELEGRAM_CHAT_ID`
- `JOBRADAR_MIN_SCORE`

Para el panel web (`/jobs`), la opción más simple es correrlo local o en cualquier hosting PHP con Docker/Laravel (por ejemplo **Render** o **Railway** como alternativas rápidas). Revisa sus planes actuales antes de desplegar.

## 6. Decisiones y suposiciones
- Se usa `select` nativo estilizado con Tailwind para el cambio rápido de estado en la tabla (sin dependencias extra).
- `FetchJobsCommand` usa `dispatchSync` cuando recibe `--sync` para que las ofertas nuevas estén listas en el mismo proceso antes de notificar.
- En `FetchJobsFromSource`, si una oferta ya existe por `hash`, solo se actualizan `score`, `category` y `posted_at`, preservando `status` y `notes`.
