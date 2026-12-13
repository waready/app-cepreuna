<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Convierte el Excel de resultados del simulacro en la lista que el panel del
 * estudiante consulta para mostrarle su puntaje.
 *
 *     php artisan simulacro:resultados "resultados.xlsx"
 *
 * Escribe database/data/simulacro_resultados.php, que lee
 * config/simulacro_resultados.php. Solo guarda area y puntaje: el ranking no
 * se publica en el panel.
 *
 * Quien figura sin puntaje no se presento; se guarda sin puntaje y el panel le
 * muestra 0. Las columnas se buscan por su titulo, no por su letra.
 */
class ImportarResultadosSimulacro extends Command
{
    protected $signature = 'simulacro:resultados {archivo : Excel de resultados del simulacro}';

    protected $description = 'Genera la lista de puntajes del simulacro para el panel del estudiante';

    private const DESTINO = 'database/data/simulacro_resultados.php';

    public function handle(): int
    {
        $archivo = (string) $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo: {$archivo}");

            return self::FAILURE;
        }

        $lector = IOFactory::createReaderForFile($archivo);
        $lector->setReadDataOnly(true);
        $hoja = $lector->load($archivo)->getActiveSheet();

        [$filaCabecera, $col] = $this->cabecera($hoja);

        if ($filaCabecera === null || ! isset($col['dni'], $col['area'], $col['puntaje'])) {
            $this->error('La cabecera debe tener las columnas "DNI", "Área" y una que empiece por "Puntaje".');

            return self::FAILURE;
        }

        $lista = [];
        $errores = [];

        for ($fila = $filaCabecera + 1; $fila <= $hoja->getHighestDataRow(); $fila++) {
            $dni = trim((string) $hoja->getCellByColumnAndRow($col['dni'], $fila)->getValue());

            if ($dni === '') {
                continue;
            }
            if (! preg_match('/^\d{8}$/', $dni)) {
                $errores[] = "fila {$fila}: DNI \"{$dni}\" no tiene 8 digitos";
                continue;
            }
            if (isset($lista[$dni])) {
                $errores[] = "fila {$fila}: DNI {$dni} repetido";
                continue;
            }

            $area = trim((string) $hoja->getCellByColumnAndRow($col['area'], $fila)->getValue());
            $puntaje = $hoja->getCellByColumnAndRow($col['puntaje'], $fila)->getValue();

            if ($puntaje !== null && $puntaje !== '' && ! is_numeric($puntaje)) {
                $errores[] = "fila {$fila} ({$dni}): puntaje \"{$puntaje}\" no es un numero";
                continue;
            }

            $lista[$dni] = [
                'area' => mb_convert_case(mb_strtolower($area), MB_CASE_TITLE),
                'puntaje' => ($puntaje === null || $puntaje === '') ? null : round((float) $puntaje, 3),
            ];
        }

        if ($errores !== []) {
            $this->error('El Excel tiene filas que no se pueden usar; no se genero nada:');
            foreach ($errores as $e) {
                $this->line("  {$e}");
            }

            return self::FAILURE;
        }

        ksort($lista, SORT_STRING);
        $this->escribir($lista, basename($archivo));

        $presentes = count(array_filter($lista, fn ($r) => $r['puntaje'] !== null));
        $this->info(sprintf('Lista generada: %d estudiantes, %d con puntaje y %d sin presentarse -> %s',
            count($lista), $presentes, count($lista) - $presentes, self::DESTINO));

        return self::SUCCESS;
    }

    /**
     * @return array{0: ?int, 1: array<string, int>}
     */
    private function cabecera($hoja): array
    {
        $ultima = Coordinate::columnIndexFromString($hoja->getHighestDataColumn());

        for ($fila = 1; $fila <= min(20, $hoja->getHighestDataRow()); $fila++) {
            $col = [];
            for ($c = 1; $c <= $ultima; $c++) {
                $titulo = mb_strtolower(trim((string) $hoja->getCellByColumnAndRow($c, $fila)->getValue()));
                if ($titulo === 'dni') {
                    $col['dni'] = $c;
                } elseif ($titulo === 'área' || $titulo === 'area') {
                    $col['area'] = $c;
                } elseif (! isset($col['puntaje']) && str_starts_with($titulo, 'puntaje')) {
                    $col['puntaje'] = $c;
                }
            }

            if (isset($col['dni'])) {
                return [$fila, $col];
            }
        }

        return [null, []];
    }

    private function escribir(array $lista, string $origen): void
    {
        $lineas = [];
        foreach ($lista as $dni => $r) {
            $lineas[] = sprintf("    '%s' => ['area' => %s, 'puntaje' => %s],",
                $dni, var_export($r['area'], true), var_export($r['puntaje'], true));
        }

        $contenido = "<?php\n\n"
            ."// Generado con: php artisan simulacro:resultados \"{$origen}\"\n"
            ."// No editar a mano: corregir el Excel y volver a generarlo.\n"
            ."// puntaje null = no se presento (el panel muestra 0).\n\n"
            ."return [\n".implode("\n", $lineas)."\n];\n";

        $ruta = base_path(self::DESTINO);
        if (! is_dir(dirname($ruta))) {
            mkdir(dirname($ruta), 0775, true);
        }
        file_put_contents($ruta, $contenido);
    }
}
