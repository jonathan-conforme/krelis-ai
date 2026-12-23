<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FootballSearchRule extends Model
{
    use HasFactory;

    protected $table = 'football_search_rules';

    protected $fillable = [
        'nombre',
        'consulta',
        'pais',
        'idioma',
        'rango_fechas',
        'categoria',
        'activa',
        'ultima_ejecucion_at',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'ultima_ejecucion_at' => 'datetime',
        ];
    }

    public function enlaces(): HasMany
    {
        return $this->hasMany(FootballLink::class, 'regla_busqueda_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
