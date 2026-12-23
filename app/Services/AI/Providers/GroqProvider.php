<?php

namespace App\Services\AI\Providers;

use App\Contracts\AIProviderInterface;
use App\DTOs\AIResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqProvider implements AIProviderInterface
{
    public function name(): string
    {
        return 'groq';
    }

    public function isAvailable(): bool
    {
        return filled(config('services.groq.key'));
    }

    public function chat(array $messages, array $options = []): AIResponse
    {
        $apiKey = (string) config('services.groq.key');
        $model = (string) ($options['model'] ?? config('services.groq.model', 'llama-3.3-70b-versatile'));
        $baseUrl = rtrim((string) config('services.groq.url', 'https://api.groq.com/openai/v1'), '/');

        if ($apiKey === '') {
            throw new RuntimeException('La clave GROQ_API_KEY no está configurada.');
        }

        $formattedMessages = array_values(array_map(fn (array $m) => [
            'role' => $m['role'] ?? 'user',
            'content' => (string) ($m['content'] ?? ''),
        ], $messages));

        $payload = [
            'model' => $model,
            'messages' => $formattedMessages,
            'temperature' => (float) ($options['temperature'] ?? 0.4),
            'max_tokens' => (int) ($options['max_tokens'] ?? 1024),
        ];

        $response = Http::timeout((int) ($options['timeout'] ?? 30))
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", $payload);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Error en Groq ({$response->status()}): {$errorMsg}");
        }

        $data = $response->json();
        $content = data_get($data, 'choices.0.message.content', '');

        if ($content === '') {
            throw new RuntimeException('Groq devolvió una respuesta vacía.');
        }

        return new AIResponse(
            content: trim((string) $content),
            provider: $this->name(),
            model: (string) data_get($data, 'model', $model),
            promptTokens: data_get($data, 'usage.prompt_tokens'),
            completionTokens: data_get($data, 'usage.completion_tokens'),
            raw: is_array($data) ? $data : [],
        );
    }
}
