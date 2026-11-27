<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampoCategoria extends Model
{
    protected $table = 'campo_categoria';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'tipo_dato',
        'unidad',
        'obligatorio',
        'orden',
        'id_categoria_producto',
    ];

    protected function casts(): array
    {
        return [
            'obligatorio' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'id_categoria_producto');
    }
}
