<?php

namespace App\Services\JobSources;

use App\Contracts\JobSource;
use App\DTOs\JobPostingDTO;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;

class LinkedInSource implements JobSource
{
    private const SEARCH_URL = 'https://www.linkedin.com/jobs-guest/jobs/api/seeMoreJobPostings/search';

    // Búsquedas separadas para Desarrollo / TI y Docencia
    private const QUERIES = [
        ['keywords' => 'desarrollador laravel', 'location' => 'Ecuador'],
        ['keywords' => 'full stack developer', 'location' => 'Ecuador'],
        ['keywords' => 'profesor informatica', 'location' => 'Ecuador'],
        ['keywords' => 'docente computacion', 'location' => 'Ecuador'],
    ];

    public function name(): string
    {
        return 'linkedin';
    }

    public function fetch(): array
    {
        $jobs = [];
        $seenUrls = [];
        $maxAgeDays = 2; // Solo vacantes de últimos 2 días

        foreach (self::QUERIES as $index => $query) {
            if ($index > 0) {
                sleep(2); // Pausa corta para evitar bloqueo por rate limit (HTTP 429)
            }

            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept-Language' => 'es-EC,es;q=0.9,en;q=0.8',
            ])->timeout(15)->get(self::SEARCH_URL, [
                'keywords' => $query['keywords'],
                'location' => $query['location'],
                'f_TPR' => 'r172800', // 172800s = 48 horas (cambia a r86400 para 24h)
                'sortBy' => 'DD',     // Ordenar por las más recientes primero
                'start' => 0,
            ]);

            if ($response->failed()) {
                continue;
            }

            $dom = new DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $response->body());
            $xpath = new DOMXPath($dom);

            $cards = $xpath->query('//li');

            if (! $cards) {
                continue;
            }

            foreach ($cards as $card) {
                $linkNode = $xpath->query('.//a[contains(@class, "base-card__full-link")]', $card)?->item(0);
                if (! $linkNode) {
                    continue;
                }

                $href = trim($linkNode->getAttribute('href'));
                $jobUrl = strtok($href, '?') ?: $href;

                if (isset($seenUrls[$jobUrl])) {
                    continue;
                }
                $seenUrls[$jobUrl] = true;

                $timeNode = $xpath->query('.//time', $card)?->item(0);
                $datetime = $timeNode?->getAttribute('datetime');
                $postedAt = $datetime
                    ? CarbonImmutable::parse($datetime)
                    : CarbonImmutable::now();

                // Doble filtro: ignorar si la fecha es más antigua de 2 días
                if ($postedAt->lt(CarbonImmutable::now()->subDays($maxAgeDays))) {
                    continue;
                }

                $titleNode = $xpath->query('.//h3[contains(@class, "base-search-card__title")]', $card)?->item(0);
                $title = $titleNode ? trim($titleNode->textContent) : '';
                if ($title === '') {
                    continue;
                }

                $companyNode = $xpath->query('.//h4[contains(@class, "base-search-card__subtitle")]', $card)?->item(0);
                $company = $companyNode ? trim($companyNode->textContent) : null;

                $locationNode = $xpath->query('.//span[contains(@class, "job-search-card__location")]', $card)?->item(0);
                $location = $locationNode ? trim($locationNode->textContent) : 'Ecuador';

                $haystack = mb_strtolower($title . ' ' . $location);
                $isRemote = str_contains($haystack, 'remoto')
                    || str_contains($haystack, 'remote')
                    || str_contains($haystack, 'teletrabajo');

                $jobs[] = new JobPostingDTO(
                    title: $title,
                    company: $company,
                    location: $location,
                    remote: $isRemote,
                    url: $jobUrl,
                    source: 'linkedin',
                    postedAt: $postedAt,
                );
            }
        }

        return $jobs;
    }
}
