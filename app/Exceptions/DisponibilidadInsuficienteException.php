<?php

namespace App\Exceptions;

use RuntimeException;

class DisponibilidadInsuficienteException extends RuntimeException
{
    /**
     * @param array<int, array{
     *     producto: string,
     *     variante: string,
     *     solicitadas: int,
     *     disponibles: int
     * }> $conflictos
     */
    public function __construct(
        public readonly array $conflictos,
    ) {
        parent::__construct('La disponibilidad actual no alcanza para todos los productos solicitados.');
    }
}
