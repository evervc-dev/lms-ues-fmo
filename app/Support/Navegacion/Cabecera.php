<?php

namespace App\Support\Navegacion;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos del Layout Aplicación: usuario, menú, período activo y avisos sin leer
 * (docs/13 Layout/Layout base.md). El layout los pide al inicio; no se usa un view composer
 * porque Blade compila los componentes anónimos con namespace bajo un nombre con hash.
 */
class Cabecera
{
    public function __construct(private Menu $menu) {}

    /**
     * @return array{usuario: User, iniciales: string, menu: array{grupos: array<int, array{titulo: ?string, opciones: array<int, Opcion>}>, conTitulos: bool}, periodoActivo: ?string, avisosSinLeer: int}
     */
    public function datos(): array
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return [
            'usuario' => $usuario,
            'iniciales' => Str::upper(Str::substr($usuario->first_name, 0, 1).Str::substr($usuario->last_name, 0, 1)),
            'menu' => $this->menu->para($usuario),
            'periodoActivo' => DB::table('academic_periods')->where('status', 'active')->value('name'),
            'avisosSinLeer' => $usuario->unreadNotifications()->count(),
        ];
    }
}
