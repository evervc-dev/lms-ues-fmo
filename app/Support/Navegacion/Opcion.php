<?php

namespace App\Support\Navegacion;

/**
 * Una opción del menú ya resuelta para el usuario. Si la ruta aún no existe, $url es null y se
 * muestra deshabilitada («Pronto»); si es una página provisional del registro de vistas, $pendiente es true.
 * $contador es lo que queda por atender detrás de la opción (0 si no lleva contador).
 */
final readonly class Opcion
{
    public function __construct(
        public string $clave,
        public string $etiqueta,
        public string $icono,
        public ?string $url,
        public bool $activa,
        public bool $pendiente = false,
        public int $contador = 0,
    ) {}

    public function disponible(): bool
    {
        return $this->url !== null;
    }
}
