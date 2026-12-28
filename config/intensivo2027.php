<?php

// No reutilizar enlaces de otro periodo. Semanas: 1 => ['video' => ..., 'pdf' => ...].
return [
    'seminarios' => [
        'titulo' => 'Seminarios de Idiomas',
        'descripcion' => 'Clases grabadas de los miércoles del ciclo intensivo.',
        'total_semanas' => 8,
        'con_cuadernillo' => true,
        'grupos' => [
            'ingles' => ['nombre' => 'Inglés', 'color' => '#2563eb', 'semanas' => []],
            'quechua' => ['nombre' => 'Quechua', 'color' => '#b45309', 'semanas' => []],
            'aimara' => ['nombre' => 'Aimara', 'color' => '#15803d', 'semanas' => []],
        ],
    ],
    'reforzamiento' => [
        'titulo' => 'Reforzamiento de cursos',
        'total_semanas' => 8,
        'grupos' => [
            'biologia-anatomia' => ['nombre' => 'Biología y Anatomía', 'semanas' => []],
            'quimica' => ['nombre' => 'Química', 'semanas' => []],
            'fisica' => ['nombre' => 'Física', 'semanas' => []],
            'educacion-civica' => ['nombre' => 'Educación Cívica', 'semanas' => []],
            'economia' => ['nombre' => 'Economía', 'semanas' => []],
            'historia-geografia' => ['nombre' => 'Historia y Geografía', 'semanas' => []],
        ],
    ],
];
