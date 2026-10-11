<?php

namespace App\Modules\Identidad\Livewire;

use App\Modules\Identidad\Services\IntegracionService;
use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Integraciones (RNF09, maqueta 51).
 */
#[Layout('layouts::app')]
class Integraciones extends Component
{
    use PaginaLivewire;

    /** @var array<string, array<string, string>> */
    public array $datos = [];

    public function mount(IntegracionService $integraciones): void
    {
        foreach ($integraciones->listar(auth()->user()) as $clave => $i) {
            $this->datos[$clave] = collect($i['campos'])->map(fn ($c) => $c['valor'])->all();
        }
    }

    public function guardar(string $clave, IntegracionService $integraciones): void
    {
        $integraciones->guardar(auth()->user(), $clave, $this->datos[$clave] ?? []);
        foreach (IntegracionService::DEFINICION[$clave][1] as $campo => [, $secreto]) {
            if ($secreto) {
                $this->datos[$clave][$campo] = '';
            }
        }
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Configuración guardada (cifrada).'));
    }

    public function render(IntegracionService $integraciones): View
    {
        return $this->pagina('modules.identidad.integraciones', ['integraciones' => $integraciones->listar(auth()->user())]);
    }
}
