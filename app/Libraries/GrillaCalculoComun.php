<?php

namespace App\Libraries;

/**
 * Resolución de los días de una OS de guía a códigos G/GC/FG (secciones 5.2
 * y 5.4 del documento funcional). Compartido por GrillaNovedades (capa 2,
 * perspectiva chofer) y GrillaVehiculos (perspectiva vehículo) para que las
 * dos pinten exactamente lo mismo para una misma OS.
 */
class GrillaCalculoComun
{
    /**
     * @return array<string, array{codigo:string, atenuado:bool}> fecha => info
     */
    public static function resolverDiasGuia(array $os, string $hoy): array
    {
        if ($os['estado'] === 'pendiente') {
            $subida = $os['fecha_inicio_prevista'];
            $bajada = $os['fecha_fin_prevista'] ?? null;
            if (!$bajada) {
                return [$subida => ['codigo' => 'G', 'atenuado' => true]];
            }
            return self::pintarTramo($subida, $bajada, true);
        }

        // en_ejecucion / finalizada
        $subida = $os['fecha_inicio_prevista'];
        $bajada = $os['fecha_fin_real'] ?? null;

        if ($bajada) {
            return self::pintarTramo($subida, $bajada, false);
        }

        // en_ejecucion sin fecha_fin_real todavía: GC hasta hoy, sin FG.
        $dias = [$subida => ['codigo' => 'G', 'atenuado' => false]];
        $cursor = new \DateTime($subida);
        $cursor->modify('+1 day');
        $finCursor = new \DateTime($hoy);
        while ($cursor <= $finCursor) {
            $dias[$cursor->format('Y-m-d')] = ['codigo' => 'GC', 'atenuado' => false];
            $cursor->modify('+1 day');
        }
        return $dias;
    }

    private static function pintarTramo(string $subida, string $bajada, bool $atenuado): array
    {
        if ($subida === $bajada) {
            return [$subida => ['codigo' => 'G', 'atenuado' => $atenuado]];
        }

        $dias = [$subida => ['codigo' => 'G', 'atenuado' => $atenuado]];
        $cursor = new \DateTime($subida);
        $cursor->modify('+1 day');
        $finBajada = new \DateTime($bajada);
        while ($cursor < $finBajada) {
            $dias[$cursor->format('Y-m-d')] = ['codigo' => 'GC', 'atenuado' => $atenuado];
            $cursor->modify('+1 day');
        }
        $dias[$bajada] = ['codigo' => 'FG', 'atenuado' => $atenuado];
        return $dias;
    }
}
