<?php

namespace App\Services\JobSources;

use App\Contracts\JobSource;
use App\DTOs\JobPostingDTO;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RemoteOkSource implements JobSource
{
    public function name(): string
    {
        return 'remoteok';
    }

    public function fetch(): array
    {
        try {
            $response = Http::timeout(15)
                ->retry(2, 500)
                ->withUserAgent((string) config('jobradar.user_agent'))
                ->get('https://remoteok.com/api');

            if (! $response->successful()) {
                return [];
            }

            $payload = $response->json();
            if (! is_array($payload) || count($payload) < 2) {
                return [];
            }

            // RemoteOK envía un objeto de metadatos legales en el índice 0
            $jobs = array_slice($payload, 1);
            $items = [];

            foreach ($jobs as $job) {
                if (! is_array($job) || empty($job['position']) || empty($job['url'])) {
                    continue;
                }

                $url = str_starts_with((string) $job['url'], 'http')
                    ? (string) $job['url']
                    : 'https://remoteok.com'.$job['url'];

                $items[] = new JobPostingDTO(
                    title: (string) $job['position'],
                    company: isset($job['company']) ? (string) $job['company'] : null,
                    location: isset($job['location']) && $job['location'] !== '' ? (string) $job['location'] : 'Remote',
                    remote: true,
                    url: $url,
                    source: $this->name(),
                    description: strip_tags((string) ($job['description'] ?? '')),
                    postedAt: ! empty($job['date'])
                        ? CarbonImmutable::parse($job['date'])
                        : null,
                );
            }

            return $items;
        } catch (Throwable $e) {
            Log::warning('JobRadar RemoteOkSource failed', ['error' => $e->getMessage()]);

            return [];
        }
    }
}
