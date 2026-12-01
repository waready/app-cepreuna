<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Las listas de avisos y la del recibo por honorarios salen de Excels
 * distintos. Si se contradicen, un docente veria a la vez "emite tu recibo" y
 * "no firmaste tu contrato"; estas pruebas lo frenan en el CI.
 */
class AvisosTramiteListaTest extends TestCase
{
    private function lista(string $nombre): array
    {
        return config("avisos_tramite.listas.{$nombre}", []);
    }

    public function test_cada_lista_tiene_dni_validos_y_sin_repetir(): void
    {
        foreach (['sin_contrato', 'sin_informe', 'unap_informe_recibido'] as $nombre) {
            $lista = $this->lista($nombre);

            foreach ($lista as $dni) {
                $this->assertIsString($dni, "{$nombre}: los DNI van como texto para no perder ceros");
                $this->assertMatchesRegularExpression('/^\d{8}$/', $dni, "{$nombre}: {$dni}");
            }

            $this->assertSame(count($lista), count(array_unique($lista)), "{$nombre} tiene DNI repetidos");
        }
    }

    public function test_quien_tiene_pendientes_no_esta_en_la_lista_del_recibo(): void
    {
        $recibo = array_map('strval', array_keys(config('rh_docentes.docentes', [])));
        $pendientes = array_merge($this->lista('sin_contrato'), $this->lista('sin_informe'));

        $this->assertSame([], array_values(array_intersect($pendientes, $recibo)));
    }

    public function test_el_plazo_para_regularizar_es_una_fecha_valida(): void
    {
        $this->assertNotFalse(strtotime((string) config('avisos_tramite.plazo')));
        $this->assertNotEmpty(config('avisos_tramite.plazo_texto'));
    }

    public function test_el_unap_recibido_no_tiene_pendientes_ni_recibo(): void
    {
        $recibido = $this->lista('unap_informe_recibido');
        $otros = array_merge(
            $this->lista('sin_contrato'),
            $this->lista('sin_informe'),
            array_map('strval', array_keys(config('rh_docentes.docentes', []))),
        );

        $this->assertSame([], array_values(array_intersect($recibido, $otros)));
    }
}
