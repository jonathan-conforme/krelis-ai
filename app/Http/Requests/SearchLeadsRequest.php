<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchLeadsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keyword' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'keyword.required' => 'Escribe qué quieres buscar.',
            'ciudad.required' => 'Escribe la ciudad.',
        ];
    }
}
