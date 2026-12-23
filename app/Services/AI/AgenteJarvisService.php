<?php

namespace App\Services\AI;

use App\Models\JarvisConversacion;
use App\Models\JarvisMemoria;
use App\Models\JarvisMensaje;
use App\Services\AI\Providers\AIManager;
use App\Services\Memory\MemoriaService;
use App\Services\System\ControlPcService;
use Illuminate\Support\Collection;
use Throwable;

class AgenteJarvisService
{
    public function __construct(
        protected AIManager $gestor_ia,
        protected MemoriaService $servicio_memoria,
        protected ControlPcService $control_pc,
    ) {}

    /**
     * Procesa un mensaje del usuario, consulta a la IA con contexto y guarda la respuesta.
     *
     * @return array{conversacion: JarvisConversacion, mensaje_usuario: JarvisMensaje, mensaje_asistente: JarvisMensaje}
     */
    public function procesar_mensaje(
        int $usuario_id,
        string $texto_usuario,
        ?int $conversacion_id = null,
        ?string $proveedor_solicitado = null,
    ): array {
        $proveedor_elegido = $proveedor_solicitado ?: $this->gestor_ia->defaultProvider();

        $conversacion = $this->servicio_memoria->obtener_o_crear_conversacion(
            usuario_id: $usuario_id,
            conversacion_id: $conversacion_id,
            proveedor_preferido: $proveedor_elegido,
            primer_mensaje: $texto_usuario,
        );

        $mensaje_usuario = $this->servicio_memoria->registrar_mensaje(
            conversacion: $conversacion,
            rol: 'user',
            contenido: trim($texto_usuario),
        );

        $memorias_activas = $this->servicio_memoria->obtener_memorias_activas($usuario_id, 6);

        $historial_mensajes = $conversacion->mensajes()
            ->reorder('id', 'desc')
            ->limit(6)
            ->get()
            ->reverse()
            ->values()
            ->map(function (JarvisMensaje $mensaje): array {
                $contenido = $mensaje->contenido;
                $accion_pc = is_array($mensaje->metadatos) ? ($mensaje->metadatos['accion_pc'] ?? null) : null;

                if ($mensaje->rol === 'assistant' && is_array($accion_pc) && ! empty($accion_pc['accion'])) {
                    $json_etiqueta = json_encode([
                        'accion' => $accion_pc['accion'],
                        'parametros' => $accion_pc['parametros'] ?? (object) [],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    $contenido .= "\n[ACCION_PC]{$json_etiqueta}[/ACCION_PC]";
                }

                return [
                    'role' => $mensaje->rol,
                    'content' => $contenido,
                ];
            })
            ->all();

        $mensajes_para_ia = array_merge(
            [
                [
                    'role' => 'system',
                    'content' => $this->construir_prompt_sistema($memorias_activas),
                ],
            ],
            $historial_mensajes
        );

        $respuesta_ia = $this->gestor_ia->chat(
            messages: $mensajes_para_ia,
            providerName: $proveedor_elegido,
            allowFallback: true,
        );

        [$texto_limpio, $metadatos] = $this->extraer_propuesta_pc($respuesta_ia->content);

        $mensaje_asistente = $this->servicio_memoria->registrar_mensaje(
            conversacion: $conversacion,
            rol: 'assistant',
            contenido: $texto_limpio,
            proveedor: $respuesta_ia->provider,
            modelo: $respuesta_ia->model,
            tokens_entrada: $respuesta_ia->promptTokens,
            tokens_salida: $respuesta_ia->completionTokens,
            metadatos: $metadatos,
        );

        return [
            'conversacion' => $conversacion->fresh(),
            'mensaje_usuario' => $mensaje_usuario,
            'mensaje_asistente' => $mensaje_asistente,
        ];
    }

    /**
     * Ejecuta o rechaza una acción pendiente previamente propuesta en un mensaje.
     *
     * @return array{mensaje_actualizado: JarvisMensaje, mensaje_resultado: JarvisMensaje}
     */
    public function resolver_accion_pc(int $usuario_id, JarvisMensaje $mensaje, bool $aprobar): array
    {
        $conversacion = $mensaje->conversacion;
        abort_unless($conversacion !== null && $conversacion->usuario_id === $usuario_id, 403);

        $metadatos = is_array($mensaje->metadatos) ? $mensaje->metadatos : [];
        $accion_pc = $metadatos['accion_pc'] ?? null;

        if (! is_array($accion_pc) || ($accion_pc['estado'] ?? '') !== 'pendiente') {
            throw new \RuntimeException('Esta acción ya fue procesada o no requiere confirmación.');
        }

        if (! $aprobar) {
            $metadatos['accion_pc']['estado'] = 'rechazada';
            $mensaje->update(['metadatos' => $metadatos]);

            $mensaje_resultado = $this->servicio_memoria->registrar_mensaje(
                conversacion: $conversacion,
                rol: 'assistant',
                contenido: 'Acción cancelada por el usuario. No se ejecutó ningún cambio en el equipo.',
            );

            return [
                'mensaje_actualizado' => $mensaje->fresh(),
                'mensaje_resultado' => $mensaje_resultado,
            ];
        }

        $ejecucion = $this->control_pc->ejecutar(
            accion: (string) $accion_pc['accion'],
            parametros: is_array($accion_pc['parametros'] ?? null) ? $accion_pc['parametros'] : [],
        );

        $metadatos['accion_pc']['estado'] = $ejecucion['ok'] ? 'ejecutada' : 'error';
        $metadatos['accion_pc']['resultado'] = $ejecucion['salida'];
        $mensaje->update(['metadatos' => $metadatos]);

        $prefijo = $ejecucion['ok'] ? 'Acción ejecutada:' : 'Error al ejecutar la acción:';
        $mensaje_resultado = $this->servicio_memoria->registrar_mensaje(
            conversacion: $conversacion,
            rol: 'assistant',
            contenido: "{$prefijo}\n{$ejecucion['salida']}",
        );

        return [
            'mensaje_actualizado' => $mensaje->fresh(),
            'mensaje_resultado' => $mensaje_resultado,
        ];
    }

    /**
     * Detecta el bloque [ACCION_PC]{...}[/ACCION_PC], lo valida contra la lista blanca y lo separa del texto.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    protected function extraer_propuesta_pc(string $contenido): array
    {
        // Elimina posibles bloques de razonamiento <think>...</think> de modelos Qwen
        $sinPensamiento = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $contenido));

        if (! preg_match('/\[ACCION_PC\](.*?)\[\/ACCION_PC\]/s', $sinPensamiento, $coincidencias)) {
            return [$sinPensamiento, []];
        }

        $texto_limpio = trim((string) preg_replace('/\[ACCION_PC\].*?\[\/ACCION_PC\]/s', '', $sinPensamiento));
        $jsonCrudo = trim(str_replace(['```json', '```'], '', $coincidencias[1]));
        $decodificado = json_decode($jsonCrudo, true);

        if (! is_array($decodificado) || empty($decodificado['accion'])) {
            return [$texto_limpio !== '' ? $texto_limpio : $sinPensamiento, []];
        }

        try {
            $validada = $this->control_pc->validarAccion(
                accion: (string) $decodificado['accion'],
                parametros: is_array($decodificado['parametros'] ?? null) ? $decodificado['parametros'] : [],
            );

            $metadatos = [
                'accion_pc' => [
                    'estado' => 'pendiente',
                    'accion' => $validada['accion'],
                    'parametros' => $validada['parametros'],
                    'descripcion' => $validada['descripcion'],
                ],
            ];

            if ($texto_limpio === '') {
                $texto_limpio = "Propongo ejecutar: {$validada['descripcion']}. Confirma si deseas continuar.";
            }

            return [$texto_limpio, $metadatos];
        } catch (Throwable $error) {
            $aviso = "Bloqueado por seguridad: {$error->getMessage()}";
            $texto_final = $texto_limpio !== '' ? "{$texto_limpio}\n\n{$aviso}" : $aviso;

            return [$texto_final, []];
        }
    }

    /**
     * @param  Collection<int, JarvisMemoria>  $memorias_activas
     */
    protected function construir_prompt_sistema(Collection $memorias_activas): string
    {
        $catalogo = $this->control_pc->catalogoParaPrompt();

        $prompt_base = implode("\n", [
            'Eres Yonate, un asistente técnico de IA sobrio, directo y preciso en Windows 11.',
            '- Responde siempre en español claro y conciso.',
            '- No tienes acceso directo a internet ni a enlaces externos; no inventes URLs ni datos.',
            '- Herramientas locales disponibles (requieren confirmación del usuario):',
            $catalogo,
            '- REGLA OBLIGATORIA: Cuando el usuario pida revisar la RAM/sistema, abrir una aplicación, abrir una URL o ejecutar Artisan, DEBES terminar tu respuesta con esta etiqueta XML exacta en una sola línea (sin bloques markdown):',
            '  Ejemplo RAM: Revisaré la memoria RAM disponible en tu equipo. [ACCION_PC]{"accion":"estado_sistema","parametros":{}}[/ACCION_PC]',
            '  Ejemplo App: Abriré la calculadora de Windows. [ACCION_PC]{"accion":"abrir_aplicacion","parametros":{"app":"calculadora"}}[/ACCION_PC]',
            '- Nunca ejecutes ni propongas acciones fuera de la lista permitida.',
        ]);

        if ($memorias_activas->isEmpty()) {
            return $prompt_base;
        }

        $lineas_memoria = $memorias_activas->map(function (JarvisMemoria $memoria): string {
            $etiqueta = strtoupper($memoria->categoria);

            return "- [{$etiqueta}] {$memoria->contenido}";
        })->implode("\n");

        return $prompt_base . "\n\nMemoria del usuario:\n" . $lineas_memoria;
    }
}
