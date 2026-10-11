<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inicio de sesión de desarrollo
    |--------------------------------------------------------------------------
    |
    | «Entrar como…» permite elegir un usuario sembrado sin Google. Solo existe
    | en local y staging; en producción se ignora aunque esté activo
    | (docs/12 Desarrollo/Setup del entorno.md).
    |
    */

    'dev_login' => (bool) env('LMS_DEV_LOGIN', false),

];
