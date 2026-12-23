<?php

namespace App\Services\AI\Providers;

use App\Contracts\AIProviderInterface;
use App\DTOs\AIResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AIProviderInterface
{
    public function name(): string
    {
        return 'gemini';
    }

    public function isAvailable(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function chat(array $messages, array $options = []): AIResponse
    {
        $apiKey = (string) config('services.gemini.key');
        $model = (string) ($options['model'] ?? config('services.gemini.model', 'gemini-2.5-flash'));

        if ($apiKey === '') {
            throw new RuntimeException('La clave GEMINI_API_KEY no está configurada.');
        }

        $systemParts = [];
        $contents = [];

        foreach ($messages as $message) {
            $role = $message['role'] ?? 'user';
            $text = (string) ($message['content'] ?? '');

            if ($text === '') {
                continue;
            }

            if ($role === 'system') {
                $systemParts[] = ['text' => $text];
                continue;
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        $payload = [
            'contents' => $contents,
        ];

        if ($systemParts !== []) {
            $payload['systemInstruction'] = [
                'parts' => $systemParts,
            ];
        }

        if (isset($options['temperature'])) {
            $payload['generationConfig'] = [
                'temperature' => (float) $options['temperature'],
            ];
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout((int) ($options['timeout'] ?? 30))
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($endpoint, $payload);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Error en Gemini ({$response->status()}): {$errorMsg}");
        }

        $data = $response->json();
        $content = data_get($data, 'candidates.0.content.parts.0.text', '');

        if ($content === '') {
            throw new RuntimeException('Gemini devolvió una respuesta vacía.');
        }

        return new AIResponse(
            content: trim((string) $content),
            provider: $this->name(),
            model: $model,
            promptTokens: data_get($data, 'usageMetadata.promptTokenCount'),
            completionTokens: data_get($data, 'usageMetadata.candidatesTokenCount'),
            raw: is_array($data) ? $data : [],
        );
    }
}

