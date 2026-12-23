<?php

namespace App\Jobs;

use App\Models\FootballSearchRule;
use App\Services\SerperFootballService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecolectarEnlacesFutbolJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(
        public int $reglaId,
        public int $numResultados = 10,
    ) {}

    public function handle(SerperFootballService $servicio): void
    {
        $regla = FootballSearchRule::find($this->reglaId);

        if (! $regla || ! $regla->activa) {
            return;
        }

        $resumen = $servicio->recolectarPorRegla($regla, $this->numResultados);

        Log::info('Recolección de enlaces de fútbol completada', [
            'regla_id' => $regla->id,
            'consulta' => $regla->consulta,
            'resumen' => $resumen,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Falló RecolectarEnlacesFutbolJob', [
            'regla_id' => $this->reglaId,
            'error' => $exception->getMessage(),
        ]);
    }
}
