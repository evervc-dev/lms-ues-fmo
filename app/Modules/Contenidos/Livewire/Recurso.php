<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ver recurso (RF11, RF12): PDF, página, enlace o video integrado. Registra la apertura una vez al entrar y, con un
 * latido desde la página, el tiempo con la pestaña visible (RF13).
 */
#[Layout('layouts::app')]
class Recurso extends Component
{
    use PaginaDeSeccion;

    #[Locked]
    public string $recursoUlid = '';

    /** @var array<string, mixed> */
    private array $datos = [];

    public function mount(string $recurso, ContenidoService $contenidos): void
    {
        $this->recursoUlid = $recurso;
        $this->datos = $contenidos->recurso(auth()->user(), $this->seccionId(), $recurso);
        $contenidos->registrarApertura(auth()->user(), $this->seccionId(), $this->datos['recurso']);
        $this->pdf = (string) ($this->datos['recurso']->pdf_mode ?? 'viewer');
        // Solo quien edita carga el HTML en el estado del componente: al estudiante no le hace falta viajar con él.
        $this->texto = $contenidos->puedeGestionar(auth()->user(), $this->seccionId())
            ? (string) ($this->datos['recurso']->html_content ?? '')
            : '';
    }

    public string $pdf = '';

    /** Contenido de la página en el editor del docente (RF11). Lo sanea el Service al guardarlo. */
    public string $texto = '';

    /**
     * Segundos con la pestaña visible desde el último envío (RF13, CP-RF13-02). Sin aviso: corre en segundo plano.
     */
    public function latido(int $segundos, ContenidoService $contenidos): void
    {
        $contenidos->registrarTiempo(auth()->user(), $this->seccionId(), $this->recursoUlid, $segundos);
        $this->skipRender();
    }

    public function marcarLeido(ContenidoService $contenidos): void
    {
        $contenidos->marcarLeido(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id);
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Recurso marcado como completado.'));
    }

    /**
     * El docente cambia, ya publicado el archivo, si el PDF se ve incrustado o solo se descarga (RF11).
     */
    public function cambiarModoPdf(ContenidoService $contenidos): void
    {
        $this->validate(['pdf' => 'required|in:'.implode(',', array_keys(ContenidoService::MODOS_PDF))], [], ['pdf' => __('modo')]);

        $contenidos->cambiarModoPdf(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id, $this->pdf);
        $this->datos = [];
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se actualizó cómo se abre el archivo.'));
    }

    /**
     * El docente reescribe el contenido de una página ya publicada (RF11). El formato se valida aquí; el
     * saneado del HTML y el permiso, en el Service.
     */
    public function editarPagina(ContenidoService $contenidos): void
    {
        $this->validate(['texto' => 'required|string|max:60000'], [], ['texto' => __('contenido')]);

        $contenidos->editarPagina(auth()->user(), $this->seccionId(), (int) $this->datos()['recurso']->id, $this->texto);
        $this->datos = [];
        $this->texto = (string) ($this->datos()['recurso']->html_content ?? '');
        $this->dispatch('aviso', tipo: 'exito', mensaje: __('Se actualizó el contenido de la página.'));
    }

    /**
     * Archivos de una carpeta agrupados por subcarpeta, para mostrar su estructura (RF11).
     *
     * @param  Collection<int, object>  $archivos
     * @return array<string, array<int, object>>
     */
    public static function arbol(Collection $archivos): array
    {
        $grupos = [];
        foreach ($archivos as $archivo) {
            $directorio = dirname((string) $archivo->path);
            $grupos[$directorio === '.' ? '' : $directorio][] = $archivo;
        }
        ksort($grupos);

        return $grupos;
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(): array
    {
        if ($this->datos === []) {
            $this->datos = app(ContenidoService::class)->recurso(auth()->user(), $this->seccionId(), $this->recursoUlid);
        }

        return $this->datos;
    }

    /**
     * Enlace embebible de YouTube o Drive, o null (RF12). La lógica vive en el Service; aquí solo se delega.
     */
    public static function embebido(?string $url): ?string
    {
        return ContenidoService::embebido($url);
    }

    public function render(ContenidoService $contenidos): View
    {
        $datos = $this->datos();

        return $this->paginaDeSeccion('modules.contenidos.recurso', $datos + [
            'video' => $datos['recurso']->resource_type === 'video' ? ContenidoService::embebido($datos['recurso']->url) : null,
            'esEstudiante' => auth()->user()->hasRole('estudiante'),
            'latido' => ContenidoService::LATIDO_SEGUNDOS,
            'gestiona' => $contenidos->puedeGestionar(auth()->user(), $this->seccionId()),
            'modosPdf' => ContenidoService::MODOS_PDF,
            'arbol' => self::arbol($datos['archivos']),
        ]);
    }
}
