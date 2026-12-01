<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Convierte la relacion de pagos de administracion en la lista de docentes que
 * ya pueden emitir su recibo por honorarios.
 *
 *     php artisan rh:importar "NOTIF_DOCENTES PAGO_SEM 1 AL 8 (2026 II).xlsx"
 *
 * Escribe database/data/rh_docentes.php, que lee config/rh_docentes.php. Se
 * vuelve a correr con el Excel de cada pago y se sube el archivo generado.
 *
 * Las columnas se buscan por su titulo y no por su letra: el Excel de cada
 * periodo se arma a mano y una columna movida no debe cambiar a quien se le
 * pide el recibo. Solo entra quien tiene vacia la columna "Estado"; los demas
 * llevan ahi el motivo por el que aun no pueden cobrar (pendiente, no firmo
 * contrato, contrato rechazado).
 */
class ImportarRhDocentes extends Command
{
    protected $signature = 'rh:importar {archivo : Excel de la relacion de pagos}';

    protected $description = 'Genera la lista de docentes que deben emitir recibo por honorarios';

    /** Titulos de columna que se buscan en la cabecera, sin importar mayusculas. */
    private const COLUMNAS = [
        'dni' => 'dni',
        'importe' => 'importe a pagar',
        'concepto' => 'concepto',
        'contrato' => 'contrato',
        'estado' => 'estado',
    ];

    private const DESTINO = 'database/data/rh_docentes.php';

    public function handle(): int
    {
        $archivo = (string) $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");

            return self::FAILURE;
        }

        $lector = IOFactory::createReaderForFile($archivo);
        $lector->setReadDataOnly(true);
        // El Excel trae formato hasta la ultima columna de la hoja; sin este
        // filtro se cargarian miles de celdas vacias por fila.
        $lector->setReadFilter(new class implements IReadFilter {
            public function readCell($columna, $fila, $hoja = ''): bool
            {
                return Coordinate::columnIndexFromString($columna) <= 60;
            }
        });
        $hoja = $lector->load($archivo)->getActiveSheet();

        [$filaCabecera, $columnas] = $this->cabecera($hoja);

        if ($filaCabecera === null) {
            $this->error('No se encontro la cabecera: hace falta una columna titulada "DNI".');

            return self::FAILURE;
        }

        $faltan = array_diff(array_keys(self::COLUMNAS), array_keys($columnas));
        if ($faltan !== []) {
            $this->error('Faltan columnas en la cabecera: '.implode(', ', $faltan));

            return self::FAILURE;
        }

        $lista = [];
        $excluidos = [];
        $errores = [];

        for ($fila = $filaCabecera + 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $dni = trim((string) $this->valor($hoja, $columnas['dni'], $fila));

            if (! preg_match('/^\d{8}$/', $dni)) {
                continue;   // filas de totales o en blanco
            }

            $estado = trim((string) $this->valor($hoja, $columnas['estado'], $fila));
            if ($estado !== '') {
                $excluidos[$estado] = ($excluidos[$estado] ?? 0) + 1;
                continue;
            }

            $importe = $this->valor($hoja, $columnas['importe'], $fila);
            $concepto = trim(preg_replace('/\s+/u', ' ', (string) $this->valor($hoja, $columnas['concepto'], $fila)));
            $contrato = rtrim(trim((string) $this->valor($hoja, $columnas['contrato'], $fila)), '.');

            if (! is_numeric($importe) || (float) $importe <= 0) {
                $errores[] = "fila {$fila} ({$dni}): sin importe";
                continue;
            }
            if ($concepto === '') {
                $errores[] = "fila {$fila} ({$dni}): sin concepto";
                continue;
            }
            // El concepto cita el contrato; si no coincide con la columna
            // Contrato, alguien pego el texto de otro docente.
            if ($contrato !== '' && ! str_contains($concepto, $contrato)) {
                $errores[] = "fila {$fila} ({$dni}): el concepto no cita su contrato {$contrato}";
                continue;
            }
            if (isset($lista[$dni])) {
                $errores[] = "fila {$fila}: DNI {$dni} repetido";
                continue;
            }

            $monto = (float) $importe;
            $lista[$dni] = [
                'monto' => floor($monto) == $monto ? (int) $monto : round($monto, 2),
                'concepto' => $concepto,
            ];
        }

        foreach ($excluidos as $estado => $n) {
            $this->line("  fuera de la lista por estado \"{$estado}\": {$n}");
        }

        if ($errores !== []) {
            $this->error('El Excel tiene filas que no se pueden usar; no se genero nada:');
            foreach ($errores as $e) {
                $this->line("  {$e}");
            }

            return self::FAILURE;
        }

        if ($lista === []) {
            $this->error('Ningun docente quedo en la lista.');

            return self::FAILURE;
        }

        ksort($lista, SORT_STRING);
        $this->escribir($lista, basename($archivo));

        $total = array_sum(array_column($lista, 'monto'));
        $this->info(sprintf('Lista generada: %d docentes, S/ %s en total -> %s',
            count($lista), number_format($total, 2, '.', ','), self::DESTINO));

        return self::SUCCESS;
    }

    /**
     * @return array{0: ?int, 1: array<string, int>}
     */
    private function cabecera($hoja): array
    {
        $ultima = Coordinate::columnIndexFromString($hoja->getHighestDataColumn());

        for ($fila = 1; $fila <= min(30, $hoja->getHighestDataRow()); $fila++) {
            $titulos = [];
            for ($col = 1; $col <= $ultima; $col++) {
                $titulo = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $hoja->getCellByColumnAndRow($col, $fila)->getValue())));
                if ($titulo !== '' && ! isset($titulos[$titulo])) {
                    $titulos[$titulo] = $col;
                }
            }

            if (! isset($titulos['dni'])) {
                continue;
            }

            $columnas = [];
            foreach (self::COLUMNAS as $clave => $titulo) {
                if (isset($titulos[$titulo])) {
                    $columnas[$clave] = $titulos[$titulo];
                }
            }

            return [$fila, $columnas];
        }

        return [null, []];
    }

    /** Valor de la celda; si es formula, el que Excel dejo calculado. */
    private function valor($hoja, int $col, int $fila)
    {
        $celda = $hoja->getCellByColumnAndRow($col, $fila);

        return $celda->isFormula() ? $celda->getOldCalculatedValue() : $celda->getValue();
    }

    private function escribir(array $lista, string $origen): void
    {
        $lineas = [];
        foreach ($lista as $dni => $d) {
            $lineas[] = sprintf("    '%s' => ['monto' => %s, 'concepto' => %s],",
                $dni, var_export($d['monto'], true), var_export($d['concepto'], true));
        }

        $contenido = "<?php\n\n"
            ."// Generado con: php artisan rh:importar \"{$origen}\"\n"
            ."// No editar a mano: corregir el Excel y volver a generarlo.\n\n"
            ."return [\n".implode("\n", $lineas)."\n];\n";

        $ruta = base_path(self::DESTINO);
        if (! is_dir(dirname($ruta))) {
            mkdir(dirname($ruta), 0775, true);
        }
        file_put_contents($ruta, $contenido);
    }
}
