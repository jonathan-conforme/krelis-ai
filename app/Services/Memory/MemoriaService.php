<?php

namespace App\Services\Memory;

use App\Models\JarvisConversacion;
use App\Models\JarvisMemoria;
use App\Models\JarvisMensaje;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class MemoriaService
{

    public function obtener_datos_panel(int $usuario_id, ?int $conversacion_solicitada_id = null): array
    {
        $conversaciones = JarvisConversacion::where('usuario_id', $usuario_id)
            ->orderByDesc('ultimo_mensaje_en')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $conversacion_activa = $conversacion_solicitada_id !== null
            ? $conversaciones->firstWhere('id', $conversacion_solicitada_id)
            : $conversaciones->first();

        return [
            'conversaciones' => $conversaciones,
            'conversacion_activa' => $conversacion_activa,
            'mensajes' => $conversacion_activa !== null ? $conversacion_activa->mensajes()->get() : collect(),
            'memorias' => $this->obtener_memorias_activas($usuario_id, 20),
        ];
    }
    
    public function obtener_o_crear_conversacion(
        int $usuario_id,
        ?int $conversacion_id = null,
        string $proveedor_preferido = 'ollama',
        ?string $primer_mensaje = null,
    ): JarvisConversacion {
        if ($conversacion_id !== null) {
            $conversacion_existente = JarvisConversacion::where('id', $conversacion_id)
                ->where('usuario_id', $usuario_id)
                ->first();

            if ($conversacion_existente !== null) {
                return $conversacion_existente;
            }
        }

        $titulo_inicial = $primer_mensaje !== null && trim($primer_mensaje) !== ''
            ? Str::limit(trim($primer_mensaje), 60)
            : 'Nueva conversación';

        return JarvisConversacion::create([
            'usuario_id' => $usuario_id,
            'titulo' => $titulo_inicial,
            'proveedor_preferido' => $proveedor_preferido,
            'ultimo_mensaje_en' => now(),
        ]);
    }

    public function registrar_mensaje(
        JarvisConversacion $conversacion,
        string $rol,
        string $contenido,
        ?string $proveedor = null,
        ?string $modelo = null,
        ?int $tokens_entrada = null,
        ?int $tokens_salida = null,
        array $metadatos = [],
    ): JarvisMensaje {
        $mensaje_guardado = $conversacion->mensajes()->create([
            'rol' => $rol,
            'contenido' => $contenido,
            'proveedor' => $proveedor,
            'modelo' => $modelo,
            'tokens_entrada' => $tokens_entrada,
            'tokens_salida' => $tokens_salida,
            'metadatos' => $metadatos === [] ? null : $metadatos,
        ]);

        $conversacion->update([
            'ultimo_mensaje_en' => now(),
            'proveedor_preferido' => $proveedor ?? $conversacion->proveedor_preferido,
        ]);

        return $mensaje_guardado;
    }

    /**
     * Recupera los últimos N mensajes de la conversación en orden cronológico.
     *
     * @return array<int, array{role: string, content: string}>
     */
    public function obtener_historial_para_ia(JarvisConversacion $conversacion, int $limite_mensajes = 14): array
    {
        $mensajes_recientes = $conversacion->mensajes()
            ->reorder('id', 'desc')
            ->limit($limite_mensajes)
            ->get()
            ->reverse()
            ->values();

        return $mensajes_recientes->map(fn (JarvisMensaje $mensaje) => [
            'role' => $mensaje->rol,
            'content' => $mensaje->contenido,
        ])->all();
    }

    /**
     * Obtiene las memorias activas más relevantes del usuario.
     *
     * @return Collection<int, JarvisMemoria>
     */
    public function obtener_memorias_activas(int $usuario_id, int $limite = 10): Collection
    {
        return JarvisMemoria::where('usuario_id', $usuario_id)
            ->where('activa', true)
            ->orderByDesc('importancia')
            ->orderByDesc('updated_at')
            ->limit($limite)
            ->get();
    }

    public function guardar_memoria(
        int $usuario_id,
        string $contenido,
        string $categoria = 'general',
        ?string $clave = null,
        int $importancia = 3,
    ): JarvisMemoria {
        if ($clave !== null && trim($clave) !== '') {
            return JarvisMemoria::updateOrCreate(
                [
                    'usuario_id' => $usuario_id,
                    'clave' => trim($clave),
                ],
                [
                    'categoria' => $categoria,
                    'contenido' => trim($contenido),
                    'importancia' => max(1, min(5, $importancia)),
                    'activa' => true,
                    'ultimo_uso_en' => now(),
                ]
            );
        }

        return JarvisMemoria::create([
            'usuario_id' => $usuario_id,
            'categoria' => $categoria,
            'contenido' => trim($contenido),
            'importancia' => max(1, min(5, $importancia)),
            'activa' => true,
            'ultimo_uso_en' => now(),
        ]);
    }

    public function eliminar_conversacion(int $usuario_id, JarvisConversacion $conversacion): void
    {
        abort_unless($conversacion->usuario_id === $usuario_id, 403);
        $conversacion->delete();
    }
}
