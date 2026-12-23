<?php

namespace App\Console\Commands;

use App\Jobs\RecolectarEnlacesFutbolJob;
use App\Models\FootballSearchRule;
use Illuminate\Console\Command;

class RecolectarEnlacesFutbolCommand extends Command
{
    protected $signature = 'football:recolectar
                            {--regla= : ID de una regla específica}
                            {--cantidad=10 : Número de resultados por regla}
                            {--sync : Ejecutar de inmediato sin pasar por la cola}';

    protected $description = 'Recolecta enlaces de fútbol desde Serper según las reglas activas';

    public function handle(): int
    {
        $cantidad = max(1, min(20, (int) $this->option('cantidad')));
        $reglaId = $this->option('regla');

        $query = FootballSearchRule::query()->activas();

        if ($reglaId !== null && $reglaId !== '') {
            $query->where('id', (int) $reglaId);
        }

        $reglas = $query->orderBy('ultima_ejecucion_at')->get();

        if ($reglas->isEmpty()) {
            $this->warn('No hay reglas activas para ejecutar.');
            return self::SUCCESS;
        }

        foreach ($reglas as $regla) {
            if ($this->option('sync')) {
                RecolectarEnlacesFutbolJob::dispatchSync($regla->id, $cantidad);
                $this->info("Ejecutada regla #{$regla->id}: {$regla->nombre}");
            } else {
                RecolectarEnlacesFutbolJob::dispatch($regla->id, $cantidad);
                $this->line("Encolada regla #{$regla->id}: {$regla->nombre}");
            }
        }

        return self::SUCCESS;
    }
}
