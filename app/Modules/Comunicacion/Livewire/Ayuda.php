<?php

namespace App\Modules\Comunicacion\Livewire;

use App\Support\Navegacion\PaginaLivewire;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ayuda en la app (RNF05, maqueta 49): manuales de resources/ayuda (php artisan ayuda:sincronizar).
 * Cada usuario ve la guía de bienvenida y los manuales de sus roles.
 */
#[Layout('layouts::app')]
class Ayuda extends Component
{
    use PaginaLivewire;

    private const POR_ROL = ['estudiante' => 'estudiante', 'docente' => 'docente', 'coordinador' => 'coordinador', 'jefe_departamento' => 'jefe-de-departamento',
        'administrador' => 'administrador', 'soporte_tecnico' => 'soporte-tecnico'];

    #[Locked]
    public ?string $manual = null;

    public function mount(?string $manual = null): void
    {
        $this->manual = $manual;
        abort_if($manual !== null && ! in_array($manual, $this->disponibles(), true), 404);
    }

    /**
     * @return array<int, string>
     */
    private function disponibles(): array
    {
        $propios = collect(self::POR_ROL)->filter(fn ($slug, $rol) => auth()->user()->hasRole($rol))->values();

        return $propios->prepend('bienvenida')->filter(fn ($slug) => File::exists(resource_path("ayuda/{$slug}.md")))->values()->all();
    }

    public function render(): View
    {
        if ($this->manual === null) {
            $manuales = collect($this->disponibles())->map(fn ($slug) => ['slug' => $slug, 'titulo' => Str::of(File::get(resource_path("ayuda/{$slug}.md")))->match('/^# (.+)$/m')->value() ?: $slug]);

            return $this->pagina('modules.comunicacion.ayuda', ['manuales' => $manuales, 'html' => null, 'indice' => []]);
        }

        $html = Str::markdown(File::get(resource_path("ayuda/{$this->manual}.md")), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $indice = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/', function ($m) use (&$indice) {
            $id = Str::slug(strip_tags($m[1]));
            $indice[] = ['id' => $id, 'texto' => strip_tags($m[1])];

            return "<h2 id=\"{$id}\">{$m[1]}</h2>";
        }, $html);

        return $this->pagina('modules.comunicacion.ayuda', ['manuales' => collect(), 'html' => $html, 'indice' => $indice],
            [['etiqueta' => __('Ayuda'), 'url' => route('ayuda')]], titulo: Str::of(strip_tags($html))->before("\n")->value());
    }
}
