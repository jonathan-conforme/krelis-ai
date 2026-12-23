<?php

namespace App\Contracts;

use App\DTOs\AIResponse;

interface AIProviderInterface
{
    /**
     * Identificador único del proveedor (ej. 'gemini', 'ollama').
     */
    public function name(): string;

    /**
     * Indica si el proveedor está configurado y listo para responder.
     */
    public function isAvailable(): bool;

    /**
     * Envía un historial de mensajes al modelo y devuelve una respuesta estandarizada.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $options = []): AIResponse;
}
