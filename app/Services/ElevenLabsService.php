<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ElevenLabsService
{
    protected string $apiKey;

    protected string $disk = 'public';

    protected string $folder = 'voces';

    public function __construct()
    {
        $this->apiKey = config('services.elevenlabs.api_key', '');
    }

    /**
     * Obtiene las voces disponibles desde ElevenLabs.
     */
    public function getVoices(): array
    {
        if (! $this->apiKey) {
            return [];
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->get('https://api.elevenlabs.io/v1/voices');

        if ($response->failed()) {
            return [];
        }

        return collect($response->json('voices', []))->map(fn ($voice) => [
            'voice_id' => $voice['voice_id'],
            'name' => $voice['name'],
            'category' => $voice['category'] ?? null,
            'preview_url' => $voice['preview_url'] ?? null, // <-- Muestra de voz de ElevenLabs
        ])->toArray();
    }

    /**
     * Obtiene el listado de audios almacenados localmente.
     */
    public function getSavedAudios(): array
    {
        $files = Storage::disk($this->disk)->files($this->folder);

        return collect($files)->map(function ($filePath) {
            return [
                'filename' => basename($filePath),
                'url' => Storage::url($filePath),
                'size' => $this->formatBytes(Storage::disk($this->disk)->size($filePath)),
                'created_at' => date('Y-m-d H:i', Storage::disk($this->disk)->lastModified($filePath)),
            ];
        })->sortByDesc('created_at')->values()->toArray();
    }

    /**
     * Pide a ElevenLabs el audio y lo guarda en el storage local.
     */
    public function generateAudio(
        string $text,
        string $voiceId,
        ?string $voiceName = null,
        string $modelId = 'eleven_multilingual_v2'
    ): string {
        if (! $this->apiKey) {
            throw new Exception('No se encuentra configurada la API Key de ElevenLabs.');
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'audio/mpeg',
        ])->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}", [
            'text' => $text,
            'model_id' => $modelId,
            'voice_settings' => [
                'stability' => 0.45, // Bajarlo ligeramente de 0.50 a 0.45 le da más dinamismo y fluidez
                'similarity_boost' => 0.80,
                'style' => 0.00,
                'use_speaker_boost' => true,
                'speed' => 1.10,
            ],
        ]);

        if ($response->failed()) {
            $errorData = $response->json();
            $message = $errorData['detail']['message'] ?? 'Error al comunicarse con la API de ElevenLabs.';
            throw new Exception($message);
        }

        // Si se recibe el nombre de la voz, se limpia para el nombre del archivo (ej. "rachel_1792270689_...")
        $prefix = $voiceName ? Str::slug($voiceName, '_') : 'voice';

        $filename = "{$prefix}_".time().'_'.uniqid().'.mp3';
        $path = "{$this->folder}/{$filename}";

        Storage::disk($this->disk)->put($path, $response->body());

        return Storage::url($path);
    }

    /**
     * Formatea el tamaño en bytes a un formato legible.
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision).' '.$units[$pow];
    }
}
