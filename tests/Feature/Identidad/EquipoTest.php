<?php

it('muestra el equipo sin sesión, con la foto de cada integrante o la imagen genérica', function () {
    foreach (config('equipo.integrantes') as $integrante) {
        expect(public_path('img/equipo/'.($integrante['foto'] ?? 'sin-foto.webp')))->toBeFile();
    }

    $this->get(route('equipo'))
        ->assertOk()
        ->assertSee('img/escudo-ues.svg')
        ->assertSee('Vásquez')
        ->assertSee('img/equipo/vc21033.webp')
        ->assertSee('img/equipo/sin-foto.webp')
        ->assertDontSee('Tailwind CSS');
});

it('enlaza la página del equipo desde el inicio de sesión, que muestra el escudo de la UES', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('img/escudo-ues.svg')
        ->assertSeeText('Iniciar sesión con Google')
        ->assertSee(route('equipo'))
        ->assertSeeText('Equipo de desarrollo');
});
