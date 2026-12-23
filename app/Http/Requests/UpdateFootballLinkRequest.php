<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFootballLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoria' => ['sometimes', 'required', 'string', Rule::in(['resumen', 'estadisticas', 'noticias', 'analisis', 'general'])],
            'es_favorito' => ['sometimes', 'boolean'],
            'archivado' => ['sometimes', 'boolean'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
