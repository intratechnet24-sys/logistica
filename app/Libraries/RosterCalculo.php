<?php

namespace App\Libraries;

/**
 * Matemática de resolución de roster (sección 5.1 del documento funcional).
 * Reutilizada por GrillaNovedades y por el aviso de disponibilidad (regla 4).
 */
class RosterCalculo
{
    /**
     * Resuelve el código TU/DE de un roster para una fecha dada.
     */
    public static function resolverDia(array $roster, string $fecha): string
    {
        if ($roster['modo'] === 'semanal') {
            $diaIso = (int) (new \DateTime($fecha))->format('N'); // 1=lunes .. 7=domingo
            $mascara = (string) $roster['dias_semana'];
            return ($mascara[$diaIso - 1] ?? '0') === '1' ? 'TU' : 'DE';
        }

        // modo ciclo
        $diasEntre = self::diasEntre($roster['inicio_ciclo'], $fecha);
        $periodo   = (int) $roster['dias_trabajo'] + (int) $roster['dias_descanso'];
        $pos       = self::moduloPositivo($diasEntre, $periodo);

        return $pos < (int) $roster['dias_trabajo'] ? 'TU' : 'DE';
    }

    /**
     * Cantidad de días (con signo) entre $desde y $hasta. Puede ser negativo
     * si $hasta es anterior a $desde (días previos al inicio del ciclo).
     */
    private static function diasEntre(string $desde, string $hasta): int
    {
        $a = new \DateTime($desde);
        $b = new \DateTime($hasta);
        $diff = $a->diff($b);
        return $diff->invert ? -$diff->days : $diff->days;
    }

    /**
     * Módulo matemático (siempre positivo), a diferencia del operador %
     * nativo de PHP que devuelve negativo cuando el dividendo es negativo.
     */
    private static function moduloPositivo(int $a, int $m): int
    {
        return (($a % $m) + $m) % $m;
    }
}
