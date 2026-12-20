<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// -------------------------------------------------------
// Auth (públicas, sin filtro)
// -------------------------------------------------------
$routes->get('auth/login',               'Auth::login');
$routes->post('auth/procesar-login',     'Auth::procesarLogin');
$routes->get('auth/invitacion/(:segment)', 'Auth::invitacion/$1');
$routes->post('auth/completar-registro', 'Auth::completarRegistro');
$routes->post('auth/logout',             'Auth::logout');
$routes->get('auth/olvide-password',               'Auth::olvidePassword');
$routes->post('auth/enviar-reset',                 'Auth::enviarReset');
$routes->get('auth/resetear-password/(:segment)',  'Auth::resetearPassword/$1');
$routes->post('auth/guardar-password',             'Auth::guardarPassword');
$routes->get('auth/google',              'Auth::googleRedirect');
$routes->get('auth/google/callback',     'Auth::googleCallback');

// Ping de conectividad (no requiere auth, no interceptado por SW)
$routes->get('ping', function() { echo 'ok'; });


// Consulta pública QR (sin autenticación)
$routes->get('consulta/equipo/(:segment)', 'Consulta::equipo/$1');
$routes->get('consulta/(:segment)', 'Consulta::ver/$1');

// Localidades pública (usada en registro sin auth)
$routes->get('public/localidades/(:num)', 'Proveedores::localidadesPorProvincia/$1');

// -------------------------------------------------------
// API de integración (Sistema de Gestión externo — auth por X-API-Key)
// -------------------------------------------------------
$routes->group('api/v1', ['filter' => 'apikey'], function ($routes) {
    $routes->post('clientes',                            'Api\V1\ClientesController::create');
    $routes->get('clientes/(:segment)',                  'Api\V1\ClientesController::show/$1');

    $routes->post('clientes/(:segment)/movimientos',     'Api\V1\MovimientosController::create/$1');
    $routes->get('clientes/(:segment)/movimientos',      'Api\V1\MovimientosController::index/$1');

    $routes->post('articulos',                           'Api\V1\ArticulosController::create');
});

// -------------------------------------------------------
// Panel Superadmin (crea cuentas — sesión de superadmin, sin cuenta activa)
// -------------------------------------------------------
$routes->group('superadmin', ['filter' => ['superadmin', 'nocache', 'csrf']], function($routes) {
    $routes->get('/',                          'Superadmin::index');
    $routes->get('nueva-cuenta',                'Superadmin::nuevaCuenta');
    $routes->post('crear-cuenta',               'Superadmin::crearCuenta');
    $routes->get('editar-modulos/(:num)',       'Superadmin::editarModulos/$1');
    $routes->post('actualizar-modulos/(:num)',  'Superadmin::actualizarModulos/$1');
    $routes->get('editar-datos/(:num)',         'Superadmin::editarDatos/$1');
    $routes->post('actualizar-datos/(:num)',    'Superadmin::actualizarDatos/$1');
    $routes->get('probar-alertas/(:num)',       'Superadmin::probarAlertas/$1');
    $routes->get('toggle-activa/(:num)',        'Superadmin::toggleActiva/$1');
    $routes->get('eliminar/(:num)',             'Superadmin::confirmarEliminar/$1');
    $routes->post('eliminar/(:num)',            'Superadmin::eliminarCuenta/$1');
});

// -------------------------------------------------------
// Rutas protegidas (requieren sesión activa)
// -------------------------------------------------------
$routes->group('', ['filter' => ['auth', 'conductor', 'modulo', 'nocache', 'csrf']], function($routes) {

    $routes->get('/', 'Home::index');

    // Equipos
    $routes->get('equipos',                          'Equipos::index');
    $routes->get('equipos/nuevo',                    'Equipos::nuevo');
    $routes->post('equipos/guardar',                 'Equipos::guardar');
    $routes->get('equipos/ver/(:num)',               'Equipos::ver/$1');
    $routes->get('equipos/editar/(:num)',             'Equipos::editar/$1');
    $routes->post('equipos/actualizar/(:num)',        'Equipos::actualizar/$1');
    $routes->post('equipos/eliminar/(:num)',           'Equipos::eliminar/$1');

    // Componentes (Accesorios)
    $routes->get('componentes',                      'Componentes::index');
    $routes->get('componentes/nuevo',                'Componentes::nuevo');
    $routes->get('componentes/nuevo/(:num)',         'Componentes::nuevo/$1');
    $routes->post('componentes/guardar',             'Componentes::guardar');
    $routes->get('componentes/editar/(:num)',        'Componentes::editar/$1');
    $routes->post('componentes/actualizar/(:num)',   'Componentes::actualizar/$1');
    $routes->post('componentes/eliminar/(:num)',      'Componentes::eliminar/$1');

    // Certificados de Vigencia
    $routes->get('certificados',                            'Certificados::index');
    $routes->get('certificados/nuevo',                      'Certificados::nuevo');
    $routes->get('certificados/nuevo/(:num)',               'Certificados::nuevo/$1');
    $routes->post('certificados/guardar',                   'Certificados::guardar');
    $routes->get('certificados/editar/(:num)',              'Certificados::editar/$1');
    $routes->post('certificados/actualizar/(:num)',         'Certificados::actualizar/$1');
    $routes->post('certificados/eliminar/(:num)',            'Certificados::eliminar/$1');
    $routes->get('certificados/componente/(:num)',          'Certificados::porComponente/$1');
    $routes->get('certificados/documentos/(:num)',          'Certificados::documentos/$1');
    $routes->post('certificados/subir-documento/(:num)',    'Certificados::subirDocumento/$1');
    $routes->post('certificados/eliminar-documento/(:num)', 'Certificados::eliminarDocumento/$1');
    $routes->get('certificados/ver-documento/(:num)',       'Certificados::verDocumento/$1');

    // Marcas
    $routes->get('marcas',                     'Marcas::index');
    $routes->post('marcas/guardar',            'Marcas::guardar');
    $routes->post('marcas/actualizar/(:num)',  'Marcas::actualizar/$1');
    $routes->post('marcas/eliminar/(:num)',     'Marcas::eliminar/$1');
    $routes->get('marcas/por-tipo/(:num)',     'Marcas::marcasPorTipo/$1');
    $routes->post('marcas/tipos/(:num)',       'Marcas::sincronizarTiposRoute/$1');

    // Soporte técnico
    $routes->post('soporte/enviar', 'Soporte::enviar');

    // Proveedores
    $routes->get('proveedores',                        'Proveedores::index');
    $routes->get('proveedores/nuevo',                  'Proveedores::nuevo');
    $routes->post('proveedores/guardar',               'Proveedores::guardar');
    $routes->get('proveedores/editar/(:num)',           'Proveedores::editar/$1');
    $routes->post('proveedores/actualizar/(:num)',      'Proveedores::actualizar/$1');
    $routes->post('proveedores/eliminar/(:num)',         'Proveedores::eliminar/$1');
    $routes->get('proveedores/localidades/(:num)',      'Proveedores::localidadesPorProvincia/$1');
    $routes->get('proveedores/buscar',                  'Proveedores::buscarAjax');

    // Perfil
    $routes->get('perfil',                      'Perfil::index');
    $routes->post('perfil/actualizar',          'Perfil::actualizar');
    $routes->post('perfil/subir-foto',          'Perfil::subirFoto');
    $routes->post('perfil/cambiar-password',    'Perfil::cambiarPassword');

    // Notificaciones push
    $routes->post('push/suscribir',             'Push::suscribir');
    $routes->post('push/desuscribir',           'Push::desuscribir');

    // Cuentas
    $routes->get('cuentas',                         'Cuentas::index');
    $routes->get('cuentas/usuarios/(:num)',          'Cuentas::usuarios/$1');
    $routes->post('cuentas/invitar/(:num)',          'Cuentas::invitar/$1');
    $routes->post('cuentas/cambiar-rol/(:num)',      'Cuentas::cambiarRol/$1');
    $routes->post('cuentas/quitar-usuario/(:num)',      'Cuentas::quitarUsuario/$1');
    $routes->post('cuentas/cancelar-invitacion/(:num)', 'Cuentas::cancelarInvitacion/$1');
    $routes->get('cuentas/reenviar-invitacion/(:num)', 'Cuentas::reenviarInvitacion/$1');

    // Tipos de Accesorio
    $routes->get('tipo-accesorios',                        'TipoAccesorios::index');
    $routes->post('tipo-accesorios/guardar',               'TipoAccesorios::guardar');
    $routes->post('tipo-accesorios/actualizar/(:num)',      'TipoAccesorios::actualizar/$1');
    $routes->post('tipo-accesorios/eliminar/(:num)',         'TipoAccesorios::eliminar/$1');
    $routes->post('tipo-accesorios/marcas/(:num)',          'TipoAccesorios::sincronizarMarcas/$1');

    $routes->get('tipo-servicios',                         'TipoServicios::index');
    $routes->post('tipo-servicios/guardar',                'TipoServicios::guardar');
    $routes->post('tipo-servicios/actualizar/(:num)',       'TipoServicios::actualizar/$1');
    $routes->post('tipo-servicios/eliminar/(:num)',          'TipoServicios::eliminar/$1');

    // Secciones
    $routes->get('secciones',                  'Secciones::index');
    $routes->post('secciones/guardar',          'Secciones::guardar');
    $routes->post('secciones/actualizar/(:num)', 'Secciones::actualizar/$1');
    $routes->post('secciones/eliminar/(:num)',    'Secciones::eliminar/$1');

    // Tipos de Documentación
    $routes->get('tipo-documentaciones',                    'TipoDocumentaciones::index');
    $routes->get('tipo-documentaciones/nuevo',              'TipoDocumentaciones::nuevo');
    $routes->post('tipo-documentaciones/guardar',           'TipoDocumentaciones::guardar');
    $routes->get('tipo-documentaciones/editar/(:num)',      'TipoDocumentaciones::editar/$1');
    $routes->post('tipo-documentaciones/actualizar/(:num)', 'TipoDocumentaciones::actualizar/$1');
    $routes->post('tipo-documentaciones/eliminar/(:num)',    'TipoDocumentaciones::eliminar/$1');

    // Servicios (mantenimientos periódicos)
    $routes->get('servicios',                        'Servicios::index');
    $routes->get('servicios/nuevo',                  'Servicios::nuevo');
    $routes->get('servicios/nuevo/(:num)',            'Servicios::nuevo/$1');
    $routes->post('servicios/guardar',               'Servicios::guardar');
    $routes->get('servicios/editar/(:num)',           'Servicios::editar/$1');
    $routes->post('servicios/actualizar/(:num)',      'Servicios::actualizar/$1');
    $routes->post('servicios/eliminar/(:num)',         'Servicios::eliminar/$1');
    $routes->get('servicios/por-tipo',               'Servicios::porTipo');
    $routes->post('servicios/guardar-lectura',        'Servicios::guardarLectura');

    // ── Módulo Distribución (logística de rutas) ─────
    // Zonas
    $routes->get('zonas',                        'Zonas::index');
    $routes->post('zonas/guardar',               'Zonas::guardar');
    $routes->post('zonas/actualizar/(:num)',      'Zonas::actualizar/$1');
    $routes->post('zonas/eliminar/(:num)',         'Zonas::eliminar/$1');

    // Clientes
    $routes->get('clientes',                     'Clientes::index');
    $routes->get('clientes/nuevo',               'Clientes::nuevo');
    $routes->post('clientes/guardar',            'Clientes::guardar');
    $routes->get('clientes/editar/(:num)',        'Clientes::editar/$1');
    $routes->post('clientes/actualizar/(:num)',   'Clientes::actualizar/$1');
    $routes->post('clientes/eliminar/(:num)',      'Clientes::eliminar/$1');
    $routes->get('clientes/compras/(:num)',       'Clientes::compras/$1');

    // Circuitos
    $routes->get('circuitos',                    'Circuitos::index');
    $routes->get('circuitos/nuevo',              'Circuitos::nuevo');
    $routes->post('circuitos/guardar',           'Circuitos::guardar');
    $routes->get('circuitos/editar/(:num)',       'Circuitos::editar/$1');
    $routes->post('circuitos/actualizar/(:num)', 'Circuitos::actualizar/$1');
    $routes->post('circuitos/eliminar/(:num)',     'Circuitos::eliminar/$1');
    $routes->get('circuitos/ver/(:num)',          'Circuitos::ver/$1');

    // Rutas GPS (conductor)
    $routes->post('rutas/iniciar',   'Rutas::iniciar');
    $routes->post('rutas/visita',    'Rutas::visita');
    $routes->post('rutas/finalizar', 'Rutas::finalizar');

    // Rutas — historial admin
    $routes->get('rutas',             'Rutas::listado');
    $routes->get('rutas/visitas',     'Rutas::visitas');
    $routes->get('rutas/ver/(:num)',  'Rutas::verDetalle/$1');

    // Checklists
    $routes->get('checklists',                            'Checklists::index');
    $routes->get('checklists/nuevo',                      'Checklists::nuevo');
    $routes->post('checklists/guardar',                   'Checklists::guardar');
    $routes->get('checklists/editar/(:num)',               'Checklists::editar/$1');
    $routes->post('checklists/actualizar/(:num)',          'Checklists::actualizar/$1');
    $routes->post('checklists/eliminar/(:num)',             'Checklists::eliminar/$1');
    $routes->get('checklists/vehiculos/(:num)',            'Checklists::vehiculos/$1');
    $routes->post('checklists/guardar-vehiculos/(:num)',   'Checklists::guardarVehiculos/$1');
    $routes->get('checklists/respuestas/(:num)',           'Checklists::respuestas/$1');
    $routes->get('checklists/ver-respuesta/(:num)',        'Checklists::verRespuesta/$1');
    $routes->get('checklists/responder/(:num)/(:num)',     'Checklists::responder/$1/$2');
    $routes->post('checklists/guardar-respuesta',          'Checklists::guardarRespuesta');

    // Documentaciones
    $routes->get('documentaciones',                          'Documentaciones::index');
    $routes->get('documentaciones/nuevo',                    'Documentaciones::nuevo');
    $routes->get('documentaciones/nuevo/(:num)',             'Documentaciones::nuevo/$1');
    $routes->post('documentaciones/guardar',                 'Documentaciones::guardar');
    $routes->get('documentaciones/editar/(:num)',            'Documentaciones::editar/$1');
    $routes->post('documentaciones/actualizar/(:num)',       'Documentaciones::actualizar/$1');
    $routes->post('documentaciones/cambiar-estado/(:num)',   'Documentaciones::cambiarEstado/$1');
    $routes->post('documentaciones/eliminar/(:num)',          'Documentaciones::eliminar/$1');
    $routes->get('documentaciones/archivos/(:num)',          'Documentaciones::archivos/$1');
    $routes->post('documentaciones/subir-archivo/(:num)',    'Documentaciones::subirArchivo/$1');
    $routes->post('documentaciones/eliminar-archivo/(:num)', 'Documentaciones::eliminarArchivo/$1');
    $routes->get('documentaciones/ver-archivo/(:num)',       'Documentaciones::verArchivo/$1');

    // ── Módulo Contratos / Órdenes de Servicio ──────
    // Tipos de Orden de Servicio
    $routes->get('tipos-orden-servicio',                        'TiposOrdenServicio::index');
    $routes->post('tipos-orden-servicio/guardar',               'TiposOrdenServicio::guardar');
    $routes->post('tipos-orden-servicio/actualizar/(:num)',      'TiposOrdenServicio::actualizar/$1');
    $routes->post('tipos-orden-servicio/cambiar-estado/(:num)',  'TiposOrdenServicio::cambiarEstado/$1');
    $routes->post('tipos-orden-servicio/eliminar/(:num)',         'TiposOrdenServicio::eliminar/$1');

    // Personal
    $routes->get('personal',                     'Personal::index');
    $routes->get('personal/nuevo',               'Personal::nuevo');
    $routes->post('personal/guardar',            'Personal::guardar');
    $routes->get('personal/editar/(:num)',        'Personal::editar/$1');
    $routes->post('personal/actualizar/(:num)',   'Personal::actualizar/$1');
    $routes->post('personal/eliminar/(:num)',      'Personal::eliminar/$1');

    // Empresas
    $routes->get('empresas',                     'Empresas::index');
    $routes->get('empresas/nuevo',               'Empresas::nuevo');
    $routes->post('empresas/guardar',            'Empresas::guardar');
    $routes->get('empresas/editar/(:num)',       'Empresas::editar/$1');
    $routes->post('empresas/actualizar/(:num)',  'Empresas::actualizar/$1');
    $routes->post('empresas/eliminar/(:num)',    'Empresas::eliminar/$1');

    // Perfiles
    $routes->get('perfiles',                          'Perfiles::index');
    $routes->post('perfiles/guardar',                 'Perfiles::guardar');
    $routes->post('perfiles/actualizar/(:num)',       'Perfiles::actualizar/$1');
    $routes->post('perfiles/cambiar-estado/(:num)',   'Perfiles::cambiarEstado/$1');
    $routes->post('perfiles/eliminar/(:num)',         'Perfiles::eliminar/$1');

    // Responsables de alertas
    $routes->get('alerta-responsables',             'AlertaResponsables::index');
    $routes->post('alerta-responsables/guardar',    'AlertaResponsables::guardar');
    $routes->post('alerta-responsables/eliminar/(:num)', 'AlertaResponsables::eliminar/$1');

    // Plantillas de documentación
    $routes->get('plantillas-doc',                     'PlantillasDoc::index');
    $routes->get('plantillas-doc/nuevo',                'PlantillasDoc::nuevo');
    $routes->post('plantillas-doc/guardar',             'PlantillasDoc::guardar');
    $routes->get('plantillas-doc/editar/(:num)',        'PlantillasDoc::editar/$1');
    $routes->post('plantillas-doc/actualizar/(:num)',   'PlantillasDoc::actualizar/$1');
    $routes->post('plantillas-doc/eliminar/(:num)',     'PlantillasDoc::eliminar/$1');

    // Configuración de Taller (Órdenes de Trabajo): tipos de OT, sectores, especialidades, config general
    $routes->get('configuracion/taller',                                'ConfiguracionTaller::index');
    $routes->post('configuracion/taller/guardar-tipo',                  'ConfiguracionTaller::guardarTipo');
    $routes->post('configuracion/taller/actualizar-tipo/(:num)',        'ConfiguracionTaller::actualizarTipo/$1');
    $routes->post('configuracion/taller/cambiar-estado-tipo/(:num)',    'ConfiguracionTaller::cambiarEstadoTipo/$1');
    $routes->get('configuracion/taller/eliminar-tipo/(:num)',           'ConfiguracionTaller::eliminarTipo/$1');
    $routes->post('configuracion/taller/guardar-sector',                'ConfiguracionTaller::guardarSector');
    $routes->post('configuracion/taller/actualizar-sector/(:num)',      'ConfiguracionTaller::actualizarSector/$1');
    $routes->post('configuracion/taller/cambiar-estado-sector/(:num)',  'ConfiguracionTaller::cambiarEstadoSector/$1');
    $routes->get('configuracion/taller/eliminar-sector/(:num)',         'ConfiguracionTaller::eliminarSector/$1');
    $routes->post('configuracion/taller/guardar-especialidad',             'ConfiguracionTaller::guardarEspecialidad');
    $routes->post('configuracion/taller/actualizar-especialidad/(:num)',   'ConfiguracionTaller::actualizarEspecialidad/$1');
    $routes->post('configuracion/taller/cambiar-estado-especialidad/(:num)', 'ConfiguracionTaller::cambiarEstadoEspecialidad/$1');
    $routes->get('configuracion/taller/eliminar-especialidad/(:num)',   'ConfiguracionTaller::eliminarEspecialidad/$1');
    $routes->post('configuracion/taller/guardar-config',                'ConfiguracionTaller::guardarConfig');

    // Documentos de Personal / Empresa (legajo, carga, renovación, historial)
    $routes->get('personal/(:num)/documentos',        'DocumentosTitular::legajo/personal/$1');
    $routes->get('personal/(:num)/documentos/nuevo',  'DocumentosTitular::nuevo/personal/$1');
    $routes->get('personal/(:num)/legajo',             'DocumentosTitular::legajoZip/personal/$1');
    $routes->get('empresas/(:num)/documentos',         'DocumentosTitular::legajo/empresa/$1');
    $routes->get('empresas/(:num)/documentos/nuevo',   'DocumentosTitular::nuevo/empresa/$1');
    $routes->get('empresas/(:num)/legajo',              'DocumentosTitular::legajoZip/empresa/$1');
    $routes->get('proveedores/(:num)/documentos',       'DocumentosTitular::legajo/proveedor/$1');
    $routes->get('proveedores/(:num)/documentos/nuevo', 'DocumentosTitular::nuevo/proveedor/$1');
    $routes->get('proveedores/(:num)/legajo',           'DocumentosTitular::legajoZip/proveedor/$1');
    $routes->post('documentos-titular/guardar',                  'DocumentosTitular::guardar');
    $routes->get('documentos-titular/renovar/(:num)',            'DocumentosTitular::renovar/$1');
    $routes->post('documentos-titular/renovar/(:num)',           'DocumentosTitular::guardarRenovacion/$1');
    $routes->post('documentos-titular/eliminar/(:num)',          'DocumentosTitular::eliminar/$1');
    $routes->get('documentos-titular/archivos/(:num)',           'DocumentosTitular::archivos/$1');
    $routes->post('documentos-titular/subir-archivo/(:num)',     'DocumentosTitular::subirArchivo/$1');
    $routes->post('documentos-titular/eliminar-archivo/(:num)',  'DocumentosTitular::eliminarArchivo/$1');
    $routes->get('documentos-titular/ver-archivo/(:num)',        'DocumentosTitular::verArchivo/$1');

    // Carpetas de Empresa (estructura libre tipo Drive, hasta 3 niveles)
    $routes->get('empresas/(:num)/carpetas',                     'CarpetasEmpresa::index/$1');
    $routes->get('empresas/(:num)/carpetas/(:num)',               'CarpetasEmpresa::index/$1/$2');
    $routes->post('carpetas-empresa/crear/(:num)',                'CarpetasEmpresa::crear/$1');
    $routes->post('carpetas-empresa/renombrar/(:num)',            'CarpetasEmpresa::renombrar/$1');
    $routes->post('carpetas-empresa/eliminar/(:num)',             'CarpetasEmpresa::eliminar/$1');
    $routes->post('carpetas-empresa/subir-archivo/(:num)',        'CarpetasEmpresa::subirArchivo/$1');
    $routes->post('carpetas-empresa/subir-archivo-raiz/(:num)',   'CarpetasEmpresa::subirArchivoRaiz/$1');
    $routes->post('carpetas-empresa/eliminar-archivo/(:num)',     'CarpetasEmpresa::eliminarArchivo/$1');
    $routes->get('carpetas-empresa/ver-archivo/(:num)',           'CarpetasEmpresa::verArchivo/$1');

    // Contratos
    $routes->get('contratos',                          'Contratos::index');
    $routes->get('contratos/nuevo',                    'Contratos::nuevo');
    $routes->post('contratos/guardar',                 'Contratos::guardar');
    $routes->get('contratos/editar/(:num)',            'Contratos::editar/$1');
    $routes->post('contratos/actualizar/(:num)',       'Contratos::actualizar/$1');
    $routes->get('contratos/ver/(:num)',               'Contratos::ver/$1');
    $routes->post('contratos/eliminar/(:num)',          'Contratos::eliminar/$1');
    $routes->post('contratos/subir-archivo/(:num)',    'Contratos::subirArchivo/$1');
    $routes->post('contratos/eliminar-archivo/(:num)', 'Contratos::eliminarArchivo/$1');
    $routes->get('contratos/ver-archivo/(:num)',       'Contratos::verArchivo/$1');
    $routes->post('contratos/agregar-documento/(:num)', 'Contratos::agregarDocumentoRequerido/$1');
    $routes->post('contratos/quitar-documento/(:num)',  'Contratos::quitarDocumentoRequerido/$1');
    $routes->post('contratos/aplicar-plantilla/(:num)', 'Contratos::aplicarPlantilla/$1');

    // Órdenes de Servicio
    $routes->get('ordenes-servicio',                          'OrdenesServicio::index');
    $routes->get('ordenes-servicio/nuevo',                    'OrdenesServicio::nuevo');
    $routes->get('ordenes-servicio/nuevo/(:num)',             'OrdenesServicio::nuevo/$1');
    $routes->post('ordenes-servicio/guardar',                 'OrdenesServicio::guardar');
    $routes->get('ordenes-servicio/editar/(:num)',            'OrdenesServicio::editar/$1');
    $routes->post('ordenes-servicio/actualizar/(:num)',       'OrdenesServicio::actualizar/$1');
    $routes->post('ordenes-servicio/cambiar-estado/(:num)',   'OrdenesServicio::cambiarEstado/$1');
    $routes->post('ordenes-servicio/subir-archivo/(:num)',    'OrdenesServicio::subirArchivo/$1');
    $routes->post('ordenes-servicio/eliminar-archivo/(:num)', 'OrdenesServicio::eliminarArchivo/$1');
    $routes->get('ordenes-servicio/ver-archivo/(:num)',       'OrdenesServicio::verArchivo/$1');
    $routes->get('ordenes-servicio/chequear-disponibilidad',  'OrdenesServicio::chequearDisponibilidad');

    // Órdenes de Trabajo (OT) de mantenimiento
    $routes->get('ordenes-trabajo',                               'OrdenesTrabajo::index');
    $routes->get('ordenes-trabajo/nueva',                         'OrdenesTrabajo::nuevo');
    $routes->get('ordenes-trabajo/nueva/(:num)',                  'OrdenesTrabajo::nuevo/$1');
    $routes->post('ordenes-trabajo/guardar',                      'OrdenesTrabajo::guardar');
    $routes->get('ordenes-trabajo/servicios-del-equipo/(:num)',   'OrdenesTrabajo::serviciosDelEquipo/$1');
    $routes->get('ordenes-trabajo/(:num)',                        'OrdenesTrabajo::ver/$1');
    $routes->post('ordenes-trabajo/pasar-en-ejecucion/(:num)',    'OrdenesTrabajo::pasarEnEjecucion/$1');
    $routes->post('ordenes-trabajo/cerrar/(:num)',                'OrdenesTrabajo::cerrar/$1');
    $routes->post('ordenes-trabajo/anular/(:num)',                'OrdenesTrabajo::anular/$1');
    $routes->post('ordenes-trabajo/reabrir/(:num)',               'OrdenesTrabajo::reabrir/$1');
    $routes->post('ordenes-trabajo/tarea/guardar/(:num)',         'OrdenesTrabajo::guardarTarea/$1');
    $routes->post('ordenes-trabajo/tarea/toggle/(:num)',          'OrdenesTrabajo::toggleTarea/$1');
    $routes->post('ordenes-trabajo/tarea/eliminar/(:num)',        'OrdenesTrabajo::eliminarTarea/$1');
    $routes->post('ordenes-trabajo/hora/guardar/(:num)',          'OrdenesTrabajo::guardarHora/$1');
    $routes->post('ordenes-trabajo/hora/eliminar/(:num)',         'OrdenesTrabajo::eliminarHora/$1');
    $routes->post('ordenes-trabajo/tercero/guardar/(:num)',       'OrdenesTrabajo::guardarTercero/$1');
    $routes->post('ordenes-trabajo/tercero/eliminar/(:num)',      'OrdenesTrabajo::eliminarTercero/$1');

    // Novedades (ABM básico + Grilla/Resumen/Para liquidación — Fase 2)
    $routes->get('novedades',                          'Novedades::index');
    $routes->get('novedades/grilla',                    'Novedades::grilla');
    $routes->get('novedades/nuevo',                    'Novedades::nuevo');
    $routes->post('novedades/guardar',                 'Novedades::guardar');
    $routes->get('novedades/ver/(:num)',                'Novedades::ver/$1');
    $routes->get('novedades/editar/(:num)',             'Novedades::editar/$1');
    $routes->post('novedades/actualizar/(:num)',        'Novedades::actualizar/$1');
    $routes->post('novedades/eliminar/(:num)',          'Novedades::eliminar/$1');
    $routes->post('novedades/subir-archivo/(:num)',     'Novedades::subirArchivo/$1');
    $routes->post('novedades/eliminar-archivo/(:num)',  'Novedades::eliminarArchivo/$1');
    $routes->get('novedades/ver-archivo/(:num)',        'Novedades::verArchivo/$1');

    // Disponibilidad de vehículos (Fase 2) — mismo nivel de acceso que OS
    $routes->get('disponibilidad', 'Disponibilidad::index');

    // Configuración (rosters, tipos de novedad): solo administrador
    $routes->group('configuracion', ['namespace' => 'App\Controllers\Configuracion', 'filter' => 'soloadmin'], function($routes) {
        $routes->get('rosters',                     'Rosters::index');
        $routes->get('rosters/nuevo',                'Rosters::nuevo');
        $routes->post('rosters/guardar',             'Rosters::guardar');
        $routes->get('rosters/editar/(:num)',         'Rosters::editar/$1');
        $routes->post('rosters/actualizar/(:num)',    'Rosters::actualizar/$1');
        $routes->post('rosters/eliminar/(:num)',       'Rosters::eliminar/$1');

        $routes->get('tipos-novedad',                     'TiposNovedad::index');
        $routes->get('tipos-novedad/nuevo',                'TiposNovedad::nuevo');
        $routes->post('tipos-novedad/guardar',             'TiposNovedad::guardar');
        $routes->get('tipos-novedad/editar/(:num)',         'TiposNovedad::editar/$1');
        $routes->post('tipos-novedad/actualizar/(:num)',    'TiposNovedad::actualizar/$1');
        $routes->post('tipos-novedad/eliminar/(:num)',       'TiposNovedad::eliminar/$1');
    });

    // ── Módulo Stock / Inventario ──────
    $routes->group('stock', ['namespace' => 'App\Controllers\Stock'], function($routes) {

        // Solo administrador: catálogos, ajustes manuales y transferencias
        $routes->group('', ['filter' => 'soloadmin'], function($routes) {
            // Categorías
            $routes->get('categorias',                     'Categorias::index');
            $routes->get('categorias/nuevo',                'Categorias::nuevo');
            $routes->post('categorias/guardar',             'Categorias::guardar');
            $routes->get('categorias/editar/(:num)',         'Categorias::editar/$1');
            $routes->post('categorias/actualizar/(:num)',    'Categorias::actualizar/$1');
            $routes->post('categorias/eliminar/(:num)',       'Categorias::eliminar/$1');

            // Almacenes
            $routes->get('almacenes',                     'Almacenes::index');
            $routes->get('almacenes/nuevo',                'Almacenes::nuevo');
            $routes->post('almacenes/guardar',             'Almacenes::guardar');
            $routes->get('almacenes/editar/(:num)',         'Almacenes::editar/$1');
            $routes->post('almacenes/actualizar/(:num)',    'Almacenes::actualizar/$1');
            $routes->post('almacenes/eliminar/(:num)',       'Almacenes::eliminar/$1');

            // Productos (catálogo — la búsqueda para los formularios de movimiento va aparte, más abajo)
            $routes->get('productos',                     'Productos::index');
            $routes->get('productos/nuevo',                'Productos::nuevo');
            $routes->post('productos/guardar',             'Productos::guardar');
            $routes->get('productos/ver/(:num)',            'Productos::ver/$1');
            $routes->get('productos/editar/(:num)',         'Productos::editar/$1');
            $routes->post('productos/actualizar/(:num)',    'Productos::actualizar/$1');
            $routes->post('productos/eliminar/(:num)',       'Productos::eliminar/$1');

            // Ajuste manual de inventario
            $routes->get('inventario/ajuste',              'Inventario::ajuste');
            $routes->post('inventario/ajuste/guardar',     'Inventario::guardarAjuste');

            // Centros de costo
            $routes->get('centros-costo',                     'CentrosCosto::index');
            $routes->get('centros-costo/nuevo',                'CentrosCosto::nuevo');
            $routes->post('centros-costo/guardar',             'CentrosCosto::guardar');
            $routes->get('centros-costo/editar/(:num)',         'CentrosCosto::editar/$1');
            $routes->post('centros-costo/actualizar/(:num)',    'CentrosCosto::actualizar/$1');
            $routes->post('centros-costo/eliminar/(:num)',       'CentrosCosto::eliminar/$1');

            // Roles de compras
            $routes->get('roles-compras',           'RolesCompras::index');
            $routes->post('roles-compras/guardar',  'RolesCompras::guardar');

            // Setup de apropiación
            $routes->get('apropiacion-setup',                 'ApropiacionSetup::index');
            $routes->get('apropiacion-setup/nuevo',            'ApropiacionSetup::nuevo');
            $routes->post('apropiacion-setup/guardar',         'ApropiacionSetup::guardar');
            $routes->post('apropiacion-setup/eliminar/(:num)', 'ApropiacionSetup::eliminar/$1');

            // Reporte de apropiación
            $routes->get('compras/reporte-apropiacion', 'Compras\ReporteApropiacion::index');

            // Transferencias
            $routes->get('transferencias',                'Transferencias::index');
            $routes->get('transferencias/nuevo',           'Transferencias::nuevo');
            $routes->post('transferencias/guardar',        'Transferencias::guardar');
            $routes->get('transferencias/ver/(:num)',       'Transferencias::ver/$1');
            $routes->post('transferencias/confirmar/(:num)','Transferencias::confirmar/$1');
            $routes->post('transferencias/anular/(:num)',   'Transferencias::anular/$1');
        });

        // Administrador o encargado de depósito: ver stock, entradas y salidas
        // de los almacenes donde esté asignado (el alcance exacto lo filtra
        // cada controlador, no solo este grupo de rutas).
        $routes->group('', ['filter' => 'almacenacceso'], function($routes) {
            $routes->get('productos/buscar',               'Productos::buscar');

            $routes->get('inventario',                    'Inventario::index');

            // Entradas
            $routes->get('entradas',                      'Entradas::index');
            $routes->get('entradas/nuevo',                 'Entradas::nuevo');
            $routes->post('entradas/guardar',              'Entradas::guardar');
            $routes->get('entradas/ver/(:num)',             'Entradas::ver/$1');
            $routes->post('entradas/confirmar/(:num)',      'Entradas::confirmar/$1');
            $routes->post('entradas/anular/(:num)',         'Entradas::anular/$1');
            $routes->post('entradas/subir-archivo/(:num)',    'Entradas::subirArchivo/$1');
            $routes->post('entradas/eliminar-archivo/(:num)', 'Entradas::eliminarArchivo/$1');
            $routes->get('entradas/ver-archivo/(:num)',        'Entradas::verArchivo/$1');

            // Salidas
            $routes->get('salidas',                       'Salidas::index');
            $routes->get('salidas/nuevo',                  'Salidas::nuevo');
            $routes->post('salidas/guardar',               'Salidas::guardar');
            $routes->get('salidas/ver/(:num)',              'Salidas::ver/$1');
            $routes->post('salidas/confirmar/(:num)',       'Salidas::confirmar/$1');
            $routes->post('salidas/anular/(:num)',          'Salidas::anular/$1');
            $routes->post('salidas/subir-archivo/(:num)',    'Salidas::subirArchivo/$1');
            $routes->post('salidas/eliminar-archivo/(:num)', 'Salidas::eliminarArchivo/$1');
            $routes->get('salidas/ver-archivo/(:num)',        'Salidas::verArchivo/$1');
        });

        // Compras: solicitudes de pedido + aprobación. Acceso: admin o
        // cualquiera con algún rol de compras (ComprasAccesoFilter); el rol
        // específico necesario para cada acción lo resuelve cada controller.
        $routes->group('compras', ['namespace' => 'App\Controllers\Stock\Compras', 'filter' => 'comprasacceso'], function($routes) {
            // Solicitudes de pedido
            $routes->get('solicitudes',                         'Solicitudes::index');
            $routes->get('solicitudes/nuevo',                    'Solicitudes::nuevo');
            $routes->post('solicitudes/guardar',                 'Solicitudes::guardar');
            $routes->get('solicitudes/ver/(:num)',                'Solicitudes::ver/$1');
            $routes->get('solicitudes/editar/(:num)',             'Solicitudes::editar/$1');
            $routes->post('solicitudes/actualizar/(:num)',        'Solicitudes::actualizar/$1');
            $routes->post('solicitudes/enviar/(:num)',            'Solicitudes::enviar/$1');
            $routes->post('solicitudes/eliminar/(:num)',          'Solicitudes::eliminar/$1');

            // Bandeja de aprobación
            $routes->get('aprobaciones',                        'Aprobaciones::index');
            $routes->get('aprobaciones/ver/(:num)',               'Aprobaciones::ver/$1');
            $routes->post('aprobaciones/aprobar/(:num)',          'Aprobaciones::aprobar/$1');
            $routes->post('aprobaciones/rechazar/(:num)',         'Aprobaciones::rechazar/$1');

            // Comparativo de proveedores
            $routes->get('comparativo/(:num)',                  'Comparativo::index/$1');
            $routes->post('comparativo/guardar/(:num)',          'Comparativo::guardar/$1');
            $routes->post('comparativo/elegir/(:num)',           'Comparativo::elegir/$1');

            // Órdenes de Compra
            $routes->get('oc',                                  'OrdenesCompra::index');
            $routes->get('oc/nuevo/(:num)',                      'OrdenesCompra::nuevo/$1');
            $routes->post('oc/guardar/(:num)',                   'OrdenesCompra::guardar/$1');
            $routes->get('oc/ver/(:num)',                        'OrdenesCompra::ver/$1');
            $routes->get('oc/imprimir/(:num)',                   'OrdenesCompra::imprimir/$1');
            $routes->post('oc/anular/(:num)',                    'OrdenesCompra::anular/$1');
            $routes->post('oc/guardar-apropiacion/(:num)',       'OrdenesCompra::guardarApropiacion/$1');
        });
    });
});
