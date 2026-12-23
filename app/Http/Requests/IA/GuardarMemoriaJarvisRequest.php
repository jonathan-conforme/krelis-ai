<?php

namespace App\Http\Requests\IA;

use Illuminate\Foundation\Http\FormRequest;

class GuardarMemoriaJarvisRequest extends FormRequest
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
        return [
            'contenido' => ['required', 'string', 'min:3', 'max:1000'],
            'categoria' => ['nullable', 'string', 'max:50'],
            'importancia' => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }
}
