<?php

namespace App\Services\AI\Providers;

use App\Contracts\AIProviderInterface;
use App\DTOs\AIResponse;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OllamaProvider;
use App\Services\AI\Providers\GroqProvider;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class AIManager
{
    /** @var array<string, AIProviderInterface> */
    protected array $providers = [];

    public function __construct(
        OllamaProvider $ollama,
        GeminiProvider $gemini,
        GroqProvider $groq,
    ) {
        $this->register($ollama);
        $this->register($gemini);
        $this->register($groq);
    }

    public function register(AIProviderInterface $provider): void
    {
        $this->providers[$provider->name()] = $provider;
    }

    public function provider(?string $name = null): AIProviderInterface
    {
        $target = $name ?: $this->defaultProvider();

        if (! isset($this->providers[$target])) {
            throw new InvalidArgumentException("Proveedor de IA no soportado: {$target}");
        }

        return $this->providers[$target];
    }

    public function defaultProvider(): string
    {
        return (string) config('services.ai.default', 'ollama');
    }

    /**
     * Devuelve el estado de disponibilidad de todos los proveedores registrados.
     *
     * @return array<int, array{name: string, available: bool}>
     */
    public function availableProviders(): array
    {
        $list = [];

        foreach ($this->providers as $name => $provider) {
            $list[] = [
                'name' => $name,
                'available' => $provider->isAvailable(),
            ];
        }

        return $list;
    }

    /**
     * Envía mensajes al proveedor elegido, con respaldo opcional a otro proveedor si falla.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, ?string $providerName = null, array $options = [], bool $allowFallback = true): AIResponse
    {
        $primaryName = $providerName ?: $this->defaultProvider();
        $primary = $this->provider($primaryName);

        try {
            return $primary->chat($messages, $options);
        } catch (Throwable $e) {
            if (! $allowFallback) {
                throw $e;
            }

            foreach ($this->providers as $fallbackName => $fallbackProvider) {
                if ($fallbackName === $primaryName || ! $fallbackProvider->isAvailable()) {
                    continue;
                }

                return $fallbackProvider->chat($messages, $options);
            }

            throw new RuntimeException("Ningún proveedor de IA pudo responder. Último error ({$primaryName}): {$e->getMessage()}", 0, $e);
        }
    }
}

