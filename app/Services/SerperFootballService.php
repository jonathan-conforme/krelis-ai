<?php

namespace App\Services;

use App\Models\FootballLink;
use App\Models\FootballSearchRule;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SerperFootballService
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.serper.key');
        $this->baseUrl = rtrim((string) config('services.serper.base_url', 'https://google.serper.dev'), '/');
    }

    /**
     * Ejecuta una regla en Serper y guarda enlaces nuevos en la base de datos.
     *
     * @return array{consultados: int, guardados: int, duplicados: int}
     *
     * @throws RequestException|RuntimeException
     */
    public function recolectarPorRegla(FootballSearchRule $regla, int $numResultados = 10): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Falta configurar SERPER_API_KEY en el entorno.');
        }

        $payload = array_filter([
            'q' => $regla->consulta,
            'gl' => $regla->pais ?: null,
            'hl' => $regla->idioma ?: null,
            'tbs' => $regla->rango_fechas ?: null,
            'num' => $numResultados,
        ], fn ($valor) => $valor !== null && $valor !== '');

        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout(20)
            ->post("{$this->baseUrl}/search", $payload)
            ->throw();

        $resultados = $response->json('organic', []);
        if (! is_array($resultados)) {
            $resultados = [];
        }

        $consultados = 0;
        $guardados = 0;
        $duplicados = 0;
        $ahora = now();

        $dominiosExcluidos = [
            'google.com',
            'yelp.com',
        ];

        $palabrasVerFutbol = [
            'ver futbol',
            'ver fútbol',
            'futbol en vivo',
            'fútbol en vivo',
            'partido en vivo',
            'en vivo',
            'transmision',
            'transmisión',
            'streaming',
            'canal',
            'horario',
            'rojadirecta',
            'minuto a minuto',
        ];

        $palabrasExcluir = [
            'fichaje',
            'lesion',
            'lesión',
            'camiseta',
            'zapatillas',
            'apuesta',
            'pronostico',
            'pronóstico',
            'pcr',
            'sushi',
        ];

        foreach ($resultados as $item) {
            if (! is_array($item) || empty($item['link'])) {
                continue;
            }

            $consultados++;

            $urlLimpia = $this->normalizarUrl((string) $item['link']);
            $urlHash = hash('sha256', $urlLimpia);

            if (FootballLink::where('url_hash', $urlHash)->exists()) {
                $duplicados++;
                continue;
            }

            $dominio = parse_url($urlLimpia, PHP_URL_HOST) ?: 'desconocido';
            $dominio = preg_replace('/^www\./i', '', strtolower($dominio)) ?: 'desconocido';

            if (in_array($dominio, $dominiosExcluidos, true)) {
                continue;
            }

            $titulo = trim((string) ($item['title'] ?? 'Enlace de fútbol'));
            $resumen = isset($item['snippet']) ? trim((string) $item['snippet']) : null;

            $textoAnalizar = strtolower(
                $titulo . ' ' . ($resumen ?? '') . ' ' . $urlLimpia . ' ' . $dominio
            );

            $esParaVer = false;
            foreach ($palabrasVerFutbol as $palabra) {
                if (str_contains($textoAnalizar, $palabra)) {
                    $esParaVer = true;
                    break;
                }
            }

            $tieneExcluida = false;
            foreach ($palabrasExcluir as $excluida) {
                if (str_contains($textoAnalizar, $excluida)) {
                    $tieneExcluida = true;
                    break;
                }
            }

            if (! $esParaVer || $tieneExcluida) {
                continue;
            }

            FootballLink::create([
                'regla_busqueda_id' => $regla->id,
                'titulo' => mb_substr($titulo !== '' ? $titulo : 'Enlace de fútbol', 0, 255),
                'url' => $urlLimpia,
                'url_hash' => $urlHash,
                'dominio' => mb_substr($dominio, 0, 255),
                'resumen_texto' => $resumen !== '' ? $resumen : null,
                'categoria' => $regla->categoria ?: 'general',
                'es_favorito' => false,
                'archivado' => false,
                'encontrado_at' => $ahora,
            ]);

            $guardados++;
        }

        $regla->update([
            'ultima_ejecucion_at' => $ahora,
        ]);

        return [
            'consultados' => $consultados,
            'guardados' => $guardados,
            'duplicados' => $duplicados,
        ];
    }

    /**
     * Normaliza la URL eliminando parámetros típicos de seguimiento para mejorar la deduplicación.
     */
    public function normalizarUrl(string $url): string
    {
        $url = trim($url);
        $partes = parse_url($url);

        if ($partes === false || empty($partes['host'])) {
            return $url;
        }

        $esquema = strtolower($partes['scheme'] ?? 'https');
        $host = strtolower($partes['host']);
        $puerto = isset($partes['port']) ? ':' . $partes['port'] : '';
        $ruta = $partes['path'] ?? '/';
        $ruta = $ruta !== '/' ? rtrim($ruta, '/') : '/';

        $queryLimpia = '';
        if (! empty($partes['query'])) {
            parse_str($partes['query'], $params);
            $parametrosIgnorados = [
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
                'fbclid', 'gclid', 'igshid', 'si', 'ref', 'ref_src',
            ];

            foreach ($parametrosIgnorados as $ignorado) {
                unset($params[$ignorado]);
            }

            if (! empty($params)) {
                ksort($params);
                $queryLimpia = '?' . http_build_query($params);
            }
        }

        return "{$esquema}://{$host}{$puerto}{$ruta}{$queryLimpia}";
    }
}
