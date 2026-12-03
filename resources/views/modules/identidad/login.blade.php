{{--
    Inicio de sesión (RF01, ADR-007): solo con Google @ues.edu.sv. Maqueta 01 y Guía de estilo.
    Tres variantes de diseño que se cambian con ?variante= (selector flotante); cada una en
    resources/views/modules/identidad/login/<variante>.blade.php. Las acciones (botón, errores y avisos)
    son las mismas en todas: login/acciones.blade.php.
--}}
@php
    $variantes = [
        'clasica' => __('Clásica'),
        'dividida' => __('Dividida'),
        'minima' => __('Mínima'),
    ];
    $variante = array_key_exists((string) request('variante'), $variantes) ? (string) request('variante') : 'clasica';
@endphp
@include('modules.identidad.login.'.$variante)
