<?php

namespace App\Http\Requests\IA;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnviarMensajeJarvisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usuario_id = $this->user()?->id;

        return [
            'mensaje' => ['required', 'string', 'min:1', 'max:8000'],
            'conversacion_id' => [
                'nullable',
                'integer',
                Rule::exists('jarvis_conversaciones', 'id')->where('usuario_id', $usuario_id),
            ],
            'proveedor' => ['nullable', 'string', Rule::in(['ollama', 'gemini', 'groq'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mensaje.required' => 'Escribe un mensaje antes de enviarlo a JARVIS.',
            'mensaje.max' => 'El mensaje excede el límite de 8000 caracteres.',
            'conversacion_id.exists' => 'La conversación seleccionada no existe o no te pertenece.',
            'proveedor.in' => 'El proveedor de IA seleccionado no es válido.',
        ];
    }
}
