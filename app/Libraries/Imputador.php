<?php

namespace App\Libraries;

use App\Models\CuentaModel;
use App\Models\Stock\Compras\ApropiacionModel;

/**
 * Único punto de inserción en `imputaciones_costo` (Thorkell — Documento
 * funcional: Órdenes de Trabajo de mantenimiento, §6). Nadie más escribe en
 * esa tabla: Salidas y Entradas de Stock llaman a estos métodos, nunca al
 * revés. Principio: cada gasto se imputa una sola vez, al consumirse.
 */
class Imputador
{
    /**
     * Inserta un renglón de imputación. No bloquea al llamador: si no hay
     * centro de costo resoluble o el importe es 0, no inserta nada (log
     * silencioso) en vez de fallar la transacción de Salida/Entrada.
     */
    public static function imputar(array $datos): ?int
    {
        $importe = round((float) ($datos['importe'] ?? 0), 2);
        $idCentro = (int) ($datos['id_centro_costo'] ?? 0);
        if ($importe <= 0 || !$idCentro) {
            return null;
        }

        $db = db_connect();
        $db->table('imputaciones_costo')->insert([
            'id_cuenta'       => (int) $datos['id_cuenta'],
            'fecha'           => $datos['fecha'] ?? date('Y-m-d'),
            'importe'         => $importe,
            'id_centro_costo' => $idCentro,
            'id_contrato'     => $datos['id_contrato'] ?? null,
            'id_equipo'       => $datos['id_equipo'] ?? null,
            'id_ot'           => $datos['id_ot'] ?? null,
            'tipo_costo'      => $datos['tipo_costo'],
            'origen_tipo'     => $datos['origen_tipo'],
            'origen_id'       => (int) $datos['origen_id'],
            'porcentaje'      => $datos['porcentaje'] ?? 100,
            'estado'          => 'vigente',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $db->insertID();
    }

    /**
     * Anula (nunca borra) todas las imputaciones vigentes de un origen —
     * usado al anular la Salida/Entrada/OT que las generó (regla 22/§6.5).
     */
    public static function anularPorOrigen(string $origenTipo, int $origenId): void
    {
        db_connect()->table('imputaciones_costo')
            ->where('origen_tipo', $origenTipo)
            ->where('origen_id', $origenId)
            ->where('estado', 'vigente')
            ->update(['estado' => 'anulada']);
    }

    /**
     * Repuesto de stock: se imputa al confirmar la Salida (§6, fila 1).
     * $detalle = fila de stock_movimiento_detalles (con id_producto/id_oc_item/
     * cantidad), $movimiento = cabecera de stock_movimientos ya confirmada.
     */
    public static function imputarSalidaDetalle(array $detalle, array $movimiento): void
    {
        if (empty($detalle['id_producto'])) {
            return; // línea sin artículo: nada que imputar acá
        }

        $db     = db_connect();
        $cuenta = (new CuentaModel())->find((int) $movimiento['id_cuenta']);
        $modo   = $cuenta['modo_imputacion_stock'] ?? 'consumo';
        if ($modo !== 'consumo') {
            return; // modo compra: ya se imputó al confirmar la Entrada (regla 2)
        }

        $producto = $db->table('stock_productos')
            ->select('precio_costo, controla_stock')
            ->where('id_producto', $detalle['id_producto'])
            ->get()->getRowArray();
        if (!$producto || (int) $producto['controla_stock'] === 0) {
            return; // no es un artículo de inventario real: su costo ya se imputó al comprarlo
        }

        $importe = (float) $detalle['cantidad'] * (float) $producto['precio_costo'];

        $idOt = $movimiento['id_orden_trabajo'] ?? null;
        if ($idOt) {
            $ot = $db->table('ordenes_trabajo')->where('id_ot', $idOt)->get()->getRowArray();
            if (!$ot) {
                return;
            }
            self::imputar([
                'id_cuenta'       => $movimiento['id_cuenta'],
                'importe'         => $importe,
                'id_centro_costo' => $ot['id_centro_costo'],
                'id_contrato'     => $ot['id_contrato'],
                'id_equipo'       => $ot['id_equipo'],
                'id_ot'           => $idOt,
                'tipo_costo'      => 'repuesto',
                'origen_tipo'     => 'salida_detalle',
                'origen_id'       => $detalle['id_detalle'],
            ]);
            return;
        }

        [$idCentro, $idContrato] = self::resolverDestinoSinOt($movimiento, $cuenta, $db);
        if (!$idCentro) {
            return; // sin CC resoluble (p.ej. destinatario "personal"): no se imputa, no bloquea
        }

        self::imputar([
            'id_cuenta'       => $movimiento['id_cuenta'],
            'importe'         => $importe,
            'id_centro_costo' => $idCentro,
            'id_contrato'     => $idContrato,
            'id_equipo'       => $movimiento['id_equipo'] ?? null,
            'tipo_costo'      => 'consumo_interno',
            'origen_tipo'     => 'salida_detalle',
            'origen_id'       => $detalle['id_detalle'],
        ]);
    }

    public static function anularSalidaDetalle(array $detalle): void
    {
        self::anularPorOrigen('salida_detalle', (int) $detalle['id_detalle']);
    }

    /**
     * Tercero / compra directa: se imputa al confirmar la recepción (Entrada)
     * de un ítem de OC (§6, fila 3). $detalle = fila de
     * stock_movimiento_detalles de la Entrada ya confirmada.
     */
    public static function imputarOcItemDetalle(array $detalle, array $movimiento): void
    {
        if (empty($detalle['id_oc_item'])) {
            return;
        }

        $db       = db_connect();
        $cuenta   = (new CuentaModel())->find((int) $movimiento['id_cuenta']);
        $modo     = $cuenta['modo_imputacion_stock'] ?? 'consumo';
        $esStock  = !empty($detalle['id_producto']);

        if ($esStock) {
            $producto = $db->table('stock_productos')->select('controla_stock')
                ->where('id_producto', $detalle['id_producto'])->get()->getRowArray();
            $controlaStock = !$producto || (int) $producto['controla_stock'] === 1;
            // Regla 1: en modo consumo, los artículos de inventario real no se
            // apropian ahora — se muestran "A inventario" y se imputan recién
            // cuando se confirme la Salida que los consuma.
            if ($modo === 'consumo' && $controlaStock) {
                return;
            }
        }

        $ocItem = $db->table('oc_items')->where('id_oc_item', $detalle['id_oc_item'])->get()->getRowArray();
        if (!$ocItem) {
            return;
        }

        $importe = (float) $detalle['cantidad'] * (float) $detalle['precio_unitario'];
        $idOt    = $ocItem['id_orden_trabajo'] ?? null;

        if ($idOt) {
            $ot = $db->table('ordenes_trabajo')->where('id_ot', $idOt)->get()->getRowArray();
            if (!$ot) {
                return;
            }
            self::imputar([
                'id_cuenta'       => $movimiento['id_cuenta'],
                'importe'         => $importe,
                'id_centro_costo' => $ot['id_centro_costo'],
                'id_contrato'     => $ot['id_contrato'],
                'id_equipo'       => $ot['id_equipo'],
                'id_ot'           => $idOt,
                'tipo_costo'      => $esStock ? 'repuesto' : 'tercero',
                'origen_tipo'     => 'oc_item',
                'origen_id'       => $detalle['id_detalle'],
            ]);
            return;
        }

        // Sin OT: apropiación propia de Compras (oc_item_apropiaciones), con
        // fallback al centro de costo de cabecera de la OC si el ítem no
        // tiene ninguna apropiación cargada.
        $filas = (new ApropiacionModel())->getDeItem((int) $detalle['id_oc_item']);
        if (empty($filas)) {
            $oc = $db->table('ordenes_compra')->select('id_centro_costo')
                ->where('id_orden_compra', $ocItem['id_orden_compra'])->get()->getRowArray();
            if (!$oc || !$oc['id_centro_costo']) {
                return;
            }
            $filas = [['id_centro_costo' => $oc['id_centro_costo'], 'porcentaje' => 100]];
        }

        foreach ($filas as $f) {
            $idContrato = self::contratoDeCentro((int) $f['id_centro_costo'], $cuenta, $db);
            self::imputar([
                'id_cuenta'       => $movimiento['id_cuenta'],
                'importe'         => $importe * (float) $f['porcentaje'] / 100,
                'id_centro_costo' => $f['id_centro_costo'],
                'id_contrato'     => $idContrato,
                'tipo_costo'      => $esStock ? 'consumo_interno' : 'compra_directa',
                'origen_tipo'     => 'oc_item',
                'origen_id'       => $detalle['id_detalle'],
                'porcentaje'      => $f['porcentaje'],
            ]);
        }
    }

    public static function anularOcItemDetalle(array $detalle): void
    {
        self::anularPorOrigen('oc_item', (int) $detalle['id_detalle']);
    }

    /**
     * Totales vigentes imputados a una OT, por tipo de costo — usado en la
     * tarjeta de costo de la pantalla de ejecución de la OT.
     */
    public static function totalesPorOt(int $idOt): array
    {
        $filas = db_connect()->table('imputaciones_costo')
            ->select('tipo_costo, SUM(importe) AS total')
            ->where('id_ot', $idOt)
            ->where('estado', 'vigente')
            ->groupBy('tipo_costo')
            ->get()->getResultArray();

        $totales = ['repuesto' => 0.0, 'mano_obra' => 0.0, 'tercero' => 0.0, 'compra_directa' => 0.0, 'consumo_interno' => 0.0];
        foreach ($filas as $f) {
            $totales[$f['tipo_costo']] = (float) $f['total'];
        }
        $totales['total'] = array_sum($totales);
        return $totales;
    }

    /**
     * CC + contrato para una Salida sin OT: el centro de costo propio de la
     * Salida (destinatario centro_costo) o, si el destinatario es un
     * vehículo, el centro de costo de ese vehículo. Sin ninguno de los dos
     * (p.ej. destinatario "personal"), devuelve [null, null] — no hay CC
     * resoluble y la línea queda sin imputar.
     */
    private static function resolverDestinoSinOt(array $movimiento, array $cuenta, $db): array
    {
        $idCentro = $movimiento['id_centro_costo'] ?? null;
        if (!$idCentro && !empty($movimiento['id_equipo'])) {
            $equipo = $db->table('equipos')->select('id_centro_costo')
                ->where('id_equipo', $movimiento['id_equipo'])->get()->getRowArray();
            $idCentro = $equipo['id_centro_costo'] ?? null;
        }
        if (!$idCentro) {
            return [null, null];
        }
        return [(int) $idCentro, self::contratoDeCentro((int) $idCentro, $cuenta, $db)];
    }

    /**
     * Contrato de un centro de costo (regla 3/§6): el propio del centro si
     * lo tiene; si no, y la cuenta exige contrato obligatorio (regla 4), el
     * contrato interno configurado (`id_contrato_estructura`).
     */
    private static function contratoDeCentro(int $idCentroCosto, array $cuenta, $db): ?int
    {
        $centro   = $db->table('centros_costo')->select('id_contrato')
            ->where('id_centro_costo', $idCentroCosto)->get()->getRowArray();
        $contrato = $centro['id_contrato'] ?? null;
        if (!$contrato && !empty($cuenta['contrato_obligatorio'])) {
            $contrato = $cuenta['id_contrato_estructura'] ?? null;
        }
        return $contrato ? (int) $contrato : null;
    }
}
