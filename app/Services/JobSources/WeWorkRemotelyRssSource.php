<?php

namespace App\Services\JobSources;

use App\Contracts\JobSource;
use App\DTOs\JobPostingDTO;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeWorkRemotelyRssSource implements JobSource
{
    private const FEED_URL = 'https://weworkremotely.com/categories/remote-programming-jobs.rss';

    public function name(): string
    {
        return 'weworkremotely';
    }

    public function fetch(): array
    {
        try {
            $response = Http::timeout(15)
                ->retry(2, 500)
                ->withUserAgent((string) config('jobradar.user_agent'))
                ->get(self::FEED_URL);

            if (! $response->successful()) {
                return [];
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
            if ($xml === false || ! isset($xml->channel->item)) {
                return [];
            }

            $items = [];
            foreach ($xml->channel->item as $entry) {
                $rawTitle = trim((string) $entry->title);
                $url = trim((string) $entry->link);

                if ($rawTitle === '' || $url === '') {
                    continue;
                }

                // Formato típico WWR: "Company: Job Title"
                [$company, $title] = str_contains($rawTitle, ': ')
                    ? array_map('trim', explode(': ', $rawTitle, 2))
                    : [null, $rawTitle];

                $pubDate = trim((string) $entry->pubDate);

                $items[] = new JobPostingDTO(
                    title: $title,
                    company: $company,
                    location: trim((string) ($entry->region ?? 'Remote')) ?: 'Remote',
                    remote: true,
                    url: $url,
                    source: $this->name(),
                    description: strip_tags((string) ($entry->description ?? '')),
                    postedAt: $pubDate !== '' ? CarbonImmutable::parse($pubDate) : null,
                );
            }

            return $items;
        } catch (Throwable $e) {
            Log::warning('JobRadar WeWorkRemotelyRssSource failed', ['error' => $e->getMessage()]);

            return [];
        }
    }
}
