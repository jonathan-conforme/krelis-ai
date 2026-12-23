<?php

namespace App\Http\Controllers\IA;

use App\Http\Controllers\Controller;
use App\Http\Requests\IA\EnviarMensajeJarvisRequest;
use App\Http\Requests\IA\GuardarMemoriaJarvisRequest;
use App\Models\JarvisConversacion;
use App\Models\JarvisMensaje;
use App\Services\AI\AgenteJarvisService;
use App\Services\AI\Providers\AIManager;
use App\Services\Memory\MemoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class JarvisController extends Controller
{
    public function index(
        Request $peticion,
        AIManager $gestor_ia,
        MemoriaService $servicio_memoria,
    ): Response {
        $datos_panel = $servicio_memoria->obtener_datos_panel(
            usuario_id: (int) $peticion->user()->id,
            conversacion_solicitada_id: $peticion->integer('conversacion_id') ?: null,
        );

        return Inertia::render('jarvis/index', [
            ...$datos_panel,
            'proveedores' => $gestor_ia->availableProviders(),
            'proveedor_predeterminado' => $gestor_ia->defaultProvider(),
        ]);
    }

    public function enviar_mensaje(
        EnviarMensajeJarvisRequest $peticion,
        AgenteJarvisService $agente_jarvis,
    ): JsonResponse {
        try {
            $datos_validados = $peticion->validated();

            $resultado = $agente_jarvis->procesar_mensaje(
                usuario_id: (int) $peticion->user()->id,
                texto_usuario: $datos_validados['mensaje'],
                conversacion_id: $datos_validados['conversacion_id'] ?? null,
                proveedor_solicitado: $datos_validados['proveedor'] ?? null,
            );

            return response()->json(['ok' => true, ...$resultado]);
        } catch (Throwable $error) {
            return response()->json(['ok' => false, 'error' => $error->getMessage()], 422);
        }
    }

    public function guardar_memoria(
        GuardarMemoriaJarvisRequest $peticion,
        MemoriaService $servicio_memoria,
    ): JsonResponse {
        $datos_validados = $peticion->validated();

        $memoria = $servicio_memoria->guardar_memoria(
            usuario_id: (int) $peticion->user()->id,
            contenido: $datos_validados['contenido'],
            categoria: $datos_validados['categoria'] ?? 'general',
            importancia: (int) ($datos_validados['importancia'] ?? 3),
        );

        return response()->json(['ok' => true, 'memoria' => $memoria]);
    }

    public function eliminar_conversacion(
        Request $peticion,
        JarvisConversacion $conversacion,
        MemoriaService $servicio_memoria,
    ): JsonResponse {
        $servicio_memoria->eliminar_conversacion((int) $peticion->user()->id, $conversacion);

        return response()->json(['ok' => true]);
    }

    public function resolver_accion(
        Request $peticion,
        JarvisMensaje $mensaje,
        AgenteJarvisService $agente_jarvis,
    ): JsonResponse {
        $datos = $peticion->validate([
            'aprobar' => ['required', 'boolean'],
        ]);

        try {
            $resultado = $agente_jarvis->resolver_accion_pc(
                usuario_id: (int) $peticion->user()->id,
                mensaje: $mensaje,
                aprobar: (bool) $datos['aprobar'],
            );

            return response()->json(['ok' => true, ...$resultado]);
        } catch (Throwable $error) {
            return response()->json(['ok' => false, 'error' => $error->getMessage()], 422);
        }
    }
}
