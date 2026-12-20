<?php

namespace App\Libraries;

use App\Models\ContratoDocumentoModel;
use App\Models\DocumentacionModel;
use App\Models\OrdenServicioModel;
use App\Models\PerfilModel;

/**
 * Cálculo del estado documental de un contrato (reglas 5-11 del documento
 * funcional "Gestión documental — Etapa 1"). Nada de esto se persiste: se
 * recalcula en cada lectura (regla 10).
 */
class EstadoDocumentalHelper
{
    private ContratoDocumentoModel $cdModel;
    private DocumentacionModel $docModel;
    private OrdenServicioModel $osModel;
    private PerfilModel $perfilModel;

    public function __construct()
    {
        $this->cdModel     = new ContratoDocumentoModel();
        $this->docModel    = new DocumentacionModel();
        $this->osModel     = new OrdenServicioModel();
        $this->perfilModel = new PerfilModel();
    }

    /**
     * Titulares vigentes de un contrato (regla 5): la empresa prestataria
     * (si está configurada) + los choferes y vehículos de sus órdenes de
     * servicio en estado pendiente o en_ejecucion.
     */
    public function getTitularesDeContrato(array $contrato): array
    {
        $ordenes = $this->osModel->getDeContrato((int) $contrato['id_contrato']);

        $choferes  = [];
        $vehiculos = [];
        foreach ($ordenes as $o) {
            if (!in_array($o['estado'], ['pendiente', 'en_ejecucion'], true)) continue;
            $choferes[(int) $o['id_chofer']]  = [
                'id_personal' => (int) $o['id_chofer'],
                'apellido'    => $o['chofer_apellido'],
                'nombre'      => $o['chofer_nombre'],
            ];
            $vehiculos[(int) $o['id_equipo']] = [
                'id_equipo' => (int) $o['id_equipo'],
                'codigo'    => $o['equipo_codigo'],
                'dominio'   => $o['equipo_dominio'],
            ];
        }

        return [
            'empresa' => !empty($contrato['id_empresa']) ? [
                'id_empresa'   => (int) $contrato['id_empresa'],
                'razon_social' => $contrato['empresa_razon_social'] ?? null,
            ] : null,
            'choferes'  => array_values($choferes),
            'vehiculos' => array_values($vehiculos),
        ];
    }

    /**
     * Estado documental completo de un contrato para la pestaña "Estado
     * documental": empresa y cada chofer con veredicto habilitado/no
     * habilitado (regla 7); vehículos solo con el estado de cada documento,
     * sin veredicto (regla 8), incluyendo "Faltante" (regla 9).
     *
     * `personal`/`vehiculos` traen "detalle" con UN ítem por cada ítem
     * requerido del titular_tipo (no solo los aplicables), para poder
     * armar una tabla matriz con columnas fijas: a los que no aplican por
     * perfil se les marca estado 'no_aplica' en vez de omitirlos (así las
     * columnas quedan alineadas entre filas). `columnasPersonal` y
     * `columnasVehiculo` listan esos ítems en el mismo orden, para los
     * encabezados de columna.
     */
    public function calcularParaContrato(array $contrato, int $id_cuenta): array
    {
        $idContrato = (int) $contrato['id_contrato'];
        $items      = $this->cdModel->getPorContrato($idContrato);
        $titulares  = $this->getTitularesDeContrato($contrato);

        $itemsPorTitularTipo = ['empresa' => [], 'personal' => [], 'vehiculo' => []];
        foreach ($items as $it) {
            $itemsPorTitularTipo[$it['titular_tipo']][] = $it;
        }

        $empresaDet = null;
        if ($titulares['empresa']) {
            $detalle    = $this->_detalleDeItems($itemsPorTitularTipo['empresa'], 'empresa', $titulares['empresa']['id_empresa'], $id_cuenta);
            $empresaDet = [
                'empresa'    => $titulares['empresa'],
                'detalle'    => $detalle,
                'habilitado' => $this->_esHabilitado($detalle),
            ];
        }

        $personalDet = [];
        foreach ($titulares['choferes'] as $chofer) {
            $perfiles      = $this->perfilModel->getDePersonal($chofer['id_personal']);
            $detalle       = $this->_detalleDeItems($itemsPorTitularTipo['personal'], 'personal', $chofer['id_personal'], $id_cuenta, $perfiles);
            $personalDet[] = [
                'personal'   => $chofer,
                'perfiles'   => $this->_descripcionesDePerfiles($perfiles, $id_cuenta),
                'detalle'    => $detalle,
                'habilitado' => $this->_esHabilitado($detalle),
            ];
        }

        $vehiculosDet = [];
        foreach ($titulares['vehiculos'] as $vehiculo) {
            $detalle        = $this->_detalleDeItems($itemsPorTitularTipo['vehiculo'], 'vehiculo', $vehiculo['id_equipo'], $id_cuenta);
            $vehiculosDet[] = [
                'equipo'  => $vehiculo,
                'detalle' => $detalle,
            ];
        }

        $columnas = fn(array $items) => array_map(fn($it) => [
            'idtipodocumentacion' => (int) $it['idtipodocumentacion'],
            'tipo_descripcion'    => $it['tipo_descripcion'],
            'tipo_codigo'         => $it['tipo_codigo'],
        ], $items);

        return [
            'empresa'          => $empresaDet,
            'personal'         => $personalDet,
            'vehiculos'        => $vehiculosDet,
            'columnasPersonal' => $columnas($itemsPorTitularTipo['personal']),
            'columnasVehiculo' => $columnas($itemsPorTitularTipo['vehiculo']),
        ];
    }

    /**
     * Ítems obligatorios faltantes o vencidos de un chofer contra los
     * requisitos de un contrato — para el aviso no bloqueante al asignarlo
     * a una orden de servicio (regla 11).
     */
    public function getProblemasDeChofer(int $id_contrato, int $id_personal, int $id_cuenta): array
    {
        $items    = array_values(array_filter($this->cdModel->getPorContrato($id_contrato), fn($it) => $it['titular_tipo'] === 'personal'));
        $perfiles = $this->perfilModel->getDePersonal($id_personal);
        $detalle  = $this->_detalleDeItems($items, 'personal', $id_personal, $id_cuenta, $perfiles);

        return array_values(array_filter($detalle, fn($d) => $d['obligatorio'] && in_array($d['estado'], ['faltante', 'vencido'], true)));
    }

    /**
     * Ítems obligatorios faltantes o vencidos de un vehículo contra los
     * requisitos de un contrato (regla 11, extendida a vehículos).
     */
    public function getProblemasDeVehiculo(int $id_contrato, int $id_equipo, int $id_cuenta): array
    {
        $items   = array_values(array_filter($this->cdModel->getPorContrato($id_contrato), fn($it) => $it['titular_tipo'] === 'vehiculo'));
        $detalle = $this->_detalleDeItems($items, 'vehiculo', $id_equipo, $id_cuenta);

        return array_values(array_filter($detalle, fn($d) => $d['obligatorio'] && in_array($d['estado'], ['faltante', 'vencido'], true)));
    }

    /**
     * $perfilesDelTitular solo aplica a choferes (regla 6): un ítem con
     * id_perfil queda marcado 'no_aplica' si el titular no tiene ese
     * perfil, en vez de omitirse — así las columnas de la tabla matriz
     * quedan alineadas entre todos los choferes.
     */
    private function _detalleDeItems(array $items, string $titularTipo, int $idTitular, int $id_cuenta, array $perfilesDelTitular = []): array
    {
        $docs    = $this->docModel->getPorTitular($titularTipo, $idTitular, $id_cuenta);
        $porTipo = [];
        foreach ($docs as $d) {
            $porTipo[(int) $d['idtipodocumentacion']] = $d;
        }

        $detalle = [];
        foreach ($items as $it) {
            $aplica = empty($it['id_perfil']) || in_array((int) $it['id_perfil'], $perfilesDelTitular, true);

            $doc    = $aplica ? ($porTipo[(int) $it['idtipodocumentacion']] ?? null) : null;
            $estado = !$aplica ? 'no_aplica' : ($doc ? ($doc['estado'] === 'deshabilitado' ? 'faltante' : $doc['estado']) : 'faltante');

            $detalle[] = [
                'idtipodocumentacion' => (int) $it['idtipodocumentacion'],
                'tipo_descripcion'    => $it['tipo_descripcion'],
                'tipo_codigo'         => $it['tipo_codigo'],
                'obligatorio'         => (bool) $it['obligatorio'],
                'estado'              => $estado,
                'documento'           => $doc,
            ];
        }
        return $detalle;
    }

    private function _esHabilitado(array $detalle): bool
    {
        foreach ($detalle as $d) {
            if ($d['estado'] === 'no_aplica') continue;
            if ($d['obligatorio'] && !in_array($d['estado'], ['vigente', 'por_vencer'], true)) {
                return false;
            }
        }
        return true;
    }

    private function _descripcionesDePerfiles(array $idsPerfiles, int $id_cuenta): string
    {
        if (empty($idsPerfiles)) return '—';
        $filas = db_connect()->table('perfiles')
            ->select('descripcion')
            ->whereIn('id_perfil', $idsPerfiles)
            ->where('id_cuenta', $id_cuenta)
            ->orderBy('descripcion', 'ASC')
            ->get()->getResultArray();
        return $filas ? implode(', ', array_column($filas, 'descripcion')) : '—';
    }
}
