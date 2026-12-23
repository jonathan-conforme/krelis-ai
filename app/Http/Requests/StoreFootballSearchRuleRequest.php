<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFootballSearchRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'consulta' => ['required', 'string', 'max:255'],
            'pais' => ['nullable', 'string', 'max:10'],
            'idioma' => ['nullable', 'string', 'max:10'],
            'rango_fechas' => ['nullable', 'string', Rule::in(['qdr:d', 'qdr:w', 'qdr:m', 'qdr:y', ''])],
            'categoria' => ['required', 'string', Rule::in(['resumen', 'estadisticas', 'noticias', 'analisis', 'general'])],
            'activa' => ['boolean'],
        ];
    }
}
