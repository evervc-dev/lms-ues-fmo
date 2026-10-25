<?php

namespace App\Support\Navegacion;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Menú unificado (ADR-034): suma las opciones de todos los roles del usuario, agrupadas.
 * Ocultar una opción no autoriza nada: la ruta tiene su middleware `permission:` y el Service su alcance.
 */
class Menu
{
    public function __construct(private Request $request, private Contadores $contadores) {}

    /**
     * @return array{grupos: array<int, array{titulo: ?string, opciones: array<int, Opcion>}>, conTitulos: bool}
     */
    public function para(User $usuario): array
    {
        /** @var array<int, array{titulo: ?string, rol: ?string, opciones: array<int, array<string, mixed>>}> $definicion */
        $definicion = config('navegacion.grupos', []);
        $incluidas = [];
        $grupos = [];

        foreach ($definicion as $grupo) {
            if ($grupo['rol'] !== null && ! $usuario->hasRole($grupo['rol'])) {
                continue;
            }

            $opciones = [];
            foreach ($grupo['opciones'] as $opcion) {
                if (isset($incluidas[$opcion['clave']]) || ! $this->permitida($usuario, $opcion['permiso'] ?? null)) {
                    continue;
                }
                $incluidas[$opcion['clave']] = true;
                $opciones[] = $this->resolver($opcion, $usuario);
            }

            if ($opciones !== []) {
                $grupos[] = ['titulo' => $grupo['titulo'], 'opciones' => $opciones];
            }
        }

        $conTitulo = count(array_filter($grupos, fn (array $grupo) => $grupo['titulo'] !== null));

        return ['grupos' => $grupos, 'conTitulos' => $conTitulo >= 2];
    }

    private function permitida(User $usuario, ?string $permiso): bool
    {
        return $permiso === null || collect(explode('|', $permiso))->contains(fn (string $uno) => $usuario->checkPermissionTo($uno));
    }

    /**
     * @param  array<string, mixed>  $opcion
     */
    private function resolver(array $opcion, User $usuario): Opcion
    {
        $parametros = $opcion['parametros'] ?? [];
        $existe = Route::has($opcion['ruta']);

        return new Opcion(
            clave: $opcion['clave'],
            etiqueta: $opcion['etiqueta'],
            icono: $opcion['icono'],
            url: $existe ? route($opcion['ruta'], $parametros) : null,
            activa: $existe && $this->request->routeIs($opcion['ruta'], $opcion['ruta'].'.*')
                && collect($parametros)->every(fn ($valor, $clave) => $this->request->query($clave) === $valor),
            pendiente: $existe && Vistas::pendiente($opcion['ruta']),
            contador: $existe && isset($opcion['contador']) ? $this->contadores->para($opcion['contador'], $usuario) : 0,
        );
    }
}
