<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuracion';

    public $timestamps = false;

    protected $primaryKey = 'id';

    protected $fillable = [
        'id',
        'plazo_vigencia_reserva',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'plazo_vigencia_reserva' => 'integer',
        ];
    }
}
