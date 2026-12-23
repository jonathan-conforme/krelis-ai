<?php

namespace App\Http\Requests;

use App\Enums\LeadEstado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya está protegida por el middleware auth
    }

    public function rules(): array
    {
        return [
            'estado' => ['sometimes', 'required', Rule::enum(LeadEstado::class)],
            'notas' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
