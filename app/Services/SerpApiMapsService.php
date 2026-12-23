<?php

namespace App\Services;

use App\Models\Lead;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SerpApiMapsService
{
    private const ENDPOINT = 'https://serpapi.com/search.json';

    /** @return array{nuevos:int, repetidos:int, sin_contacto:int, llamadas:int} */
    public function search(string $keyword, string $ciudad, int $maxPages = 3): array
    {
        $stats = ['nuevos' => 0, 'repetidos' => 0, 'sin_contacto' => 0, 'llamadas' => 0];

        for ($page = 0; $page < $maxPages; $page++) {
            $this->consumeQuota();

            $response = Http::timeout(40)->get(self::ENDPOINT, [
                'engine' => 'google_maps',
                'type' => 'search',
                'q' => "{$keyword} {$ciudad} Ecuador",
                'hl' => 'es',
                'start' => $page * 20,
                'api_key' => config('services.serpapi.key'),
            ]);

            $stats['llamadas']++;

            if ($response->failed()) {
                throw new RuntimeException($response->json('error') ?? 'Error al consultar SerpApi.');
            }

            $json = $response->json();

            // Si Google Maps encuentra un solo lugar, lo devuelve como place_results
            $items = $json['local_results']
                ?? (isset($json['place_results']) ? [$json['place_results']] : []);

            if (! $items) {
                break;
            }

            foreach ($items as $item) {
                $this->store($item, $ciudad, $stats);
            }

            if (empty($json['serpapi_pagination']['next'])) {
                break;
            }
        }

        return $stats;
    }

    private function store(array $item, string $ciudad, array &$stats): void
    {
        $telefono = Phone::normalize($item['phone'] ?? null);
        $website = $item['website'] ?? null;
        $facebook = null;

        // Muchas empresas pequeñas ponen su Facebook como "sitio web"
        if ($website && str_contains($website, 'facebook.com')) {
            $facebook = $website;
            $website = null;
        }

        if (! $telefono && ! $website && ! $facebook) {
            $stats['sin_contacto']++;

            return;
        }

        $placeId = $item['place_id'] ?? null;

        $existe = Lead::query()
            ->where(function ($q) use ($placeId, $telefono, $website, $facebook) {
                if ($placeId) {
                    $q->orWhere('place_id', $placeId);
                }
                if ($telefono) {
                    $q->orWhere('telefono', $telefono);
                }
                if ($website) {
                    $q->orWhere('website', $website);
                }
                if ($facebook) {
                    $q->orWhere('facebook', $facebook);
                }
            })
            ->exists();

        if ($existe) {
            $stats['repetidos']++;

            return;
        }

        Lead::create([
            'place_id' => $placeId,
            'nombre' => $item['title'] ?? 'Sin nombre',
            'telefono' => $telefono,
            'ciudad' => $ciudad,
            'direccion' => $item['address'] ?? null,
            'website' => $website,
            'facebook' => $facebook,
            'fuente' => 'serpapi',
        ]);

        $stats['nuevos']++;
    }

    /** Tope mensual propio para no gastar de más tu cupo gratis. */
    private function consumeQuota(): void
    {
        $key = 'serpapi_calls_'.now()->format('Y-m');

        Cache::add($key, 0, now()->endOfMonth());

        if (Cache::increment($key) > config('services.serpapi.monthly_limit')) {
            Cache::decrement($key);

            throw new RuntimeException('Llegaste al límite mensual de búsquedas que configuraste. Se reinicia el próximo mes.');
        }
    }
}
