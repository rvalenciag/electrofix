<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pago';

    public $timestamps = false;

    protected $fillable = [
        'monto',
        'metodo_pago',
        'estado',
        'fecha_hora',
        'fecha_vencimiento_qr',
        'fecha_hora_confirmacion',
        'id_compra',
        'id_cambio_producto',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha_hora' => 'datetime',
            'fecha_vencimiento_qr' => 'datetime',
            'fecha_hora_confirmacion' => 'datetime',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'id_compra');
    }
}
