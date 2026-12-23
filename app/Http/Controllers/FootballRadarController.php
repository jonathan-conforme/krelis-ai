<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFootballSearchRuleRequest;
use App\Http\Requests\UpdateFootballLinkRequest;
use App\Http\Requests\UpdateFootballSearchRuleRequest;
use App\Jobs\RecolectarEnlacesFutbolJob;
use App\Models\FootballLink;
use App\Models\FootballSearchRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FootballRadarController extends Controller
{
    public function index(Request $request): Response
    {
        $buscar = trim((string) $request->string('buscar'));
        $categoria = (string) $request->string('categoria');
        $soloFavoritos = $request->boolean('favoritos');
        $verArchivados = $request->boolean('archivados');
        $reglaId = $request->integer('regla_id') ?: null;

        $enlaces = FootballLink::query()
            ->with('reglaBusqueda:id,nombre,consulta')
            ->when(! $verArchivados, fn ($q) => $q->where('archivado', false))
            ->when($verArchivados, fn ($q) => $q->where('archivado', true))
            ->when($soloFavoritos, fn ($q) => $q->where('es_favorito', true))
            ->when($categoria !== '' && $categoria !== 'todas', fn ($q) => $q->where('categoria', $categoria))
            ->when($reglaId !== null, fn ($q) => $q->where('regla_busqueda_id', $reglaId))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($sub) use ($buscar) {
                    $sub->where('titulo', 'like', "%{$buscar}%")
                        ->orWhere('dominio', 'like', "%{$buscar}%")
                        ->orWhere('resumen_texto', 'like', "%{$buscar}%")
                        ->orWhere('notas', 'like', "%{$buscar}%");
                });
            })
            ->orderByDesc('es_favorito')
            ->orderByDesc('encontrado_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $reglas = FootballSearchRule::query()
            ->withCount('enlaces')
            ->orderByDesc('activa')
            ->orderBy('nombre')
            ->get();

        return Inertia::render('FootballRadar/Index', [
            'enlaces' => $enlaces,
            'reglas' => $reglas,
            'filtros' => [
                'buscar' => $buscar,
                'categoria' => $categoria ?: 'todas',
                'favoritos' => $soloFavoritos,
                'archivados' => $verArchivados,
                'regla_id' => $reglaId,
            ],
        ]);
    }

    public function storeRule(StoreFootballSearchRuleRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['pais'] = $datos['pais'] ?: 'ec';
        $datos['idioma'] = $datos['idioma'] ?: 'es';
        $datos['activa'] = $datos['activa'] ?? true;

        $regla = FootballSearchRule::create($datos);

        if ($regla->activa) {
            RecolectarEnlacesFutbolJob::dispatch($regla->id);
        }

        return back()->with('success', 'Regla de búsqueda creada y enviada a recolección.');
    }

    public function updateRule(UpdateFootballSearchRuleRequest $request, FootballSearchRule $regla): RedirectResponse
    {
        $regla->update($request->validated());

        return back()->with('success', 'Regla de búsqueda actualizada.');
    }

    public function destroyRule(FootballSearchRule $regla): RedirectResponse
    {
        $regla->delete();

        return back()->with('success', 'Regla de búsqueda eliminada.');
    }

    public function recolectarAhora(Request $request): RedirectResponse
    {
        $reglaId = $request->integer('regla_id') ?: null;

        if ($reglaId !== null) {
            $regla = FootballSearchRule::findOrFail($reglaId);
            RecolectarEnlacesFutbolJob::dispatch($regla->id);
            return back()->with('success', "Búsqueda encolada para: {$regla->nombre}");
        }

        $reglas = FootballSearchRule::query()->activas()->get();

        foreach ($reglas as $regla) {
            RecolectarEnlacesFutbolJob::dispatch($regla->id);
        }

        return back()->with('success', 'Se encolaron las reglas activas para recolectar enlaces.');
    }

    public function updateLink(UpdateFootballLinkRequest $request, FootballLink $enlace): RedirectResponse
    {
        $enlace->update($request->validated());

        return back()->with('success', 'Enlace actualizado.');
    }

    public function destroyLink(FootballLink $enlace): RedirectResponse
    {
        $enlace->delete();

        return back()->with('success', 'Enlace eliminado.');
    }
}
