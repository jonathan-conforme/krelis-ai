<?php

namespace App\Console\Commands;

use App\Jobs\FetchJobsFromSource;
use App\Models\JobPosting;
use App\Services\TelegramNotifier;
use Illuminate\Console\Command;

class FetchJobsCommand extends Command
{
    protected $signature = 'jobs:fetch {--sync : Ejecutar de forma síncrona sin cola}';

    protected $description = 'Recolecta ofertas de trabajo, las filtra, deduplica y notifica por Telegram.';

    private const SOURCES = ['remotive', 'remoteok', 'weworkremotely', 'computrabajo', 'linkedin'];

    public function handle(TelegramNotifier $notifier): int
    {
        foreach (self::SOURCES as $source) {
            if ($this->option('sync')) {
                $this->info("Procesando fuente: {$source}");
                FetchJobsFromSource::dispatchSync($source);
            } else {
                FetchJobsFromSource::dispatch($source);
            }
        }

        $unnotified = JobPosting::nuevas()
            ->whereNull('notified_at')
            ->orderByDesc('score')
            ->get();

        if ($unnotified->isNotEmpty()) {
            $sent = $notifier->sendSummary($unnotified);
            if ($sent) {
                JobPosting::whereIn('id', $unnotified->pluck('id'))
                    ->update(['notified_at' => now()]);
                $this->info("Notificadas {$unnotified->count()} ofertas por Telegram.");
            }
        } else {
            $this->info('No hay nuevas ofertas pendientes de notificación.');
        }

        return self::SUCCESS;
    }
}
