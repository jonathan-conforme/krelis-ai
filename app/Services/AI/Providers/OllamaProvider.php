<?php

namespace App\Services\AI\Providers;

use App\Contracts\AIProviderInterface;
use App\DTOs\AIResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OllamaProvider implements AIProviderInterface
{
    public function name(): string
    {
        return 'ollama';
    }

    public function isAvailable(): bool
    {
        $baseUrl = rtrim((string) config('services.ollama.url', 'http://127.0.0.1:11434'), '/');

        try {
            $response = Http::timeout(2)->get("{$baseUrl}/api/tags");

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function chat(array $messages, array $options = []): AIResponse
    {
        $baseUrl = rtrim((string) config('services.ollama.url', 'http://127.0.0.1:11434'), '/');
        $model = (string) ($options['model'] ?? config('services.ollama.model', 'qwen2.5:1.5b'));
        $timeout = (int) ($options['timeout'] ?? config('services.ollama.timeout', 60));

        $formattedMessages = array_values(array_map(fn (array $m) => [
            'role' => $m['role'] ?? 'user',
            'content' => (string) ($m['content'] ?? ''),
        ], $messages));

        $payload = [
            'model' => $model,
            'messages' => $formattedMessages,
            'stream' => false,
            'keep_alive' => '30m',
            'options' => [
                'num_ctx' => (int) ($options['num_ctx'] ?? 2048),
                'num_predict' => (int) ($options['num_predict'] ?? 300),
                'temperature' => (float) ($options['temperature'] ?? 0.4),
            ],
        ];

        $response = Http::timeout($timeout)->post("{$baseUrl}/api/chat", $payload);

        if ($response->failed()) {
            $errorMsg = $response->json('error') ?? $response->body();
            throw new RuntimeException("Error en Ollama ({$response->status()}): {$errorMsg}");
        }

        $data = $response->json();
        $content = data_get($data, 'message.content', '');

        if ($content === '') {
            throw new RuntimeException('Ollama devolvió una respuesta vacía.');
        }

        return new AIResponse(
            content: trim((string) $content),
            provider: $this->name(),
            model: (string) data_get($data, 'model', $model),
            promptTokens: data_get($data, 'prompt_eval_count'),
            completionTokens: data_get($data, 'eval_count'),
            raw: is_array($data) ? $data : [],
        );
    }
}
