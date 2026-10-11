<?php

namespace App\Support\Navegacion;

/**
 * Una opción del menú ya resuelta para el usuario. Si la ruta aún no existe, $url es null y se
 * muestra deshabilitada («Pronto»).
 */
final readonly class Opcion
{
    public function __construct(
        public string $clave,
        public string $etiqueta,
        public string $icono,
        public ?string $url,
        public bool $activa,
    ) {}

    public function disponible(): bool
    {
        return $this->url !== null;
    }
}
