-- ============================================================
-- Órdenes de Trabajo de mantenimiento (OT)
-- (Thorkell — Documento funcional: Órdenes de Trabajo de mantenimiento, 20-25/11/2026)
--
-- Tablas nuevas: CREATE TABLE IF NOT EXISTS (re-ejecutable). Los ALTER a
-- tablas existentes NO son re-ejecutables (corren una sola vez), pero son
-- aditivos: columnas nuevas nullable o con DEFAULT, no tocan filas
-- existentes.
--
-- Correcciones aplicadas contra el código/esquema real de acces1 (ver plan,
-- sección "Verificaciones del §3"):
--  - El depósito de Stock es `stock_almacenes` (PK `id_almacen`), no
--    `stock_depositos`/`id_deposito` como decía el borrador del documento.
--  - `servicios.email_vencido_enviado` es TINYINT(1) NOT NULL DEFAULT 0 (no
--    DATE) — el cierre de OT resetea ese flag a 0, no a NULL.
--  - `cuenta_usuarios.rol` es un ENUM existente; se le agrega
--    'encargado_taller' con ALTER ... MODIFY (ver abajo), no se crea una
--    tabla de roles aparte.
--  - `personal.cargo` es texto libre, no sirve para identificar operarios de
--    taller; se agrega `personal.es_operario_taller`, mismo patrón que la
--    columna `es_chofer` que ya existe en esa tabla.
--  - La configuración de la cuenta para OT se agrega directo en `cuentas`
--    (no existe ninguna tabla de config separada hoy — `cuentas` ya tiene
--    columnas sueltas de configuración como `modulos_deshabilitados`).
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Catálogos de configuración (por cuenta)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tipos_ot` (
    `id_tipo_ot`           INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`            INT(11) NOT NULL,
    `nombre`               VARCHAR(50) NOT NULL,
    `resuelve_servicios`   TINYINT(1) NOT NULL DEFAULT 0,
    `fotos_minimas_cierre` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `es_base`              TINYINT(1) NOT NULL DEFAULT 0,
    `activo`               TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`           DATETIME NULL DEFAULT NULL,
    `updated_at`           DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_tipo_ot`),
    UNIQUE KEY `uq_tipo_ot` (`id_cuenta`, `nombre`),
    CONSTRAINT `fk_tipoot_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_sectores` (
    `id_ot_sector` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`    INT(11) NOT NULL,
    `nombre`       VARCHAR(50) NOT NULL,
    `usa_panos`    TINYINT(1) NOT NULL DEFAULT 0,
    `orden`        SMALLINT NOT NULL DEFAULT 0,
    `activo`       TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_ot_sector`),
    UNIQUE KEY `uq_ot_sector` (`id_cuenta`, `nombre`),
    CONSTRAINT `fk_otsector_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `especialidades` (
    `id_especialidad` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`       INT(11) NOT NULL,
    `nombre`          VARCHAR(50) NOT NULL,
    `letra`           VARCHAR(3) NOT NULL,
    `costo_hora`      DECIMAL(12,2) NOT NULL DEFAULT 0,
    `activo`          TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`      DATETIME NULL DEFAULT NULL,
    `updated_at`      DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_especialidad`),
    UNIQUE KEY `uq_especialidad` (`id_cuenta`, `nombre`),
    CONSTRAINT `fk_especialidad_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE,
    CONSTRAINT `chk_esp_costo` CHECK (`costo_hora` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. OT
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ordenes_trabajo` (
    `id_ot`                   INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`               INT(11) NOT NULL,
    `numero`                  VARCHAR(20) NOT NULL,
    `id_tipo_ot`              INT(11) NOT NULL,
    `id_equipo`               INT(11) NOT NULL,
    `id_almacen`              INT(11) NOT NULL,
    `id_contrato`             INT(11) NULL DEFAULT NULL,
    `id_centro_costo`         INT(11) NOT NULL,
    `id_personal_chofer`      INT(11) NULL DEFAULT NULL,
    `id_checklist_respuesta`  INT(11) NULL DEFAULT NULL,
    `fecha_ingreso`           DATETIME NOT NULL,
    `km_ingreso`              DECIMAL(12,2) NULL DEFAULT NULL,
    `hs_ingreso`              DECIMAL(12,2) NULL DEFAULT NULL,
    `combustible`             ENUM('vacio','1/4','1/2','3/4','lleno') NULL DEFAULT NULL,
    `inspeccion_visual`       TEXT NULL DEFAULT NULL,
    `observaciones`           TEXT NULL DEFAULT NULL,
    `fecha_entrega`           DATETIME NULL DEFAULT NULL,
    `km_salida`               DECIMAL(12,2) NULL DEFAULT NULL,
    `hs_salida`               DECIMAL(12,2) NULL DEFAULT NULL,
    `estado`                  ENUM('abierta','en_ejecucion','cerrada','anulada') NOT NULL DEFAULT 'abierta',
    `facturable_cliente`      TINYINT(1) NOT NULL DEFAULT 0,
    `estado_cobro`            ENUM('no_aplica','pendiente','facturado') NOT NULL DEFAULT 'no_aplica',
    `nro_factura`             VARCHAR(30) NULL DEFAULT NULL,
    `hash_cierre`             CHAR(64) NULL DEFAULT NULL,
    `id_usuario_alta`         INT(11) NOT NULL,
    `id_usuario_cierre`       INT(11) NULL DEFAULT NULL,
    `fecha_cierre`            DATETIME NULL DEFAULT NULL,
    `motivo_anulacion`        VARCHAR(255) NULL DEFAULT NULL,
    `created_at`              DATETIME NULL DEFAULT NULL,
    `updated_at`              DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_ot`),
    UNIQUE KEY `uq_ot_numero` (`id_cuenta`, `numero`),
    KEY `ix_ot_equipo` (`id_equipo`, `estado`),
    KEY `ix_ot_cuenta_estado` (`id_cuenta`, `estado`, `fecha_ingreso`),
    CONSTRAINT `fk_ot_tipo`     FOREIGN KEY (`id_tipo_ot`)         REFERENCES `tipos_ot`        (`id_tipo_ot`)       ON DELETE RESTRICT,
    CONSTRAINT `fk_ot_equipo`   FOREIGN KEY (`id_equipo`)          REFERENCES `equipos`         (`id_equipo`)        ON DELETE RESTRICT,
    CONSTRAINT `fk_ot_almacen`  FOREIGN KEY (`id_almacen`)         REFERENCES `stock_almacenes` (`id_almacen`)       ON DELETE RESTRICT,
    CONSTRAINT `fk_ot_contrato` FOREIGN KEY (`id_contrato`)        REFERENCES `contratos`       (`id_contrato`)      ON DELETE RESTRICT,
    CONSTRAINT `fk_ot_cc`       FOREIGN KEY (`id_centro_costo`)    REFERENCES `centros_costo`   (`id_centro_costo`)  ON DELETE RESTRICT,
    CONSTRAINT `fk_ot_chofer`   FOREIGN KEY (`id_personal_chofer`) REFERENCES `personal`        (`id_personal`)      ON DELETE RESTRICT,
    CONSTRAINT `chk_ot_km`      CHECK (`km_salida` IS NULL OR `km_ingreso` IS NULL OR `km_salida` >= `km_ingreso`),
    CONSTRAINT `chk_ot_hs`      CHECK (`hs_salida` IS NULL OR `hs_ingreso` IS NULL OR `hs_salida` >= `hs_ingreso`),
    CONSTRAINT `chk_ot_fechas`  CHECK (`fecha_entrega` IS NULL OR `fecha_entrega` >= `fecha_ingreso`),
    CONSTRAINT `chk_ot_cobro`   CHECK (`facturable_cliente` = 1 OR `estado_cobro` = 'no_aplica')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_servicios` (
    `id_ot`               INT(11) NOT NULL,
    `id_servicio`         INT(11) NOT NULL,
    `base_anterior_num`   DECIMAL(12,2) NULL DEFAULT NULL,
    `base_anterior_fecha` DATE NULL DEFAULT NULL,
    PRIMARY KEY (`id_ot`, `id_servicio`),
    KEY `ix_ots_servicio` (`id_servicio`),
    CONSTRAINT `fk_ots_ot`       FOREIGN KEY (`id_ot`)       REFERENCES `ordenes_trabajo` (`id_ot`)       ON DELETE CASCADE,
    CONSTRAINT `fk_ots_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios`       (`id_servicio`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_tareas` (
    `id_ot_tarea`  INT(11) NOT NULL AUTO_INCREMENT,
    `id_ot`        INT(11) NOT NULL,
    `id_ot_sector` INT(11) NOT NULL,
    `descripcion`  VARCHAR(255) NOT NULL,
    `id_personal`  INT(11) NULL DEFAULT NULL,
    `panos`        DECIMAL(6,2) NULL DEFAULT NULL,
    `realizada`    TINYINT(1) NOT NULL DEFAULT 0,
    `orden`        SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_ot_tarea`),
    KEY `ix_ott_ot` (`id_ot`),
    CONSTRAINT `fk_ott_ot`       FOREIGN KEY (`id_ot`)        REFERENCES `ordenes_trabajo` (`id_ot`)        ON DELETE CASCADE,
    CONSTRAINT `fk_ott_sector`   FOREIGN KEY (`id_ot_sector`) REFERENCES `ot_sectores`     (`id_ot_sector`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ott_personal` FOREIGN KEY (`id_personal`)  REFERENCES `personal`        (`id_personal`)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_horas_tabuladas` (
    `id_ot`           INT(11) NOT NULL,
    `id_especialidad` INT(11) NOT NULL,
    `horas`           DECIMAL(6,2) NOT NULL,
    PRIMARY KEY (`id_ot`, `id_especialidad`),
    CONSTRAINT `fk_oht_ot`  FOREIGN KEY (`id_ot`)           REFERENCES `ordenes_trabajo` (`id_ot`)           ON DELETE CASCADE,
    CONSTRAINT `fk_oht_esp` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidades`  (`id_especialidad`) ON DELETE RESTRICT,
    CONSTRAINT `chk_oht_horas` CHECK (`horas` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_horas` (
    `id_ot_hora`       INT(11) NOT NULL AUTO_INCREMENT,
    `id_ot`            INT(11) NOT NULL,
    `id_personal`      INT(11) NOT NULL,
    `id_especialidad`  INT(11) NOT NULL,
    `fecha`            DATE NOT NULL,
    `horas`            DECIMAL(6,2) NOT NULL,
    `costo_hora`       DECIMAL(12,2) NOT NULL,
    `importe`          DECIMAL(14,2) GENERATED ALWAYS AS (ROUND(`horas` * `costo_hora`, 2)) STORED,
    `id_usuario_carga` INT(11) NOT NULL,
    `created_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_ot_hora`),
    KEY `ix_oh_ot` (`id_ot`),
    CONSTRAINT `fk_oh_ot`       FOREIGN KEY (`id_ot`)           REFERENCES `ordenes_trabajo` (`id_ot`)           ON DELETE CASCADE,
    CONSTRAINT `fk_oh_personal` FOREIGN KEY (`id_personal`)     REFERENCES `personal`        (`id_personal`)     ON DELETE RESTRICT,
    CONSTRAINT `fk_oh_esp`      FOREIGN KEY (`id_especialidad`) REFERENCES `especialidades`  (`id_especialidad`) ON DELETE RESTRICT,
    CONSTRAINT `chk_oh_horas` CHECK (`horas` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_terceros` (
    `id_ot_tercero`     INT(11) NOT NULL AUTO_INCREMENT,
    `id_ot`             INT(11) NOT NULL,
    `id_proveedor`      INT(11) NOT NULL,
    `descripcion`       VARCHAR(255) NOT NULL,
    `importe_estimado`  DECIMAL(14,2) NULL DEFAULT NULL,
    `id_oc_item`        INT(11) NULL DEFAULT NULL,
    `nro_comprobante`   VARCHAR(30) NULL DEFAULT NULL,
    PRIMARY KEY (`id_ot_tercero`),
    KEY `ix_oter_ot` (`id_ot`),
    CONSTRAINT `fk_oter_ot`   FOREIGN KEY (`id_ot`)        REFERENCES `ordenes_trabajo` (`id_ot`)        ON DELETE CASCADE,
    CONSTRAINT `fk_oter_prov` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores`     (`id_proveedor`) ON DELETE RESTRICT,
    CONSTRAINT `fk_oter_oci`  FOREIGN KEY (`id_oc_item`)   REFERENCES `oc_items`        (`id_oc_item`)   ON DELETE RESTRICT,
    UNIQUE KEY `uq_oter_oci` (`id_oc_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_archivos` (
    `idarchivo`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`        INT(11) NOT NULL,
    `id_ot`            INT(11) NOT NULL,
    `nombre_original`  VARCHAR(255) NOT NULL,
    `nombre_archivo`   VARCHAR(255) NOT NULL,
    `mime`             VARCHAR(100) NULL DEFAULT NULL,
    `tamanio`          INT(11) NULL DEFAULT NULL,
    `descripcion`      VARCHAR(150) NULL DEFAULT NULL,
    `id_usuario`       INT(11) NOT NULL,
    `created_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `ix_oarch_ot` (`id_ot`),
    CONSTRAINT `fk_oarch_ot` FOREIGN KEY (`id_ot`) REFERENCES `ordenes_trabajo` (`id_ot`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_evidencias` (
    `id_evidencia`       INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`          INT(11) NOT NULL,
    `id_ot`              INT(11) NOT NULL,
    `tipo`               ENUM('foto','firma') NOT NULL,
    `momento`            ENUM('ingreso','tarea','cierre') NOT NULL,
    `id_ot_tarea`        INT(11) NULL DEFAULT NULL,
    `nombre_archivo`     VARCHAR(255) NOT NULL,
    `hash_archivo`       CHAR(64) NOT NULL,
    `descripcion`        VARCHAR(100) NULL DEFAULT NULL,
    `firmante_nombre`    VARCHAR(100) NULL DEFAULT NULL,
    `firmante_dni`       VARCHAR(15) NULL DEFAULT NULL,
    `firmante_caracter`  ENUM('tecnico','encargado','chofer','cliente') NULL DEFAULT NULL,
    `latitud`            DECIMAL(10,7) NULL DEFAULT NULL,
    `longitud`           DECIMAL(10,7) NULL DEFAULT NULL,
    `precision_m`        DECIMAL(8,1) NULL DEFAULT NULL,
    `ubicacion_estado`   ENUM('ok','denegada','no_disponible') NOT NULL,
    `fecha_servidor`     DATETIME NOT NULL,
    `id_usuario`         INT(11) NOT NULL,
    `ip`                 VARCHAR(45) NULL DEFAULT NULL,
    `user_agent`         VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id_evidencia`),
    KEY `ix_oev_ot` (`id_ot`, `momento`),
    CONSTRAINT `fk_oev_ot`    FOREIGN KEY (`id_ot`)       REFERENCES `ordenes_trabajo` (`id_ot`)       ON DELETE CASCADE,
    CONSTRAINT `fk_oev_tarea` FOREIGN KEY (`id_ot_tarea`) REFERENCES `ot_tareas`       (`id_ot_tarea`) ON DELETE SET NULL,
    CONSTRAINT `chk_oev_firma` CHECK (`tipo` = 'foto' OR (`firmante_nombre` IS NOT NULL AND `firmante_caracter` IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ot_auditoria` (
    `id`            INT(11) NOT NULL AUTO_INCREMENT,
    `id_ot`         INT(11) NOT NULL,
    `accion`        ENUM('apertura','cierre','reapertura','anulacion') NOT NULL,
    `motivo`        VARCHAR(255) NULL DEFAULT NULL,
    `hash_vigente`  CHAR(64) NULL DEFAULT NULL,
    `id_usuario`    INT(11) NOT NULL,
    `fecha`         DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_oaud_ot` FOREIGN KEY (`id_ot`) REFERENCES `ordenes_trabajo` (`id_ot`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. Lecturas del vehículo
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `equipo_lecturas` (
    `id_lectura` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`  INT(11) NOT NULL,
    `id_equipo`  INT(11) NOT NULL,
    `unidad`     ENUM('km','horas') NOT NULL,
    `valor`      DECIMAL(12,2) NOT NULL,
    `fecha`      DATETIME NOT NULL,
    `origen`     ENUM('manual','checklist','ot') NOT NULL,
    `id_origen`  INT(11) NULL DEFAULT NULL,
    `motivo`     VARCHAR(255) NULL DEFAULT NULL,
    `id_usuario` INT(11) NULL DEFAULT NULL,
    PRIMARY KEY (`id_lectura`),
    KEY `ix_lect_equipo` (`id_equipo`, `unidad`, `fecha`),
    CONSTRAINT `fk_lect_equipo` FOREIGN KEY (`id_equipo`) REFERENCES `equipos` (`id_equipo`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. Imputación del costo (compartida con Compras y Stock)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `imputaciones_costo` (
    `id_imputacion`   INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`       INT(11) NOT NULL,
    `fecha`           DATE NOT NULL,
    `importe`         DECIMAL(14,2) NOT NULL,
    `id_centro_costo` INT(11) NOT NULL,
    `id_contrato`     INT(11) NULL DEFAULT NULL,
    `id_equipo`       INT(11) NULL DEFAULT NULL,
    `id_ot`           INT(11) NULL DEFAULT NULL,
    `tipo_costo`      ENUM('repuesto','mano_obra','tercero','compra_directa','consumo_interno') NOT NULL,
    `origen_tipo`     ENUM('salida_detalle','ot_hora','oc_item') NOT NULL,
    `origen_id`       INT(11) NOT NULL,
    `porcentaje`      DECIMAL(5,2) NOT NULL DEFAULT 100,
    `estado`          ENUM('vigente','anulada') NOT NULL DEFAULT 'vigente',
    `vigente_flag`    TINYINT GENERATED ALWAYS AS (IF(`estado` = 'vigente', 1, NULL)) STORED,
    `created_at`      DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_imputacion`),
    -- Un renglón de origen no puede imputarse dos veces al mismo centro de costo
    -- mientras esté vigente (vigente_flag NULL en las anuladas permite conservarlas
    -- como historial sin chocar con la unique key).
    UNIQUE KEY `uq_imp_origen` (`origen_tipo`, `origen_id`, `id_centro_costo`, `vigente_flag`),
    KEY `ix_imp_cc`       (`id_cuenta`, `id_centro_costo`, `fecha`),
    KEY `ix_imp_contrato` (`id_cuenta`, `id_contrato`, `fecha`),
    KEY `ix_imp_equipo`   (`id_cuenta`, `id_equipo`, `fecha`),
    KEY `ix_imp_ot`       (`id_ot`),
    CONSTRAINT `fk_imp_cc`       FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo`   (`id_centro_costo`) ON DELETE RESTRICT,
    CONSTRAINT `fk_imp_contrato` FOREIGN KEY (`id_contrato`)     REFERENCES `contratos`       (`id_contrato`)     ON DELETE RESTRICT,
    CONSTRAINT `fk_imp_equipo`   FOREIGN KEY (`id_equipo`)       REFERENCES `equipos`         (`id_equipo`)       ON DELETE RESTRICT,
    CONSTRAINT `fk_imp_ot`       FOREIGN KEY (`id_ot`)           REFERENCES `ordenes_trabajo` (`id_ot`)           ON DELETE RESTRICT,
    CONSTRAINT `chk_imp_pct` CHECK (`porcentaje` > 0 AND `porcentaje` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. ALTERs a tablas existentes
-- ------------------------------------------------------------

ALTER TABLE `equipos`
    ADD COLUMN `odometro_actual`       DECIMAL(12,2) NULL DEFAULT NULL,
    ADD COLUMN `horometro_actual`      DECIMAL(12,2) NULL DEFAULT NULL,
    ADD COLUMN `fecha_ultima_lectura`  DATETIME NULL DEFAULT NULL,
    ADD COLUMN `id_centro_costo`       INT(11) NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_equipo_cc` FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo` (`id_centro_costo`) ON DELETE RESTRICT;

ALTER TABLE `stock_movimientos`
    ADD COLUMN `id_orden_trabajo` INT(11) NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_mov_ot` FOREIGN KEY (`id_orden_trabajo`) REFERENCES `ordenes_trabajo` (`id_ot`) ON DELETE RESTRICT;

ALTER TABLE `solicitudes_pedido`
    ADD COLUMN `id_orden_trabajo` INT(11) NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_sp_ot` FOREIGN KEY (`id_orden_trabajo`) REFERENCES `ordenes_trabajo` (`id_ot`) ON DELETE RESTRICT;

ALTER TABLE `oc_items`
    ADD COLUMN `id_orden_trabajo` INT(11) NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_oci_ot` FOREIGN KEY (`id_orden_trabajo`) REFERENCES `ordenes_trabajo` (`id_ot`) ON DELETE RESTRICT;

-- Sin equivalente hoy en stock_productos (verificado: no hay "controla_stock"/
-- "inventariable" en ningún lado).
ALTER TABLE `stock_productos`
    ADD COLUMN `controla_stock` TINYINT(1) NOT NULL DEFAULT 1;

-- Rol de taller: se agrega al ENUM existente (no se crea una tabla de roles
-- aparte — ver nota de verificación #6). Todo el código que compara rol usa
-- `===` contra un valor puntual, así que ampliar el ENUM es seguro.
ALTER TABLE `cuenta_usuarios`
    MODIFY COLUMN `rol` ENUM('administrador','colaborador','conductor','encargado_taller') NOT NULL DEFAULT 'colaborador';

-- Operario de taller: mismo patrón que `es_chofer`, que ya existe en esta tabla.
ALTER TABLE `personal`
    ADD COLUMN `es_operario_taller` TINYINT(1) NOT NULL DEFAULT 0;

-- Configuración de OT por cuenta (no existe tabla de config separada — se
-- agrega directo en `cuentas`, que ya tiene columnas sueltas de config como
-- `modulos_deshabilitados`).
ALTER TABLE `cuentas`
    ADD COLUMN `ot_codigo_formulario`         VARCHAR(20)  NULL DEFAULT NULL,
    ADD COLUMN `ot_revision`                  VARCHAR(30)  NULL DEFAULT NULL,
    ADD COLUMN `ot_recomendaciones`           TEXT         NULL DEFAULT NULL,
    ADD COLUMN `ot_firma_chofer_obligatoria`  TINYINT(1)   NOT NULL DEFAULT 0,
    ADD COLUMN `modo_imputacion_stock`        ENUM('consumo','compra') NOT NULL DEFAULT 'consumo',
    ADD COLUMN `contrato_obligatorio`         TINYINT(1)   NOT NULL DEFAULT 0,
    ADD COLUMN `id_contrato_estructura`       INT(11)      NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_cuenta_contrato_estructura` FOREIGN KEY (`id_contrato_estructura`) REFERENCES `contratos` (`id_contrato`) ON DELETE SET NULL;

-- tipo_servicios pasa a ser por cuenta (hoy es global). Paso 1: columna
-- nullable. Los pasos 2 (copiar el catálogo existente a cada cuenta real y
-- remapear servicios.id_tipo_servicio) y 3 (NOT NULL + UNIQUE) se hacen
-- a mano, en ese orden, para no romper los `servicios` ya cargados de
-- Thorkell — no son parte de este script porque dependen de qué cuenta(s)
-- reales existan al momento de correrlo.
ALTER TABLE `tipo_servicios`
    ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL,
    ADD CONSTRAINT `fk_tiposerv_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 6. Seeds (por cuenta) — ejecutar reemplazando <ID_CUENTA> por el id_cuenta
--    real de Thorkell (SELECT id_cuenta, nombre_cuenta FROM cuentas;)
-- ------------------------------------------------------------

-- Tipos de OT base (es_base = 1, no se borran desde el ABM)
INSERT INTO `tipos_ot` (`id_cuenta`, `nombre`, `resuelve_servicios`, `fotos_minimas_cierre`, `es_base`, `activo`)
SELECT <ID_CUENTA>, v.nombre, v.resuelve_servicios, v.fotos_minimas_cierre, 1, 1
FROM (
    SELECT 'Preventivo'  AS nombre, 1 AS resuelve_servicios, 2 AS fotos_minimas_cierre UNION ALL
    SELECT 'Correctivo',  0, 0 UNION ALL
    SELECT 'Reparación',  0, 0 UNION ALL
    SELECT 'Otro',        0, 0
) v
WHERE NOT EXISTS (SELECT 1 FROM `tipos_ot` t WHERE t.id_cuenta = <ID_CUENTA> AND t.nombre = v.nombre);

-- Sectores de taller (Thorkell)
INSERT INTO `ot_sectores` (`id_cuenta`, `nombre`, `usa_panos`, `orden`, `activo`)
SELECT <ID_CUENTA>, v.nombre, v.usa_panos, v.orden, 1
FROM (
    SELECT 'Lavadero'          AS nombre, 0 AS usa_panos, 10 AS orden UNION ALL
    SELECT 'Gomería',          0, 20 UNION ALL
    SELECT 'Mecánica',         0, 30 UNION ALL
    SELECT 'Electricidad',     0, 40 UNION ALL
    SELECT 'Chapa/Soldadura',  0, 50 UNION ALL
    SELECT 'Pintura',          1, 60
) v
WHERE NOT EXISTS (SELECT 1 FROM `ot_sectores` s WHERE s.id_cuenta = <ID_CUENTA> AND s.nombre = v.nombre);

-- Especialidades (Thorkell) — costo_hora en 0 hasta que Thorkell lo confirme
-- (pendiente, ver plan); se actualiza después desde la pantalla de configuración.
INSERT INTO `especialidades` (`id_cuenta`, `nombre`, `letra`, `costo_hora`, `activo`)
SELECT <ID_CUENTA>, v.nombre, v.letra, 0, 1
FROM (
    SELECT 'Mecánica'     AS nombre, 'M'  AS letra UNION ALL
    SELECT 'Electricidad', 'E'  UNION ALL
    SELECT 'Chapa',        'CH' UNION ALL
    SELECT 'Pintura',      'P'  UNION ALL
    SELECT 'Soldadura',    'S'  UNION ALL
    SELECT 'Otros',        'O'
) v
WHERE NOT EXISTS (SELECT 1 FROM `especialidades` e WHERE e.id_cuenta = <ID_CUENTA> AND e.nombre = v.nombre);
