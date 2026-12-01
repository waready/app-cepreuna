<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Emision de recibos por honorarios
    |--------------------------------------------------------------------------
    |
    | Lo que ve en "Tramite" el docente que ya puede emitir su recibo por
    | honorarios: el monto, el concepto para copiar en SUNAT, los datos fijos
    | del formulario y el boton para mandar el PDF por WhatsApp.
    |
    | La lista de docentes sale del Excel de la relacion de pagos con
    |
    |     php artisan rh:importar "archivo.xlsx"
    |
    | que escribe database/data/rh_docentes.php. Para el siguiente pago se
    | vuelve a correr con el Excel nuevo y se actualizan aqui el periodo y el
    | plazo.
    |
    */

    // false oculta el bloque a todos sin borrar la lista.
    'activo' => true,

    // Mientras se prueba, solo lo ven estos DNI. Vaciar la lista para
    // mostrarlo a todos los docentes de database/data/rh_docentes.php.
    'solo_para' => ['41401954'],

    'periodo' => 'Semanas 1 al 8 del ciclo agosto - diciembre 2026-II',

    // Hora de Lima. Pasado el plazo el bloque sigue visible, pero avisa que
    // el envio tardio queda bajo responsabilidad del docente.
    'plazo' => '2026-12-02 12:00',
    'plazo_texto' => 'miércoles 2 de diciembre, hasta las 12:00 del mediodía',

    'ruc' => '20145496170',
    'forma_pago' => 'Al contado',
    'medio_pago' => 'Depósito en cuenta',

    // WhatsApp de la oficina que recibe los PDF: codigo de pais y sin espacios.
    'whatsapp' => '51930500486',

    'docentes' => require base_path('database/data/rh_docentes.php'),

];
