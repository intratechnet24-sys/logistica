<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoDocumentacionModel extends Model
{
    protected $table         = 'tipo_documentaciones';
    protected $primaryKey    = 'idtipodocumentacion';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'codigo', 'descripcion', 'id_cuenta', 'titular_tipo',
        'maneja_vencimiento', 'vigencia_meses', 'dias_preaviso', 'activo',
    ];
    protected $useTimestamps = false;

    /**
     * Catálogo base (id_cuenta NULL, global, solo lectura para cuentas
     * normales) + los propios de la cuenta, si se pasa una. Filtrable por
     * titular_tipo (vehiculo/personal/empresa).
     */
    public function getListado(?int $id_cuenta = null, ?string $titularTipo = null, bool $soloActivos = false)
    {
        $q = $id_cuenta
            ? $this->groupStart()->where('id_cuenta', $id_cuenta)->orWhere('id_cuenta', null)->groupEnd()
            : $this->where('id_cuenta', null);
        if ($titularTipo) {
            $q->where('titular_tipo', $titularTipo);
        }
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('titular_tipo', 'ASC')->orderBy('descripcion', 'ASC')->findAll();
    }

    /**
     * Busca un tipo por id y valida que sea propio de la cuenta (no el
     * global ni el de otra cuenta) — evita editar/eliminar lo que no es
     * tuyo, igual que MarcaModel::getUna().
     */
    public function getUna(int $id, int $id_cuenta): ?array
    {
        $tipo = $this->find($id);
        if (!$tipo || (int) ($tipo['id_cuenta'] ?? 0) !== $id_cuenta) return null;
        return $tipo;
    }

    /**
     * Cualquier tipo visible para la cuenta (propio o base), para validar
     * que un idtipodocumentacion elegido en un formulario sea legítimo.
     */
    public function getVisible(int $id, int $id_cuenta): ?array
    {
        $tipo = $this->find($id);
        if (!$tipo) return null;
        if ($tipo['id_cuenta'] !== null && (int) $tipo['id_cuenta'] !== $id_cuenta) return null;
        return $tipo;
    }

    public function enUso(int $id): int
    {
        return db_connect()->table('documentaciones')->where('idtipodocumentacion', $id)->countAllResults();
    }

    public function getCampos(int $id): array
    {
        return db_connect()->table('tipo_doc_campos')
            ->where('idtipodocumentacion', $id)
            ->orderBy('orden', 'ASC')
            ->orderBy('idcampo', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Reemplaza los campos extra del tipo por los enviados desde el form.
     * $campos: array de ['etiqueta'=>..., 'tipo_dato'=>..., 'obligatorio'=>0|1, 'orden'=>n]
     */
    public function guardarCampos(int $id, array $campos): void
    {
        $db = db_connect();
        $db->table('tipo_doc_campos')->where('idtipodocumentacion', $id)->delete();
        foreach ($campos as $c) {
            $etiqueta = trim((string) ($c['etiqueta'] ?? ''));
            if ($etiqueta === '') continue;
            $db->table('tipo_doc_campos')->insert([
                'idtipodocumentacion' => $id,
                'etiqueta'            => $etiqueta,
                'tipo_dato'           => in_array($c['tipo_dato'] ?? 'texto', ['texto', 'numero', 'fecha'], true) ? $c['tipo_dato'] : 'texto',
                'obligatorio'         => !empty($c['obligatorio']) ? 1 : 0,
                'orden'               => (int) ($c['orden'] ?? 0),
            ]);
        }
    }
}
