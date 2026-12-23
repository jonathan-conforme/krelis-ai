<?php

use App\DTOs\JobPostingDTO;
use App\Enums\ApplicationStatus;
use App\Enums\JobCategory;
use App\Jobs\FetchJobsFromSource;
use App\Models\JobPosting;
use App\Services\JobSources\JobFilter;
use Illuminate\Support\Facades\Http;

it('scores laravel junior remote higher and discards senior .net', function () {
    $filter = app(JobFilter::class);

    $good = $filter->evaluate(new JobPostingDTO(
        title: 'Junior Laravel + React Full Stack Developer',
        company: 'Acme',
        location: 'LATAM',
        remote: true,
        url: 'https://example.com/1',
        source: 'remotive',
    ));

    expect($good)->not->toBeNull()
        ->and($good['category'])->toBe(JobCategory::Fullstack)
        ->and($good['score'])->toBeGreaterThanOrEqual(70);

    $bad = $filter->evaluate(new JobPostingDTO(
        title: 'Senior .NET Developer (8+ years)',
        company: 'Legacy Corp',
        location: 'US',
        remote: false,
        url: 'https://example.com/2',
        source: 'remotive',
    ));

    expect($bad)->toBeNull();
});

it('classifies teaching jobs as Teaching', function () {
    $filter = app(JobFilter::class);

    $result = $filter->evaluate(new JobPostingDTO(
        title: 'Docente de Informática y Programación',
        company: 'Instituto Tech',
        location: 'Ecuador',
        remote: false,
        url: 'https://example.com/3',
        source: 'remotive',
    ));

    expect($result)->not->toBeNull()
        ->and($result['category'])->toBe(JobCategory::Teaching);
});

it('deduplicates and preserves status when running job twice', function () {
    Http::fake([
        'remotive.com/*' => Http::response([
            'jobs' => [[
                'title' => 'Junior Laravel Developer',
                'company_name' => 'Acme',
                'candidate_required_location' => 'Worldwide',
                'url' => 'https://remotive.com/jobs/123',
                'description' => 'PHP Laravel React',
                'publication_date' => now()->toIso8601String(),
            ]],
        ], 200),
    ]);

    FetchJobsFromSource::dispatchSync('remotive');
    $job = JobPosting::firstOrFail();
    $job->update(['status' => ApplicationStatus::Applied]);

    FetchJobsFromSource::dispatchSync('remotive');

    expect(JobPosting::count())->toBe(1)
        ->and($job->fresh()->status)->toBe(ApplicationStatus::Applied);
});

it('requires authentication for /jobs', function () {
    $this->get('/jobs')->assertRedirect('/login');
});
