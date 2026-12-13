<?php

namespace App\Support;

use App\Models\Estudiante;
use App\Models\Periodo;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * El puntaje del simulacro que ve cada estudiante.
 *
 * Sale de config/simulacro_resultados.php. Quien esta en la lista sin
 * puntaje no se presento; quien se inscribio y ni figura en la lista,
 * tampoco. A los dos se les muestra 0, como en el reporte oficial.
 */
class SimulacroResultados
{
    /** Si hay resultados publicados para este ciclo. */
    public function publicados(?int $periodoId = null): bool
    {
        if (! config('simulacro_resultados.activo')) {
            return false;
        }

        $periodoId ??= optional(Periodo::actual())->id;

        return $periodoId !== null && (int) $periodoId === (int) config('simulacro_resultados.periodos_id');
    }

    /** La fila del estudiante en la lista de resultados, si figura. */
    public function buscar(?string $dni): ?array
    {
        $dni = trim((string) $dni);

        return $dni === '' ? null : (config('simulacro_resultados.resultados')[$dni] ?? null);
    }

    /**
     * Si el estudiante tiene algo que ver en la seccion: figura en la lista o
     * estaba inscrito. Sirve para mostrarle el menu aunque administracion
     * haya cerrado el simulacro despues del examen.
     */
    public function alcanza(?Estudiante $estudiante): bool
    {
        if (! $estudiante || ! $this->publicados()) {
            return false;
        }

        if ($this->buscar($estudiante->nro_documento) !== null) {
            return true;
        }

        try {
            return DB::table('inscripcion_simulacros')
                ->where('estudiantes_id', $estudiante->id)
                ->where('periodos_id', config('simulacro_resultados.periodos_id'))
                ->exists();
        } catch (Throwable $e) {
            return false;
        }
    }
}
