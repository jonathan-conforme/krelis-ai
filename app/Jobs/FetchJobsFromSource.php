<?php

namespace App\Jobs;

use App\Contracts\JobSource;
use App\Enums\ApplicationStatus;
use App\Models\JobPosting;
use App\Services\JobSources\JobFilter;
use App\Services\JobSources\RemoteOkSource;
use App\Services\JobSources\RemotiveSource;
use App\Services\JobSources\WeWorkRemotelyRssSource;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\JobSources\LinkedInSource;
use App\Services\JobSources\ComputrabajoSource;
use InvalidArgumentException;

class FetchJobsFromSource implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $sourceName) {}

    public function handle(JobFilter $filter): void
    {
        $source = $this->resolveSource($this->sourceName);
        $dtos = $source->fetch();

        foreach ($dtos as $dto) {
            $evaluation = $filter->evaluate($dto);
            if ($evaluation === null) {
                continue;
            }

            $hash = $dto->hash();
            $existing = JobPosting::where('hash', $hash)->first();

            if ($existing) {
                // No pisar status ni notes de ofertas existentes
                $existing->update([
                    'score' => $evaluation['score'],
                    'category' => $evaluation['category'],
                    'posted_at' => $dto->postedAt ?? $existing->posted_at,
                ]);

                continue;
            }

            JobPosting::create([
                'hash' => $hash,
                'title' => $dto->title,
                'company' => $dto->company,
                'location' => $dto->location,
                'remote' => $dto->remote,
                'url' => $dto->url,
                'source' => $dto->source,
                'category' => $evaluation['category'],
                'score' => $evaluation['score'],
                'status' => ApplicationStatus::New,
                'posted_at' => $dto->postedAt,
            ]);
        }
    }

    private function resolveSource(string $name): JobSource
    {
        return match ($name) {
            'remotive' => app(RemotiveSource::class),
            'remoteok' => app(RemoteOkSource::class),
            'weworkremotely' => app(WeWorkRemotelyRssSource::class),
            'computrabajo' => app(ComputrabajoSource::class),
            'linkedin' => app(LinkedInSource::class),
            default => throw new InvalidArgumentException("Fuente desconocida: {$name}"),
        };
    }
}
