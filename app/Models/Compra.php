<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $table = 'compra';

    public $timestamps = false;

    protected $fillable = [
        'anticipo',
        'total',
        'estado',
        'modalidad_entrega',
        'datos_envio',
        'fecha_hora',
        'fecha_hora_vencimiento',
        'fecha_hora_cancelacion',
        'id_vendedor',
        'id_cliente',
    ];

    protected function casts(): array
    {
        return [
            'anticipo' => 'decimal:2',
            'total' => 'decimal:2',
            'fecha_hora' => 'datetime',
            'fecha_hora_vencimiento' => 'datetime',
            'fecha_hora_cancelacion' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_cliente');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_vendedor');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_compra');
    }
}
