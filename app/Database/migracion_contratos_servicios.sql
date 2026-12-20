-- ============================================================
-- Contratos, Órdenes de Servicio, Tipos de Orden de Servicio y Personal
-- (Thorkell — Documento funcional: Contratos y Servicios, 21/10/2026)
--
-- Nota de nombres: el documento original proponía `servicios`/`tipo_servicios`,
-- pero esos nombres ya existen en el sistema para el módulo de mantenimiento
-- vehicular (cambio de aceite, cubiertas, etc., atado a equipos). Para no
-- chocar, este módulo usa `ordenes_servicio` / `tipo_orden_servicio`.
--
-- Nombres reales verificados contra el esquema (difieren del documento):
--   clientes.id (no id_cliente), clientes.cuenta_id (no id_cuenta).
--
-- Seguro de re-ejecutar: usa CREATE TABLE IF NOT EXISTS.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `tipo_orden_servicio` (
    `id_tipo_orden_servicio` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`              INT(11) NOT NULL,
    `codigo`                 VARCHAR(20)  NOT NULL,
    `denominacion`           VARCHAR(100) NOT NULL,
    `descripcion`            TEXT NULL DEFAULT NULL,
    `activo`                 TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`             DATETIME NULL DEFAULT NULL,
    `updated_at`             DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_tipo_orden_servicio`),
    UNIQUE KEY `uq_tos_cuenta_codigo` (`id_cuenta`, `codigo`),
    KEY `idx_tos_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_tos_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `personal` (
    `id_personal` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`   INT(11) NOT NULL,
    `apellido`    VARCHAR(80)  NOT NULL,
    `nombre`      VARCHAR(80)  NOT NULL,
    `dni`         VARCHAR(15)  NOT NULL,
    `cuil`        VARCHAR(13)  NULL DEFAULT NULL,
    `telefono`    VARCHAR(30)  NULL DEFAULT NULL,
    `email`       VARCHAR(150) NULL DEFAULT NULL,
    `es_chofer`   TINYINT(1) NOT NULL DEFAULT 0,
    `id_usuario`  INT(11) NULL DEFAULT NULL,
    `activo`      TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NULL DEFAULT NULL,
    `updated_at`  DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_personal`),
    UNIQUE KEY `uq_personal_cuenta_dni`     (`id_cuenta`, `dni`),
    UNIQUE KEY `uq_personal_cuenta_usuario` (`id_cuenta`, `id_usuario`),
    KEY `idx_personal_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_personal_cuenta`  FOREIGN KEY (`id_cuenta`)  REFERENCES `cuentas`  (`id_cuenta`)  ON DELETE CASCADE,
    CONSTRAINT `fk_personal_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `contratos` (
    `id_contrato`           INT(11) NOT NULL AUTO_INCREMENT,
    `id_cliente`            INT(11) NOT NULL,
    `denominacion`          VARCHAR(150) NOT NULL,
    `fecha_desde`           DATE NOT NULL,
    `fecha_hasta`           DATE NOT NULL,
    `dias_aviso`            INT(11) NOT NULL DEFAULT 15,
    `descripcion`           TEXT NULL DEFAULT NULL,
    `email_alerta_enviado`  DATE NULL DEFAULT NULL,
    `email_vencido_enviado` DATE NULL DEFAULT NULL,
    `created_at`            DATETIME NULL DEFAULT NULL,
    `updated_at`            DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_contrato`),
    KEY `idx_contrato_cliente` (`id_cliente`),
    CONSTRAINT `fk_contrato_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `contrato_archivos` (
    `idarchivo`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_contrato`      INT(11) NOT NULL,
    `nombre_original`  VARCHAR(255) NOT NULL,
    `nombre_archivo`   VARCHAR(255) NOT NULL,
    `tipo_mime`        VARCHAR(100) NOT NULL,
    `tamanio`          INT(11) NOT NULL DEFAULT 0,
    `created_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `idx_contratoarch_contrato` (`id_contrato`),
    CONSTRAINT `fk_contratoarch_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ordenes_servicio` (
    `id_orden_servicio`      INT(11) NOT NULL AUTO_INCREMENT,
    `id_contrato`            INT(11) NOT NULL,
    `id_tipo_orden_servicio` INT(11) NOT NULL,
    `observaciones`          TEXT NULL DEFAULT NULL,
    `fecha_inicio_prevista`  DATE NOT NULL,
    `fecha_fin_prevista`     DATE NOT NULL,
    `fecha_fin_real`         DATE NULL DEFAULT NULL,
    `id_chofer`              INT(11) NOT NULL,
    `id_equipo`              INT(11) NOT NULL,
    `nro_plan_viaje`         VARCHAR(50) NULL DEFAULT NULL,
    `estado`                 ENUM('pendiente','en_ejecucion','finalizada','anulada') NOT NULL DEFAULT 'pendiente',
    `motivo_anulacion`       VARCHAR(255) NULL DEFAULT NULL,
    `nro_factura`            VARCHAR(50) NULL DEFAULT NULL,
    `created_at`             DATETIME NULL DEFAULT NULL,
    `updated_at`             DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_orden_servicio`),
    KEY `idx_os_contrato` (`id_contrato`),
    KEY `idx_os_tipo`     (`id_tipo_orden_servicio`),
    KEY `idx_os_chofer`   (`id_chofer`),
    KEY `idx_os_equipo`   (`id_equipo`),
    KEY `idx_os_estado`   (`estado`),
    CONSTRAINT `fk_os_contrato` FOREIGN KEY (`id_contrato`)            REFERENCES `contratos`            (`id_contrato`)           ON DELETE CASCADE,
    CONSTRAINT `fk_os_tipo`     FOREIGN KEY (`id_tipo_orden_servicio`) REFERENCES `tipo_orden_servicio`  (`id_tipo_orden_servicio`),
    CONSTRAINT `fk_os_chofer`   FOREIGN KEY (`id_chofer`)              REFERENCES `personal`             (`id_personal`),
    CONSTRAINT `fk_os_equipo`   FOREIGN KEY (`id_equipo`)              REFERENCES `equipos`              (`id_equipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ordenes_servicio_archivos` (
    `idarchivo`          INT(11) NOT NULL AUTO_INCREMENT,
    `id_orden_servicio`  INT(11) NOT NULL,
    `nombre_original`    VARCHAR(255) NOT NULL,
    `nombre_archivo`     VARCHAR(255) NOT NULL,
    `tipo_mime`          VARCHAR(100) NOT NULL,
    `tamanio`            INT(11) NOT NULL DEFAULT 0,
    `created_at`         DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `idx_osarch_os` (`id_orden_servicio`),
    CONSTRAINT `fk_osarch_os` FOREIGN KEY (`id_orden_servicio`) REFERENCES `ordenes_servicio` (`id_orden_servicio`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
