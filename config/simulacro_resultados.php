<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Resultados del simulacro en el panel del estudiante
    |--------------------------------------------------------------------------
    |
    | Con resultados publicados, la seccion Simulacro deja de mostrar la ficha
    | y muestra el puntaje y el area del estudiante. Sin ranking: el puesto no
    | se publica en el panel.
    |
    | La lista sale del Excel de resultados con
    |
    |     php artisan simulacro:resultados "resultados.xlsx"
    |
    | El inscrito que no se presento, o que no figura en la lista, ve 0.
    |
    */

    // false vuelve a mostrar la ficha y oculta los puntajes.
    'activo' => true,

    // Solo se muestran en el ciclo del simulacro: al cambiar de ciclo no
    // deben aparecer los puntajes del anterior.
    'periodos_id' => 10,

    'proceso' => 'Simulacro CEPRE del 13 de diciembre de 2026',
    'maximo' => 3000,

    'resultados' => require base_path('database/data/simulacro_resultados.php'),

];
