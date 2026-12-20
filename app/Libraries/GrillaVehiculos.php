<?php

namespace App\Libraries;

use App\Models\EquipoModel;
use App\Models\OrdenServicioModel;

/**
 * Motor de cálculo de Disponibilidad de vehículos (sección 5.3 del
 * documento funcional). Reusa GrillaCalculoComun para que una OS de guía se
 * pinte exactamente igual acá que en la grilla de novedades del chofer.
 */
class GrillaVehiculos
{
    public static function calcular(int $id_cuenta, string $desde, string $hasta, array $filtros = []): array
    {
        $equipoModel = new EquipoModel();
        $osModel     = new OrdenServicioModel();

        $equipos = $equipoModel->getEquiposActivos($id_cuenta);
        if (!empty($filtros['id_equipo'])) {
            $equipos = array_values(array_filter($equipos, fn ($e) => (int) $e['id_equipo'] === (int) $filtros['id_equipo']));
        }

        $guias = $osModel->getGuiasCruzandoRango($id_cuenta, $desde, $hasta);

        $hoy = date('Y-m-d');
        $diasPorEquipo = [];
        foreach ($guias as $os) {
            if (empty($os['id_equipo'])) {
                continue;
            }
            $dias = GrillaCalculoComun::resolverDiasGuia($os, $hoy);
            foreach ($dias as $fecha => $info) {
                if ($fecha < $desde || $fecha > $hasta) {
                    continue;
                }
                $diasPorEquipo[(int) $os['id_equipo']][$fecha] = $info + [
                    'id_orden_servicio' => $os['id_orden_servicio'],
                    'chofer'            => trim(($os['chofer_apellido'] ?? '') . ', ' . ($os['chofer_nombre'] ?? ''), ', '),
                    'cliente'           => $os['cliente_nombre'] ?? '',
                ];
            }
        }

        $dias = self::rangoDeFechas($desde, $hasta);

        $vehiculos = [];
        foreach ($equipos as $eq) {
            $idEquipo  = (int) $eq['id_equipo'];
            $diasEquipo = $diasPorEquipo[$idEquipo] ?? [];

            $evento = [];
            foreach ($dias as $fecha) {
                $evento[$fecha] = $diasEquipo[$fecha] ?? null;
            }

            $tramos = self::armarTramos($dias, $diasEquipo);

            $vehiculos[] = [
                'equipo'  => $eq,
                'evento'  => $evento,
                'tramos'  => $tramos,
            ];
        }

        return [
            'vehiculos' => $vehiculos,
            'dias'      => $dias,
        ];
    }

    /**
     * Agrupa los días consecutivos de un mismo id_orden_servicio en un solo
     * tramo (para el colspan de las filas Chofer/Cliente). Los días sin
     * servicio se devuelven como tramos individuales (sin agrupar).
     */
    private static function armarTramos(array $dias, array $diasEquipo): array
    {
        $tramos = [];
        $actual = null;

        foreach ($dias as $fecha) {
            $info = $diasEquipo[$fecha] ?? null;
            $idOs = $info['id_orden_servicio'] ?? null;

            if ($idOs !== null && $actual && $actual['id_orden_servicio'] === $idOs) {
                $actual['colspan']++;
                continue;
            }

            if ($actual) {
                $tramos[] = $actual;
            }

            $actual = [
                'id_orden_servicio' => $idOs,
                'chofer'            => $info['chofer'] ?? null,
                'cliente'           => $info['cliente'] ?? null,
                'colspan'           => 1,
            ];
        }
        if ($actual) {
            $tramos[] = $actual;
        }

        return $tramos;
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
