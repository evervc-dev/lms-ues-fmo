<?php

it('lists the server, the workers, the scheduler and vite', function () {
    $this->artisan('dev', ['--dry-run' => true])
        ->expectsOutputToContain('[web]')
        ->expectsOutputToContain('[workers]')
        ->expectsOutputToContain('[scheduler]')
        ->expectsOutputToContain('[vite]')
        ->doesntExpectOutputToContain('[reverb]')
        ->assertSuccessful();
});

it('adds reverb only when asked', function () {
    $this->artisan('dev', ['--dry-run' => true, '--reverb' => true])
        ->expectsOutputToContain('[reverb]')
        ->assertSuccessful();
});

it('uses queue:listen for the workers when the queue is not redis', function () {
    config(['queue.default' => 'sync']);

    $this->artisan('dev', ['--dry-run' => true])
        ->expectsOutputToContain("'queue:listen' 'sync' '--queue=notificaciones,default,google,importaciones,reportes' '--tries=3'")
        ->assertSuccessful();
});

it('uses horizon for the workers on linux with redis', function () {
    config(['queue.default' => 'redis']);

    $this->artisan('dev', ['--dry-run' => true])
        ->expectsOutputToContain('horizon')
        ->assertSuccessful();
})->skip(PHP_OS_FAMILY === 'Windows', 'Horizon necesita pcntl, que Windows no tiene.');
