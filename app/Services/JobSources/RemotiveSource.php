<?php

namespace App\Services\JobSources;

use App\Contracts\JobSource;
use App\DTOs\JobPostingDTO;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RemotiveSource implements JobSource
{
    public function name(): string
    {
        return 'remotive';
    }

    public function fetch(): array
    {
        $queries = config('jobradar.sources.remotive_queries', ['laravel']);
        $items = [];

        foreach ($queries as $search) {
            try {
                $response = Http::timeout(15)
                    ->retry(2, 500)
                    ->withUserAgent((string) config('jobradar.user_agent'))
                    ->get('https://remotive.com/api/remote-jobs', [
                        'search' => $search,
                    ]);

                if (! $response->successful()) {
                    continue;
                }

                $jobs = $response->json('jobs', []);
                foreach ($jobs as $job) {
                    if (empty($job['title']) || empty($job['url'])) {
                        continue;
                    }

                    $items[] = new JobPostingDTO(
                        title: (string) $job['title'],
                        company: isset($job['company_name']) ? (string) $job['company_name'] : null,
                        location: isset($job['candidate_required_location']) ? (string) $job['candidate_required_location'] : 'Remote',
                        remote: true,
                        url: (string) $job['url'],
                        source: $this->name(),
                        description: strip_tags((string) ($job['description'] ?? '')),
                        postedAt: ! empty($job['publication_date'])
                            ? CarbonImmutable::parse($job['publication_date'])
                            : null,
                    );
                }
            } catch (Throwable $e) {
                Log::warning('JobRadar RemotiveSource failed', [
                    'search' => $search,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $items;
    }
}
