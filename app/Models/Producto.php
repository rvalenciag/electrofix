<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'producto';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'modelo',
        'descripcion',
        'estado',
        'id_categoria_producto',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'id_categoria_producto');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(VarianteProducto::class, 'id_producto');
    }
}
