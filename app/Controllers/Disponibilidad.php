<?php

namespace App\Controllers;

use App\Libraries\GrillaVehiculos;
use App\Models\EquipoModel;

/**
 * Reporte "Disponibilidad de vehículos" (sección 5.3 del documento
 * funcional). Mismo nivel de acceso que Órdenes de Servicio: cualquier
 * usuario autenticado de la cuenta, sin restricción de rol propia.
 */
class Disponibilidad extends BaseController
{
    protected EquipoModel $equipoModel;

    public function __construct()
    {
        $this->equipoModel = new EquipoModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');

        $vista      = $this->request->getGet('vista') ?: 'semana';
        $desdeParam = $this->request->getGet('desde');
        $hastaParam = $this->request->getGet('hasta');
        [$desde, $hasta] = $this->_resolverPeriodo($vista, $desdeParam, $hastaParam);

        $filtros = array_filter([
            'id_equipo' => $this->request->getGet('id_equipo'),
        ]);

        $grilla = GrillaVehiculos::calcular($id_cuenta, $desde, $hasta, $filtros);

        [$anteriorDesde, $anteriorHasta]   = $this->_moverPeriodo($vista, $desde, $hasta, -1);
        [$siguienteDesde, $siguienteHasta] = $this->_moverPeriodo($vista, $desde, $hasta, 1);

        $dias = (strtotime($hasta) - strtotime($desde)) / 86400 + 1;

        return view('disponibilidad/index', [
            'titulo'         => 'Disponibilidad de Vehículos',
            'vista'          => $vista,
            'desde'          => $desde,
            'hasta'          => $hasta,
            'anteriorDesde'  => $anteriorDesde,
            'anteriorHasta'  => $anteriorHasta,
            'siguienteDesde' => $siguienteDesde,
            'siguienteHasta' => $siguienteHasta,
            'grilla'         => $grilla,
            'equipos'        => $this->equipoModel->getEquiposActivos($id_cuenta),
            'filtros'        => $filtros,
            'soloColor'      => $dias > 45,
            'hoy'            => date('Y-m-d'),
        ]);
    }

    private function _resolverPeriodo(string $vista, ?string $desdeParam, ?string $hastaParam): array
    {
        $hoy = $desdeParam ? new \DateTime($desdeParam) : new \DateTime();

        switch ($vista) {
            case 'mes':
                $inicio = new \DateTime($hoy->format('Y-m-01'));
                $fin    = (clone $inicio)->modify('last day of this month');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];

            case 'trimestre':
                $mesInicioTrimestre = intdiv((int) $hoy->format('n') - 1, 3) * 3 + 1;
                $inicio = new \DateTime($hoy->format('Y') . '-' . str_pad((string) $mesInicioTrimestre, 2, '0', STR_PAD_LEFT) . '-01');
                $fin    = (clone $inicio)->modify('+2 months')->modify('last day of this month');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];

            case 'rango':
                return [$desdeParam ?: $hoy->format('Y-m-d'), $hastaParam ?: $hoy->format('Y-m-d')];

            case 'semana':
            default:
                $inicio = (clone $hoy)->modify('monday this week');
                $fin    = (clone $inicio)->modify('+6 days');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];
        }
    }

    private function _moverPeriodo(string $vista, string $desde, string $hasta, int $direccion): array
    {
        $dIni = new \DateTime($desde);
        $dFin = new \DateTime($hasta);

        switch ($vista) {
            case 'mes':
                $dIni->modify(($direccion > 0 ? '+1' : '-1') . ' month');
                $dIni = new \DateTime($dIni->format('Y-m-01'));
                $dFin = (clone $dIni)->modify('last day of this month');
                break;
            case 'trimestre':
                $meses = 3 * $direccion;
                $dIni->modify(($meses >= 0 ? '+' : '') . $meses . ' months');
                $dFin = (clone $dIni)->modify('+2 months')->modify('last day of this month');
                break;
            case 'rango':
                $largo = (int) (($dFin->getTimestamp() - $dIni->getTimestamp()) / 86400) + 1;
                $dIni->modify(($direccion * $largo) . ' days');
                $dFin->modify(($direccion * $largo) . ' days');
                break;
            case 'semana':
            default:
                $dIni->modify(($direccion * 7) . ' days');
                $dFin->modify(($direccion * 7) . ' days');
                break;
        }

        return [$dIni->format('Y-m-d'), $dFin->format('Y-m-d')];
    }
}
