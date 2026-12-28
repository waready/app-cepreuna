<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Validation\ValidationException;

final class CalendarioIntensivo
{
    public const SEMANAS = 8;

    public static function semana(DateTimeInterface $fecha): int
    {
        $dia = $fecha->format('Y-m-d');
        if ($dia < '2027-01-25' || $dia > '2027-03-20' || $fecha->format('N') === '7') {
            throw ValidationException::withMessages([
                'fecha' => 'El intensivo tiene clases de lunes a sábado del 25/01 al 20/03 de 2027.',
            ]);
        }

        $inicio = new \DateTimeImmutable('2027-01-25');
        return 1 + intdiv($inicio->diff(new \DateTimeImmutable($dia))->days, 7);
    }
}
