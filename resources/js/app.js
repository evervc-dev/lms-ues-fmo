import './bootstrap';
import editorPaginas from './editor-paginas';
import lectorAsistencia from './lector-asistencia';
import selectorCarpeta from './selector-carpeta';

// Alpine lo arranca Livewire en DOMContentLoaded, después de este módulo.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('lectorAsistencia', lectorAsistencia);
    window.Alpine.data('editorPaginas', editorPaginas);
    window.Alpine.data('selectorCarpeta', selectorCarpeta);
});
