<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FootballLink extends Model
{
    use HasFactory;

    protected $table = 'football_links';

    protected $fillable = [
        'regla_busqueda_id',
        'titulo',
        'url',
        'url_hash',
        'dominio',
        'resumen_texto',
        'categoria',
        'es_favorito',
        'archivado',
        'notas',
        'encontrado_at',
    ];

    protected function casts(): array
    {
        return [
            'es_favorito' => 'boolean',
            'archivado' => 'boolean',
            'encontrado_at' => 'datetime',
        ];
    }

    public function reglaBusqueda(): BelongsTo
    {
        return $this->belongsTo(FootballSearchRule::class, 'regla_busqueda_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('archivado', false);
    }

    public function scopeFavoritos(Builder $query): Builder
    {
        return $query->where('es_favorito', true);
    }
}
