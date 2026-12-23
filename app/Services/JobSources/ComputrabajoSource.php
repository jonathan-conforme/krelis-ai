<?php

namespace App\Services\JobSources;

use App\Contracts\JobSource;
use App\DTOs\JobPostingDTO;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;

class ComputrabajoSource implements JobSource
{
    private const BASE_URL = 'https://ec.computrabajo.com';

    private const URLS = [
        'https://ec.computrabajo.com/empleos-de-informatica-y-telecom',
        'https://ec.computrabajo.com/empleos-de-informatica-y-telecom?p=2',
        'https://ec.computrabajo.com/empleos-de-informatica-y-telecom?p=3',
        'https://ec.computrabajo.com/trabajo-de-desarrollador',
        'https://ec.computrabajo.com/trabajo-de-programador',
        'https://ec.computrabajo.com/trabajo-de-sistemas',
        // Nuevas búsquedas para profesor / docente de informática
    'https://ec.computrabajo.com/trabajo-de-profesor-de-informatica',
    'https://ec.computrabajo.com/trabajo-de-docente-de-informatica',
    'https://ec.computrabajo.com/trabajo-de-profesor-de-computacion',
    'https://ec.computrabajo.com/trabajo-de-docente-de-computacion',
    ];

    public function name(): string
    {
        return 'computrabajo';
    }

    public function fetch(): array
    {
        $jobs = [];
        $seenUrls = [];

        foreach (self::URLS as $url) {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept-Language' => 'es-EC,es;q=0.9',
            ])->timeout(15)->get($url);

            if ($response->failed()) {
                continue;
            }

            $dom = new DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $response->body());
            $xpath = new DOMXPath($dom);

            $articles = $xpath->query('//article[contains(@class, "box_offer")]');

            if (! $articles) {
                continue;
            }

            foreach ($articles as $article) {
                $titleNode = $xpath->query('.//h2//a[contains(@class, "js-o-link")]', $article)?->item(0);
                if (! $titleNode) {
                    continue;
                }

                $title = trim($titleNode->textContent);
                $href = $titleNode->getAttribute('href');
                // Quitamos el #lc=... para evitar duplicados de la misma oferta
                $cleanHref = strtok($href, '#') ?: $href;
                $jobUrl = str_starts_with($cleanHref, 'http') ? $cleanHref : self::BASE_URL . $cleanHref;

                if (isset($seenUrls[$jobUrl])) {
                    continue;
                }
                $seenUrls[$jobUrl] = true;

                $companyNode = $xpath->query('.//p[contains(@class, "fs16")]//a', $article)?->item(0);
                $company = $companyNode ? trim($companyNode->textContent) : null;

                // En Computrabajo la ubicación real suele ir en el span/p debajo de la empresa o con clase mb5
                $locationNode = $xpath->query('.//p[contains(@class, "mb5")]//span', $article)?->item(0)
                    ?? $xpath->query('.//p[contains(@class, "fs16") and not(.//a)]', $article)?->item(0);
                $location = $locationNode ? trim($locationNode->textContent) : 'Ecuador';

                // Si por algún cambio de HTML solo capturó una fecha, extraemos la ciudad desde la URL (...-en-quito-...)
                if (preg_match('/^(hace|ayer|hoy|\d+\s+de\s+)/i', $location)) {
                    if (preg_match('/-en-([a-z-]+)-[A-F0-9]{16,}/i', $cleanHref, $matches)) {
                        $city = ucwords(str_replace('-', ' ', $matches[1]));
                        $location = "{$city}, Ecuador";
                    } else {
                        $location = 'Ecuador';
                    }
                } elseif (! str_contains(mb_strtolower($location), 'ecuador')) {
                    $location .= ', Ecuador';
                }

                $haystack = mb_strtolower($title . ' ' . $location . ' ' . $cleanHref);
                $isRemote = str_contains($haystack, 'remoto')
                    || str_contains($haystack, 'teletrabajo')
                    || str_contains($haystack, 'remote');

                $jobs[] = new JobPostingDTO(
                    title: $title,
                    company: $company,
                    location: $location,
                    remote: $isRemote,
                    url: $jobUrl,
                    source: 'computrabajo',
                    postedAt: CarbonImmutable::now(),
                );
            }
        }

        return $jobs;
    }
}
