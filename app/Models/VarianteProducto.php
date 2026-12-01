<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VarianteProducto extends Model
{
    protected $table = 'variante_producto';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'calidad',
        'precio',
        'estado',
        'descripcion',
        'stock_minimo',
        'id_producto',
        'id_marca',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'stock_minimo' => 'integer',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto');
    }

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'id_marca');
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenVariante::class, 'id_variante_producto')
            ->orderBy('orden');
    }
}
