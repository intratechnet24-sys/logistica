<?php

namespace Config;

/**
 * Registro central de widgets togglables del dashboard por cuenta.
 * Usado por la vista (home/dashboard.php) y las pantallas de Superadmin.
 */
class DashboardWidgets
{
    public static array $items = [
        'stat_equipos'          => ['label' => 'Equipos Activos',  'grupo' => 'Resumen'],
        'stat_accesorios'       => ['label' => 'Total Accesorios', 'grupo' => 'Resumen'],
        'stat_certificados'     => ['label' => 'Certificados',     'grupo' => 'Resumen'],
        'panel_atencion'        => ['label' => 'Necesita Atención (vencidos y por vencer, agrupado por vehículo)', 'grupo' => 'Paneles'],
        'panel_ultimos_equipos' => ['label' => 'Últimos Equipos',  'grupo' => 'Paneles'],
    ];
}
