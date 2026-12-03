<?php

it('muestra el equipo sin sesión, con la foto de cada integrante o la imagen genérica', function () {
    foreach (config('equipo.integrantes') as $integrante) {
        expect(public_path('img/equipo/'.($integrante['foto'] ?? 'sin-foto.png')))->toBeFile();
    }

    $this->get(route('equipo'))
        ->assertOk()
        ->assertSee('Vásquez')
        ->assertSee('img/equipo/vc21033.jpg')
        ->assertSee('img/equipo/sin-foto.png');
});

it('enlaza la página del equipo desde el inicio de sesión', function () {
    $this->get(route('login'))->assertOk()->assertSee(route('equipo'));
});

it('cambia entre las cuatro variantes de diseño con el escudo de la UES', function (string $variante) {
    $this->get(route('equipo', ['variante' => $variante]))
        ->assertOk()
        ->assertSee('img/escudo-ues.svg')
        ->assertSee('Vásquez')
        ->assertSee(route('equipo', ['variante' => 'mosaico']), false);
})->with(['clasica', 'circular', 'mosaico', 'fichas', 'inexistente']);

it('muestra el inicio de sesión en sus tres variantes con el botón de Google', function (string $variante) {
    $this->get(route('login', ['variante' => $variante]))
        ->assertOk()
        ->assertSee('img/escudo-ues.svg')
        ->assertSeeText('Iniciar sesión con Google')
        ->assertSee(route('login', ['variante' => 'minima']), false);
})->with(['clasica', 'dividida', 'minima', 'equipo', 'inexistente']);
