<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JarvisMensaje extends Model
{
    protected $table = 'jarvis_mensajes';

    protected $fillable = [
        'conversacion_id',
        'rol',
        'contenido',
        'proveedor',
        'modelo',
        'tokens_entrada',
        'tokens_salida',
        'metadatos',
    ];

    protected function casts(): array
    {
        return [
            'tokens_entrada' => 'integer',
            'tokens_salida' => 'integer',
            'metadatos' => 'array',
        ];
    }

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(JarvisConversacion::class, 'conversacion_id');
    }
}
