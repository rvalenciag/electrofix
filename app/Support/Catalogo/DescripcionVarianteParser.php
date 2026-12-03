<?php

namespace App\Support\Catalogo;

use Illuminate\Support\Str;

class DescripcionVarianteParser
{
    private const ETIQUETAS = [
        'incluido' => [
            'titulo' => 'Contenido incluido',
            'estilo' => 'azul',
        ],
        'contenido incluido' => [
            'titulo' => 'Contenido incluido',
            'estilo' => 'azul',
        ],
        'indicaciones' => [
            'titulo' => 'Indicaciones',
            'estilo' => 'ambar',
        ],
        'instalacion' => [
            'titulo' => 'Instalación',
            'estilo' => 'celeste',
        ],
        'precauciones' => [
            'titulo' => 'Precauciones',
            'estilo' => 'rojo',
        ],
        'garantia' => [
            'titulo' => 'Garantía',
            'estilo' => 'verde',
        ],
        'compatibilidad' => [
            'titulo' => 'Compatibilidad',
            'estilo' => 'violeta',
        ],
    ];

    /**
     * @return array{
     *     descripcion: string,
     *     secciones: array<int, array{
     *         titulo: string,
     *         estilo: string,
     *         parrafos: array<int, string>,
     *         elementos: array<int, string>
     *     }>
     * }
     */
    public function parse(?string $descripcion): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', trim((string) $descripcion)) ?: [];
        $descripcionBreve = [];
        $secciones = [];
        $indiceSeccionActual = null;

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            if ($linea === '') {
                continue;
            }

            if (preg_match('/^##\s+(.+?)\s*$/u', $linea, $coincidencias) === 1) {
                $etiqueta = trim($coincidencias[1]);
                $clave = $this->normalizarEtiqueta($etiqueta);
                $formato = self::ETIQUETAS[$clave] ?? [
                    'titulo' => $etiqueta,
                    'estilo' => 'neutro',
                ];

                $secciones[] = [
                    'titulo' => $formato['titulo'],
                    'estilo' => $formato['estilo'],
                    'parrafos' => [],
                    'elementos' => [],
                ];
                $indiceSeccionActual = array_key_last($secciones);

                continue;
            }

            if ($indiceSeccionActual === null) {
                $descripcionBreve[] = $linea;

                continue;
            }

            if (preg_match('/^-\s+(.+)$/u', $linea, $coincidencias) === 1) {
                $secciones[$indiceSeccionActual]['elementos'][] = trim($coincidencias[1]);

                continue;
            }

            $secciones[$indiceSeccionActual]['parrafos'][] = $linea;
        }

        return [
            'descripcion' => implode("\n", $descripcionBreve),
            'secciones' => $secciones,
        ];
    }

    private function normalizarEtiqueta(string $etiqueta): string
    {
        $normalizada = Str::lower(Str::ascii(trim($etiqueta)));

        return preg_replace('/\s+/u', ' ', $normalizada) ?? $normalizada;
    }
}
