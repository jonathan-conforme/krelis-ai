<?php

namespace App\Services\System;

use Illuminate\Support\Facades\Process;
use InvalidArgumentException;

class ControlPcService
{
    /**
     * Aplicaciones permitidas en Windows (alias => ejecutable seguro).
     */
    protected array $aplicacionesPermitidas = [
        'vscode' => 'code',
        'chrome' => 'chrome',
        'explorador' => 'C:\\Windows\\explorer.exe',
        'calculadora' => 'C:\\Windows\\System32\\calc.exe',
        'bloc_notas' => 'C:\\Windows\\System32\\notepad.exe',
        'terminal' => 'wt',
    ];

    /**
     * Comandos Artisan permitidos dentro del proyecto actual.
     */
    protected array $artisanPermitidos = [
        'route:list',
        'optimize:clear',
        'config:clear',
        'cache:clear',
        'migrate:status',
    ];

    /**
     * Entorno mínimo de Windows para que los subprocesos encuentren System32.
     *
     * @return array<string, string>
     */
    protected function entornoWindows(): array
    {
        $pathActual = (string) (getenv('PATH') ?: '');
        $rutasBase = 'C:\\Windows\\System32;C:\\Windows;C:\\Windows\\System32\\Wbem;C:\\Windows\\System32\\WindowsPowerShell\\v1.0';

        return [
            'SystemRoot' => 'C:\\Windows',
            'WINDIR' => 'C:\\Windows',
            'PATH' => $pathActual !== '' ? "{$rutasBase};{$pathActual}" : $rutasBase,
        ];
    }

    /**
     * Devuelve el catálogo de herramientas para el prompt de Yonaté.
     */
    public function catalogoParaPrompt(): string
    {
        $apps = implode(', ', array_keys($this->aplicacionesPermitidas));
        $artisan = implode(', ', $this->artisanPermitidos);

        return implode("\n", [
            '- abrir_aplicacion: Abre una app permitida. Parámetro: {"app": "' . $apps . '"}',
            '- abrir_url: Abre un enlace http/https en el navegador. Parámetro: {"url": "https://..."}',
            '- estado_sistema: Consulta RAM libre y estado básico de Windows. Parámetro: {}',
            '- ejecutar_artisan: Ejecuta un comando seguro del proyecto. Parámetro: {"comando": "' . $artisan . '"}',
        ]);
    }

    /**
     * Valida que la acción y sus parámetros estén dentro de la lista blanca.
     */
    public function validarAccion(string $accion, array $parametros = []): array
    {
        return match ($accion) {
            'abrir_aplicacion' => $this->validarAplicacion($parametros),
            'abrir_url' => $this->validarUrl($parametros),
            'estado_sistema' => [
                'accion' => 'estado_sistema',
                'parametros' => [],
                'descripcion' => 'Consultar memoria RAM y estado del sistema',
            ],
            'ejecutar_artisan' => $this->validarArtisan($parametros),
            default => throw new InvalidArgumentException("Acción no permitida por la política de seguridad: {$accion}"),
        };
    }

    /**
     * Ejecuta una acción ya validada y confirmada por el usuario.
     *
     * @return array{ok: bool, salida: string}
     */
    public function ejecutar(string $accion, array $parametros = []): array
    {
        $validada = $this->validarAccion($accion, $parametros);

        return match ($validada['accion']) {
            'abrir_aplicacion' => $this->ejecutarAplicacion($validada['parametros']['app']),
            'abrir_url' => $this->ejecutarUrl($validada['parametros']['url']),
            'estado_sistema' => $this->ejecutarEstadoSistema(),
            'ejecutar_artisan' => $this->ejecutarArtisan($validada['parametros']['comando']),
        };
    }

    protected function validarAplicacion(array $parametros): array
    {
        $app = strtolower(trim((string) ($parametros['app'] ?? '')));

        if (! array_key_exists($app, $this->aplicacionesPermitidas)) {
            throw new InvalidArgumentException("Aplicación no autorizada: {$app}");
        }

        return [
            'accion' => 'abrir_aplicacion',
            'parametros' => ['app' => $app],
            'descripcion' => "Abrir aplicación: {$app}",
        ];
    }

    protected function validarUrl(array $parametros): array
    {
        $url = trim((string) ($parametros['url'] ?? ''));

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
            throw new InvalidArgumentException('La URL debe comenzar con http:// o https://');
        }

        return [
            'accion' => 'abrir_url',
            'parametros' => ['url' => $url],
            'descripcion' => "Abrir enlace en navegador: {$url}",
        ];
    }

    protected function validarArtisan(array $parametros): array
    {
        $comando = trim((string) ($parametros['comando'] ?? ''));

        if (! in_array($comando, $this->artisanPermitidos, true)) {
            throw new InvalidArgumentException("Comando Artisan no autorizado: {$comando}");
        }

        return [
            'accion' => 'ejecutar_artisan',
            'parametros' => ['comando' => $comando],
            'descripcion' => "Ejecutar php artisan {$comando}",
        ];
    }

    protected function ejecutarAplicacion(string $app): array
    {
        $binario = $this->aplicacionesPermitidas[$app];
        $proceso = Process::env($this->entornoWindows());

        $resultado = $app === 'vscode'
            ? $proceso->path(base_path())->run('C:\\Windows\\System32\\cmd.exe /c start "" code .')
            : $proceso->run("C:\\Windows\\System32\\cmd.exe /c start \"\" \"{$binario}\"");

        return [
            'ok' => $resultado->successful(),
            'salida' => $resultado->successful()
                ? "Aplicación '{$app}' iniciada correctamente."
                : $this->limpiarTextoConsola($resultado->errorOutput() ?: 'No se pudo iniciar la aplicación.'),
        ];
    }

    protected function ejecutarUrl(string $url): array
    {
        $escapada = str_replace('"', '', $url);
        $resultado = Process::env($this->entornoWindows())
            ->run("C:\\Windows\\System32\\cmd.exe /c start \"\" \"{$escapada}\"");

        return [
            'ok' => $resultado->successful(),
            'salida' => $resultado->successful()
                ? "Enlace abierto en tu navegador: {$escapada}"
                : $this->limpiarTextoConsola($resultado->errorOutput() ?: 'No se pudo abrir la URL.'),
        ];
    }

    protected function ejecutarEstadoSistema(): array
    {
        $resultado = Process::env($this->entornoWindows())
            ->run('C:\\Windows\\System32\\systeminfo.exe');

        $salidaLimpia = $this->limpiarTextoConsola($resultado->output());

        if (! $resultado->successful() || $salidaLimpia === '') {
            return [
                'ok' => false,
                'salida' => $this->limpiarTextoConsola($resultado->errorOutput() ?: 'No se pudo obtener la información del sistema.'),
            ];
        }

        $lineasMemoria = [];
        foreach (preg_split('/\r\n|\r|\n/', $salidaLimpia) as $linea) {
            if (preg_match('/(memoria f[ií]sica|physical memory|memoria virtual|virtual memory)/i', $linea)) {
                $lineasMemoria[] = trim((string) preg_replace('/\s+/', ' ', $linea));
            }
        }

        return [
            'ok' => true,
            'salida' => $lineasMemoria !== []
                ? implode("\n", $lineasMemoria)
                : 'Sistema operativo activo, pero no se pudieron filtrar las líneas de memoria.',
        ];
    }

    protected function ejecutarArtisan(string $comando): array
    {
        $resultado = Process::path(base_path())
            ->env($this->entornoWindows())
            ->run("php artisan {$comando}");

        return [
            'ok' => $resultado->successful(),
            'salida' => $this->limpiarTextoConsola($resultado->output() ?: $resultado->errorOutput() ?: 'Comando ejecutado.'),
        ];
    }

    protected function limpiarTextoConsola(string $texto): string
    {
        $sinNulos = str_replace("\0", '', $texto);
        $utf8 = mb_convert_encoding($sinNulos, 'UTF-8', 'UTF-8, CP850, Windows-1252');

        return trim($utf8);
    }
}
