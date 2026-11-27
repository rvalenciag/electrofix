<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProducto extends Model
{
    protected $table = 'categoria_producto';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'id_categoria_padre',
    ];

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_categoria_padre');
    }

    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'id_categoria_padre');
    }

    public function campos(): HasMany
    {
        return $this->hasMany(CampoCategoria::class, 'id_categoria_producto');
    }
}
