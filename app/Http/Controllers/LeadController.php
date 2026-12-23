<?php

namespace App\Http\Controllers;

use App\Enums\LeadEstado;
use App\Http\Requests\SearchLeadsRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Models\Lead;
use App\Services\SerpApiMapsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class LeadController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('leads/index', [
            'leads' => Lead::query()->latest()->get(),
            'estados' => array_map(fn (LeadEstado $e) => $e->value, LeadEstado::cases()),
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead): RedirectResponse
    {
        $lead->update($request->validated());

        return back();
    }

    public function store(StoreLeadRequest $request): RedirectResponse
    {
        Lead::create([...$request->validated(), 'fuente' => 'manual']);

        return back();
    }

    public function search(SearchLeadsRequest $request, SerpApiMapsService $maps): RedirectResponse
{
    try {
        $result = $maps->search($request->validated('keyword'), $request->validated('ciudad'));
    } catch (RuntimeException $e) {
        return back()->withErrors(['search' => $e->getMessage()]);
    } catch (ConnectionException) {
        return back()->withErrors(['search' => 'No se pudo conectar con SerpApi. Intenta de nuevo en un momento.']);
    }

    return back()->with('search_result', $result);
}
}
