<?php

namespace Config;

/**
 * Registro central de módulos togglables del sidebar por cuenta.
 * Usado por el sidebar (Layouts/main.php), el filtro de acceso
 * (Filters/ModuloFilter.php) y las pantallas de Superadmin.
 *
 * Orden importa: prefijos más específicos antes que los genéricos
 * que los contienen (rutas_visitas antes que rutas; los stock_* antes
 * que el genérico 'stock', que actúa como respaldo para las subrutas
 * de stock/compras que no tienen ítem propio en el menú, como
 * stock/compras/aprobaciones y stock/compras/comparativo).
 */
class Modulos
{
    public static array $items = [
        'equipos'         => ['label' => 'Vehículos / Equipos',      'grupo' => 'Vehículos',       'prefijos' => ['equipos']],
        'componentes'     => ['label' => 'Accesorios / Componentes', 'grupo' => 'Vehículos',       'prefijos' => ['componentes']],
        'certificados'    => ['label' => 'Certificados',             'grupo' => 'Vehículos',       'prefijos' => ['certificados']],
        'documentaciones' => ['label' => 'Documentación',            'grupo' => 'Vehículos',       'prefijos' => ['documentaciones', 'documentos-titular']],
        'servicios'       => ['label' => 'Servicios',                'grupo' => 'Vehículos',       'prefijos' => ['servicios']],
        'checklists'      => ['label' => 'Alta Checklist',           'grupo' => 'Vehículos',       'prefijos' => ['checklists']],
        'clientes_compras'=> ['label' => 'Compras de Clientes (Integración API)', 'grupo' => 'Distribución', 'prefijos' => ['clientes/compras']],
        'clientes'        => ['label' => 'Clientes',                 'grupo' => 'Distribución',    'prefijos' => ['clientes']],
        'zonas'           => ['label' => 'Zonas',                    'grupo' => 'Distribución',    'prefijos' => ['zonas']],
        'circuitos'       => ['label' => 'Circuitos',                'grupo' => 'Distribución',    'prefijos' => ['circuitos']],
        'rutas_visitas'   => ['label' => 'Visitas',                  'grupo' => 'Distribución',    'prefijos' => ['rutas/visitas']],
        'rutas'           => ['label' => 'Historial de Rutas',       'grupo' => 'Distribución',    'prefijos' => ['rutas']],
        'proveedores'     => ['label' => 'Proveedores',              'grupo' => 'Compras',         'prefijos' => ['proveedores']],
        'marcas'          => ['label' => 'Marcas',                   'grupo' => 'Sistema',         'prefijos' => ['marcas']],
        'tipo_accesorios' => ['label' => 'Tipos',                    'grupo' => 'Sistema',         'prefijos' => ['tipo-accesorios']],
        'secciones'       => ['label' => 'Secciones',                'grupo' => 'Sistema',         'prefijos' => ['secciones']],
        'stock_centros_costo'     => ['label' => 'Centros de Costo',       'grupo' => 'Compras', 'prefijos' => ['stock/centros-costo']],
        'stock_roles_compras'     => ['label' => 'Roles de Compras',       'grupo' => 'Compras', 'prefijos' => ['stock/roles-compras']],
        'stock_apropiacion_setup' => ['label' => 'Setup de Apropiación',   'grupo' => 'Compras', 'prefijos' => ['stock/apropiacion-setup']],
        'stock_solicitudes'       => ['label' => 'Solicitudes de Pedido',  'grupo' => 'Compras', 'prefijos' => ['stock/compras/solicitudes']],
        'stock_oc'                => ['label' => 'Órdenes de Compra',      'grupo' => 'Compras', 'prefijos' => ['stock/compras/oc']],
        'stock_reporte_apropiacion' => ['label' => 'Reporte de Apropiación', 'grupo' => 'Compras', 'prefijos' => ['stock/compras/reporte-apropiacion']],
        'stock_productos'       => ['label' => 'Productos',       'grupo' => 'Stock', 'prefijos' => ['stock/productos']],
        'stock_categorias'      => ['label' => 'Categorías',      'grupo' => 'Stock', 'prefijos' => ['stock/categorias']],
        'stock_almacenes'       => ['label' => 'Almacenes',       'grupo' => 'Stock', 'prefijos' => ['stock/almacenes']],
        'stock_inventario'      => ['label' => 'Inventario',      'grupo' => 'Stock', 'prefijos' => ['stock/inventario']],
        'stock_entradas'        => ['label' => 'Entradas',        'grupo' => 'Stock', 'prefijos' => ['stock/entradas']],
        'stock_salidas'         => ['label' => 'Salidas',         'grupo' => 'Stock', 'prefijos' => ['stock/salidas']],
        'stock_transferencias'  => ['label' => 'Transferencias',  'grupo' => 'Stock', 'prefijos' => ['stock/transferencias']],
        'stock'           => ['label' => 'Stock / Inventario (general)', 'grupo' => 'Stock',   'prefijos' => ['stock']],
        'contratos'       => ['label' => 'Contratos',                'grupo' => 'Contratos',       'prefijos' => ['contratos']],
        'ordenes_servicio'=> ['label' => 'Órdenes de Servicio',      'grupo' => 'Contratos',       'prefijos' => ['ordenes-servicio']],
        'tipo_orden_servicio' => ['label' => 'Tipos de Orden de Servicio', 'grupo' => 'Contratos',  'prefijos' => ['tipos-orden-servicio']],
        'personal'        => ['label' => 'Personal',                 'grupo' => 'Personal',        'prefijos' => ['personal']],
        'empresas'        => ['label' => 'Empresa',                  'grupo' => 'Empresa',         'prefijos' => ['empresas']],
        'perfiles'        => ['label' => 'Perfiles',                 'grupo' => 'Personal',        'prefijos' => ['perfiles']],
        'tipo_documentaciones' => ['label' => 'Tipos de Documentación', 'grupo' => 'Sistema',       'prefijos' => ['tipo-documentaciones']],
        'alerta_responsables'  => ['label' => 'Responsables de Alertas', 'grupo' => 'Sistema',       'prefijos' => ['alerta-responsables']],
        'plantillas_doc'       => ['label' => 'Plantillas de Documentación', 'grupo' => 'Contratos', 'prefijos' => ['plantillas-doc']],
        'ordenes_trabajo'      => ['label' => 'Órdenes de Trabajo',          'grupo' => 'Vehículos',  'prefijos' => ['ordenes-trabajo']],
        'ot_configuracion'     => ['label' => 'Configuración de Taller',     'grupo' => 'Sistema',    'prefijos' => ['configuracion/taller']],
    ];
}
