<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\JobCategory;
use App\Http\Requests\UpdateJobPostingRequest;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Artisan;
use Inertia\Response;

class JobPostingController extends Controller
{
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $sortColumn = in_array($sort, ['posted_at', 'score'], true) ? $sort : 'score';
        $direction = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        $jobs = JobPosting::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $q = $request->string('q')->toString();
                $query->where(function ($sub) use ($q): void {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('company', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('location'), fn ($q) => $q->where('location', 'like', "%{$request->string('location')->toString()}%"))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->string('source')->toString()))
            ->when($request->filled('remote'), fn ($q) => $q->where('remote', $request->boolean('remote')))
            ->when($request->filled('min_score'), fn ($q) => $q->where('score', '>=', (int) $request->input('min_score')))
            ->orderBy($sortColumn, $direction)
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('jobs/index', [
            'jobs' => $jobs,
            'filters' => $request->only(['q', 'location', 'category', 'status', 'source', 'remote', 'min_score', 'sort', 'dir']),
            'statuses' => collect(ApplicationStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->values(),
            'categories' => collect(JobCategory::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ])->values(),
        ]);
    }

    public function update(UpdateJobPostingRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        $jobPosting->update($request->validated());

        return back();
    }

  public function fetch(): RedirectResponse
{
    Artisan::call('jobs:fetch', ['--sync' => true]);

    return back()->with('success', 'Vacantes actualizadas correctamente.');
}
}
