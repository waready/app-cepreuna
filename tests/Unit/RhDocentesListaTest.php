<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * La lista de recibos por honorarios se genera de un Excel armado a mano.
 * Estas pruebas frenan en el CI una importacion rota antes de que un docente
 * copie en SUNAT un monto o un concepto equivocado.
 */
class RhDocentesListaTest extends TestCase
{
    public function test_cada_docente_tiene_un_dni_un_monto_y_un_concepto_validos(): void
    {
        $lista = config('rh_docentes.docentes');

        $this->assertIsArray($lista);
        $this->assertNotEmpty($lista);

        foreach ($lista as $dni => $fila) {
            $this->assertMatchesRegularExpression('/^\d{8}$/', str_pad((string) $dni, 8, '0', STR_PAD_LEFT), "DNI {$dni}");
            $this->assertIsNumeric($fila['monto'], "monto de {$dni}");
            $this->assertGreaterThan(0, $fila['monto'], "monto de {$dni}");
            $this->assertStringContainsString('-OAJ-UNA-PUNO', $fila['concepto'], "concepto de {$dni}");
        }
    }

    public function test_los_dni_de_prueba_estan_en_la_lista(): void
    {
        $lista = config('rh_docentes.docentes');
        $soloPara = config('rh_docentes.solo_para');

        // Vacia es lo normal fuera de las pruebas: el bloque lo ve toda la lista.
        $this->assertIsArray($soloPara);

        foreach ($soloPara as $dni) {
            $this->assertArrayHasKey($dni, $lista, "el DNI de prueba {$dni} no esta en la lista");
        }
    }

    public function test_el_plazo_es_una_fecha_valida(): void
    {
        $this->assertNotFalse(strtotime((string) config('rh_docentes.plazo')));
    }
}
