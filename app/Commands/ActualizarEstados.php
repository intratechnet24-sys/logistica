<?php

namespace App\Commands;

use App\Models\ServicioModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ActualizarEstados extends BaseCommand
{
    protected $group       = 'Acces';
    protected $name        = 'estados:actualizar';
    protected $description = 'Recalcula y actualiza el campo estado en componentes y servicios según la fecha actual';

    public function run(array $params) // phpcs:ignore
    {
        $db = db_connect();

        // ── 1. Componentes ────────────────────────────────────────────────────
        $db->query("
            UPDATE componentes
            SET estado = CASE
                WHEN fecha_vencimiento IS NULL THEN 'vigente'
                WHEN DATE(fecha_vencimiento) <= CURDATE() THEN 'vencido'
                WHEN DATE(fecha_vencimiento) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'por_vencer'
                ELSE 'vigente'
            END
            WHERE fecha_vencimiento IS NOT NULL
        ");
        CLI::write("Componentes actualizados: {$db->affectedRows()} registros.", 'green');

        // ── 2. Servicios (tipo=fecha recalculados en PHP) ─────────────────────
        $servicioModel = new ServicioModel();
        $servicios = $db->table('servicios')->get()->getResultArray();
        $actualizados = 0;

        foreach ($servicios as $s) {
            $nuevoEstado = $servicioModel->calcularEstado($s);
            if ($nuevoEstado !== $s['estado']) {
                $update = ['estado' => $nuevoEstado];
                // Resetear flag si sale de vencido
                if ($s['estado'] === 'vencido' && $nuevoEstado !== 'vencido') {
                    $update['email_vencido_enviado'] = null;
                }
                $db->table('servicios')->where('id_servicio', $s['id_servicio'])->update($update);
                $actualizados++;
            }
        }
        CLI::write("Servicios con estado actualizado: {$actualizados} registros.", 'green');
    }
}
