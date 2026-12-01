<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Avisos del tramite segun la relacion de pendientes del area
    |--------------------------------------------------------------------------
    |
    | Lo que la oficina reporta de cada docente para el pago de un periodo:
    | al particular que no firmo su contrato o no presento su informe se le
    | avisa que lo tiene pendiente; al UNAP con el informe recibido se le
    | confirma, y se le aclara que no emite recibo por honorarios.
    |
    | Las listas estan en database/data/avisos_tramite.php y son una foto de
    | la relacion del area a la fecha de corte: el aviso lo dice, para que
    | quien ya regularizo sepa que puede ignorarlo.
    |
    */

    // false oculta todos los avisos sin borrar las listas.
    'activo' => true,

    // Si tiene DNI, solo ellos ven los avisos (para probar). Vacio = todos.
    'solo_para' => [],

    'periodo' => 'semanas 1 al 8',
    'corte' => '1 de diciembre de 2026',

    // Hasta cuando puede regularizar quien tiene pendientes (hora de Lima).
    // Pasado el plazo el aviso sigue, pero dice que ya es de su entera
    // responsabilidad.
    'plazo' => '2026-12-03 23:59',
    'plazo_texto' => 'jueves 3 de diciembre',

    'listas' => require base_path('database/data/avisos_tramite.php'),

];
