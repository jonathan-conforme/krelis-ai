<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30', 'unique:leads,telefono'],
            'telefono_adicional' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la empresa es obligatorio.',
            'telefono.unique' => 'Ya tienes una empresa con ese celular.',
            'correo.email' => 'Escribe un correo válido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'telefono' => Phone::normalize($this->input('telefono')),
            'telefono_adicional' => Phone::normalize($this->input('telefono_adicional')),
        ]);
    }
}
