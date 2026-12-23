<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFootballSearchRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'consulta' => ['sometimes', 'required', 'string', 'max:255'],
            'pais' => ['nullable', 'string', 'max:10'],
            'idioma' => ['nullable', 'string', 'max:10'],
            'rango_fechas' => ['nullable', 'string', Rule::in(['qdr:d', 'qdr:w', 'qdr:m', 'qdr:y', ''])],
            'categoria' => ['sometimes', 'required', 'string', Rule::in(['resumen', 'estadisticas', 'noticias', 'analisis', 'general'])],
            'activa' => ['sometimes', 'boolean'],
        ];
    }
}
