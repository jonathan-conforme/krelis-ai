<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JarvisMemoria extends Model
{
    protected $table = 'jarvis_memorias';

    protected $fillable = [
        'usuario_id',
        'categoria',
        'clave',
        'contenido',
        'importancia',
        'activa',
        'ultimo_uso_en',
    ];

    protected function casts(): array
    {
        return [
            'importancia' => 'integer',
            'activa' => 'boolean',
            'ultimo_uso_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
