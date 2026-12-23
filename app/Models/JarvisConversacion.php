<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JarvisConversacion extends Model
{
    protected $table = 'jarvis_conversaciones';

    protected $fillable = [
        'usuario_id',
        'titulo',
        'proveedor_preferido',
        'ultimo_mensaje_en',
    ];

    protected function casts(): array
    {
        return [
            'ultimo_mensaje_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(JarvisMensaje::class, 'conversacion_id')->orderBy('id');
    }
}
