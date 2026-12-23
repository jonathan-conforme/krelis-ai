<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\LeadEstado;

class Lead extends Model
{
    protected $fillable = [
        'place_id', 'nombre', 'telefono', 'telefono_adicional', 'correo',
        'ciudad', 'direccion', 'website', 'facebook', 'estado', 'notas', 'fuente',
    ];

    protected function casts(): array
{
    return [
        'estado' => LeadEstado::class,
    ];
}
}
