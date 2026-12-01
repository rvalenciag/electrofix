<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagenVariante extends Model
{
    protected $table = 'imagen_variante';

    public $timestamps = false;

    protected $fillable = [
        'ruta_url',
        'orden',
        'id_variante_producto',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(VarianteProducto::class, 'id_variante_producto');
    }
}
