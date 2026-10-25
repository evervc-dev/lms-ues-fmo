<?php

namespace App\Modules\Contenidos\Livewire;

use App\Modules\Contenidos\Services\ContenidoService;
use App\Support\Navegacion\FormularioPorPasos;
use App\Support\Navegacion\PaginaDeSeccion;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Agregar un recurso a una unidad (RF11, RF12). Va en página y no en un modal: pasa de 6 campos, el
 * formulario cambia según el tipo y lleva subida de archivo (docs/13 Layout/Layout base.md).
 */
#[Layout('layouts::app')]
class NuevoRecurso extends Component
{
    use FormularioPorPasos;
    use PaginaDeSeccion;
    use WithFileUploads;

    #[Locked]
    public int $unidadId;

    public string $tipo = 'file';

    public string $tituloRecurso = '';

    public string $descripcion = '';

    public string $url = '';

    public string $texto = '';

    public string $pdf = 'viewer';

    /** @var TemporaryUploadedFile|null */
    public $archivo = null;

    /**
     * Archivos de la carpeta elegida en el navegador (RF11).
     *
     * @var array<int, TemporaryUploadedFile>
     */
    public array $archivos = [];

    /**
     * Ruta relativa de cada archivo dentro de la carpeta, en el mismo orden que `$archivos`. La escribe el
     * navegador (`webkitRelativePath`) desde el componente Alpine; el Service la normaliza y la valida.
     *
     * @var array<int, string>
     */
    public array $rutas = [];

    public function mount(int $unidad, ContenidoService $contenidos): void
    {
        $this->unidadId = $unidad;
        // Comprueba el permiso y el alcance sobre la unidad antes de mostrar el formulario.
        $this->unidad($contenidos);
    }

    /**
     * Qué recurso es, su contenido según el tipo y el resumen para confirmar.
     *
     * @return array<int, array{titulo: string, descripcion?: string, reglas?: array<string, mixed>, atributos?: array<string, string>}>
     */
    public function pasos(): array
    {
        return [
            [
                'titulo' => __('Qué es'),
                'descripcion' => __('Tipo, título y descripción.'),
                'reglas' => ['tipo' => 'required|in:'.implode(',', array_keys(ContenidoService::TIPOS)), 'tituloRecurso' => 'required|string|max:200', 'descripcion' => 'nullable|string|max:500'],
                'atributos' => ['tituloRecurso' => __('título'), 'tipo' => __('tipo')],
            ],
            [
                'titulo' => __('Contenido'),
                'descripcion' => __('El archivo, la carpeta, el texto o el enlace.'),
                'reglas' => [
                    'archivo' => 'nullable|'.ContenidoService::reglaDeArchivo(),
                    'archivos' => 'nullable|array|max:'.ContenidoService::MAXIMO_ARCHIVOS,
                    'archivos.*' => ContenidoService::reglaDeArchivo(),
                    'rutas' => 'nullable|array|max:'.ContenidoService::MAXIMO_ARCHIVOS,
                    'rutas.*' => 'string|max:400',
                    'texto' => 'nullable|string|max:60000',
                    'url' => 'nullable|url:http,https|max:2000',
                ],
                'atributos' => ['archivo' => __('archivo'), 'archivos' => __('carpeta'), 'texto' => __('contenido'), 'url' => __('enlace')],
            ],
            [
                'titulo' => __('Revisar y publicar'),
                'descripcion' => __('Confirme antes de publicarlo en la unidad.'),
            ],
        ];
    }

    /**
     * Mensajes de los límites del archivo, en español y de usted.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $tipos = ['tipos' => implode(', ', ContenidoService::EXTENSIONES)];
        $mb = ['mb' => intdiv(ContenidoService::MAXIMO_KB, 1024)];

        return [
            'archivo.mimes' => __('Solo puede subir archivos :tipos.', $tipos),
            'archivo.extensions' => __('Solo puede subir archivos :tipos.', $tipos),
            'archivo.max' => __('El archivo no puede pasar de :mb MB.', $mb),
            'archivos.max' => __('La carpeta no puede tener más de :n archivos.', ['n' => ContenidoService::MAXIMO_ARCHIVOS]),
            'archivos.*.mimes' => __('Solo puede subir archivos :tipos.', $tipos),
            'archivos.*.extensions' => __('Solo puede subir archivos :tipos.', $tipos),
            'archivos.*.max' => __('El archivo no puede pasar de :mb MB.', $mb),
            'rutas.max' => __('La carpeta no puede tener más de :n archivos.', ['n' => ContenidoService::MAXIMO_ARCHIVOS]),
            'url.url' => __('Escriba una dirección válida que empiece por https://.'),
        ];
    }

    /**
     * Lo que no cabe en una regla de formato: la página necesita texto y la carpeta, archivos.
     */
    protected function validarPaso(int $paso): void
    {
        if ($paso !== 2) {
            return;
        }
        if ($this->tipo === 'page' && trim(strip_tags($this->texto)) === '') {
            throw ValidationException::withMessages(['texto' => __('Escriba el contenido de la página.')]);
        }
        if ($this->tipo === 'folder' && $this->archivos === []) {
            throw ValidationException::withMessages(['archivos' => __('Elija una carpeta con al menos un archivo.')]);
        }
    }

    /**
     * Quita la carpeta elegida para volver a empezar.
     */
    public function quitarCarpeta(): void
    {
        $this->reset('archivos', 'rutas');
        $this->resetValidation(['archivos', 'rutas']);
    }

    public function agregar(ContenidoService $contenidos): void
    {
        $this->validarTodosLosPasos();

        $contenidos->agregarRecurso(auth()->user(), $this->unidadId, [
            'tipo' => $this->tipo, 'titulo' => $this->tituloRecurso, 'descripcion' => $this->descripcion ?: null,
            'url' => $this->url ?: null, 'texto' => $this->texto, 'pdf' => $this->pdf, 'archivo' => $this->archivo,
            'archivos' => $this->archivos, 'rutas' => $this->rutas,
        ]);

        session()->flash('aviso', ['tipo' => 'exito', 'mensaje' => __('Recurso publicado.')]);
        $this->redirectRoute('secciones.contenidos', ['seccion' => $this->seccion], navigate: true);
    }

    public function render(ContenidoService $contenidos): View
    {
        return $this->paginaDeSeccion('modules.contenidos.nuevo-recurso', [
            'unidad' => $this->unidad($contenidos),
            'tipos' => ContenidoService::TIPOS,
            'modosPdf' => ContenidoService::MODOS_PDF,
            'accept' => ContenidoService::accept(),
            'extensiones' => ContenidoService::EXTENSIONES,
            'maximoMb' => intdiv(ContenidoService::MAXIMO_KB, 1024),
            'maximoArchivos' => ContenidoService::MAXIMO_ARCHIVOS,
            'maximoTotalMb' => intdiv(ContenidoService::MAXIMO_TOTAL_KB, 1024),
        ]);
    }

    private function unidad(ContenidoService $contenidos): object
    {
        return $contenidos->unidades(auth()->user(), $this->seccionId())
            ->firstWhere('id', $this->unidadId) ?? abort(404);
    }
}
