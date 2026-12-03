{{-- Envoltura HTML de las variantes de inicio de sesión que no usan la tarjeta del Layout Invitado. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-fondo">
<head>
    @include('layouts::partials.head', ['title' => __('Iniciar sesión')])
</head>
<body class="min-h-full font-sans text-texto antialiased">
    @yield('contenido')
    <x-ui.selector-variantes ruta="login" :variantes="$variantes" :actual="$variante" />
</body>
</html>
