<?php

namespace App\Libraries;

use App\Models\NovedadModel;
use App\Models\OrdenServicioModel;
use App\Models\PersonalModel;
use App\Models\TipoNovedadModel;

/**
 * Motor de cálculo de la grilla de novedades (sección 5 del documento
 * funcional). 3 queries por rango, matriz resuelta en PHP — nada de una
 * query por casilla.
 */
class GrillaNovedades
{
    public static function calcular(int $id_cuenta, string $desde, string $hasta, array $filtros = []): array
    {
        $personalModel = new PersonalModel();
        $novedadModel  = new NovedadModel();
        $osModel       = new OrdenServicioModel();
        $tipoModel     = new TipoNovedadModel();

        $personas  = $personalModel->getParaGrilla($id_cuenta, $filtros);
        $novedades = $novedadModel->getCruzadasEnCuenta($id_cuenta, $desde, $hasta);
        $guias     = $osModel->getGuiasCruzandoRango($id_cuenta, $desde, $hasta);
        $mapaTipos = $tipoModel->getMapaPorCodigo($id_cuenta);

        $novedadesPorPersona = [];
        foreach ($novedades as $n) {
            $novedadesPorPersona[(int) $n['id_personal']][] = $n;
        }

        $hoy = date('Y-m-d');
        $diasGuiaPorChofer = [];
        foreach ($guias as $os) {
            if (empty($os['id_chofer'])) {
                continue;
            }
            $dias = GrillaCalculoComun::resolverDiasGuia($os, $hoy);
            foreach ($dias as $fecha => $info) {
                if ($fecha < $desde || $fecha > $hasta) {
                    continue;
                }
                $diasGuiaPorChofer[(int) $os['id_chofer']][$fecha] = $info + ['id_orden_servicio' => $os['id_orden_servicio']];
            }
        }

        $dias = self::rangoDeFechas($desde, $hasta);

        $celdas = [];
        foreach ($personas as $p) {
            $idPersonal        = (int) $p['id_personal'];
            $novedadesPersona  = $novedadesPorPersona[$idPersonal] ?? [];
            $diasGuiaDePersona = $diasGuiaPorChofer[$idPersonal] ?? [];

            foreach ($dias as $fecha) {
                $celda = null;

                // Capa 1: novedad manual.
                foreach ($novedadesPersona as $n) {
                    if ($fecha >= $n['fecha_desde'] && $fecha <= $n['fecha_hasta']) {
                        $celda = [
                            'motivo'      => 'novedad',
                            'codigo'      => $n['tipo_codigo'],
                            'letra'       => $n['letra'],
                            'color'       => $n['color'],
                            'descripcion' => $n['tipo_descripcion'],
                            'id_novedad'  => (int) $n['id_novedad'],
                            'atenuado'    => false,
                        ];
                        break;
                    }
                }

                // Capa 2: guía.
                if (!$celda && isset($diasGuiaDePersona[$fecha])) {
                    $info = $diasGuiaDePersona[$fecha];
                    $tipo = $mapaTipos[$info['codigo']] ?? null;
                    $celda = [
                        'motivo'             => 'guia',
                        'codigo'             => $info['codigo'],
                        'letra'              => $tipo['letra'] ?? $info['codigo'],
                        'color'              => $tipo['color'] ?? '#CCCCCC',
                        'descripcion'        => $tipo['descripcion'] ?? $info['codigo'],
                        'id_orden_servicio'  => $info['id_orden_servicio'],
                        'atenuado'           => $info['atenuado'],
                    ];
                }

                // Capa 3: roster.
                if (!$celda && !empty($p['roster_id'])) {
                    $codigo = RosterCalculo::resolverDia($p, $fecha);
                    $tipo   = $mapaTipos[$codigo] ?? null;
                    $celda = [
                        'motivo'      => 'roster',
                        'codigo'      => $codigo,
                        'letra'       => $tipo['letra'] ?? $codigo,
                        'color'       => $tipo['color'] ?? '#EEEEEE',
                        'descripcion' => $tipo['descripcion'] ?? $codigo,
                        'atenuado'    => $fecha > $hoy,
                    ];
                }

                $celdas[$idPersonal][$fecha] = $celda;
            }
        }

        return [
            'personas' => $personas,
            'dias'     => $dias,
            'celdas'   => $celdas,
        ];
    }

    private static function rangoDeFechas(string $desde, string $hasta): array
    {
        $dias   = [];
        $actual = new \DateTime($desde);
        $fin    = new \DateTime($hasta);
        while ($actual <= $fin) {
            $dias[] = $actual->format('Y-m-d');
            $actual->modify('+1 day');
        }
        return $dias;
    }
}
