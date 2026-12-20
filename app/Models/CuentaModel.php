<?php

namespace App\Models;

use CodeIgniter\Model;

class CuentaModel extends Model
{
    protected $table         = 'cuentas';
    protected $primaryKey    = 'id_cuenta';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'nombre_cuenta', 'activa', 'modulos_deshabilitados', 'widgets_deshabilitados', 'telefono', 'contacto', 'id_usuario_creador',
        'ot_codigo_formulario', 'ot_revision', 'ot_recomendaciones', 'ot_firma_chofer_obligatoria',
        'modo_imputacion_stock', 'contrato_obligatorio', 'id_contrato_estructura',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getConRolDeUsuario(int $id_cuenta, int $id_usuario): ?array
    {
        return $this->db->table('cuentas c')
            ->select('c.*, cu.rol')
            ->join('cuenta_usuarios cu', 'cu.id_cuenta = c.id_cuenta AND cu.id_usuario = ' . (int)$id_usuario, 'inner')
            ->where('c.id_cuenta', $id_cuenta)
            ->get()->getRowArray();
    }
}
