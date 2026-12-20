-- ============================================================
-- Novedades del personal y Disponibilidad de vehículos — Fase 1
-- Esquema + seeds. Las tablas nuevas son CREATE TABLE IF NOT EXISTS
-- (re-ejecutable). Los ALTER a tablas existentes NO son re-ejecutables
-- (se corren una sola vez), pero son aditivos: columnas nuevas nullable
-- o con DEFAULT, no tocan filas existentes, no requieren backup.
--
-- Esta misma base de código se despliega en 2 instancias (logística/
-- Avícola del Sur y Thorkell). Los seeds de abajo (tipos_novedad,
-- rosters) son específicos de Thorkell — correr la sección de seeds
-- SOLO en la instancia Thorkell, reemplazando <ID_CUENTA_PROPIA> por
-- el id_cuenta real de Thorkell ahí (SELECT id_cuenta, nombre_cuenta
-- FROM cuentas;). En logística, aplicar solo las tablas/ALTERs, sin
-- los INSERT de seeds.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Tablas nuevas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rosters` (
    `id_roster`      INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`      INT(11) NOT NULL,
    `codigo`         VARCHAR(20) NOT NULL,
    `descripcion`    VARCHAR(100) NULL DEFAULT NULL,
    `modo`           ENUM('ciclo','semanal') NOT NULL,
    `dias_trabajo`   TINYINT UNSIGNED NULL DEFAULT NULL,
    `dias_descanso`  TINYINT UNSIGNED NULL DEFAULT NULL,
    `inicio_ciclo`   DATE NULL DEFAULT NULL,
    `dias_semana`    CHAR(7) NULL DEFAULT NULL,
    `activo`         TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`     DATETIME NULL DEFAULT NULL,
    `updated_at`     DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_roster`),
    UNIQUE KEY `uq_roster` (`id_cuenta`, `codigo`),
    CONSTRAINT `fk_roster_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE,
    CONSTRAINT `chk_roster_modo` CHECK (
        (`modo` = 'ciclo'   AND `dias_trabajo` > 0 AND `dias_descanso` >= 0 AND `inicio_ciclo` IS NOT NULL AND `dias_semana` IS NULL) OR
        (`modo` = 'semanal' AND `dias_semana` REGEXP '^[01]{7}$' AND `dias_trabajo` IS NULL AND `dias_descanso` IS NULL AND `inicio_ciclo` IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tipos_novedad` (
    `id_tipo_novedad`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`              INT(11) NOT NULL,
    `codigo`                 VARCHAR(10) NOT NULL,
    `descripcion`            VARCHAR(100) NOT NULL,
    `letra`                  VARCHAR(2) NULL DEFAULT NULL,
    `color`                  CHAR(7) NOT NULL,
    `uso`                    ENUM('roster','guia','manual') NOT NULL,
    `afecta_disponibilidad`  TINYINT(1) NOT NULL DEFAULT 0,
    `informa_liquidacion`    TINYINT(1) NOT NULL DEFAULT 0,
    `orden`                  SMALLINT NOT NULL DEFAULT 0,
    `activo`                 TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`             DATETIME NULL DEFAULT NULL,
    `updated_at`             DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_tipo_novedad`),
    UNIQUE KEY `uq_tipo_nov` (`id_cuenta`, `codigo`),
    CONSTRAINT `fk_tn_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE,
    CONSTRAINT `chk_tn_color` CHECK (`color` REGEXP '^#[0-9A-Fa-f]{6}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `novedades` (
    `id_novedad`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`         INT(11) NOT NULL,
    `id_personal`       INT(11) NOT NULL,
    `id_tipo_novedad`   INT(11) NOT NULL,
    `fecha_desde`       DATE NOT NULL,
    `fecha_hasta`       DATE NOT NULL,
    `observaciones`     TEXT NULL DEFAULT NULL,
    `id_usuario_carga`  INT(11) NOT NULL,
    `created_at`        DATETIME NULL DEFAULT NULL,
    `updated_at`        DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_novedad`),
    KEY `ix_nov_rango` (`id_cuenta`, `fecha_desde`, `fecha_hasta`),
    KEY `ix_nov_persona` (`id_personal`, `fecha_desde`),
    CONSTRAINT `fk_nov_cuenta`   FOREIGN KEY (`id_cuenta`)        REFERENCES `cuentas`       (`id_cuenta`),
    CONSTRAINT `fk_nov_personal` FOREIGN KEY (`id_personal`)      REFERENCES `personal`      (`id_personal`) ON DELETE RESTRICT,
    CONSTRAINT `fk_nov_tipo`     FOREIGN KEY (`id_tipo_novedad`)  REFERENCES `tipos_novedad` (`id_tipo_novedad`) ON DELETE RESTRICT,
    CONSTRAINT `fk_nov_usuario`  FOREIGN KEY (`id_usuario_carga`) REFERENCES `usuarios`      (`id_usuario`),
    CONSTRAINT `chk_nov_fechas` CHECK (`fecha_hasta` >= `fecha_desde`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `novedad_archivos` (
    `idarchivo`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_novedad`       INT(11) NOT NULL,
    `nombre_original`  VARCHAR(255) NOT NULL,
    `nombre_archivo`   VARCHAR(255) NOT NULL,
    `tipo_mime`        VARCHAR(100) NOT NULL,
    `tamanio`          INT(11) NOT NULL DEFAULT 0,
    `created_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `idx_novarch_novedad` (`id_novedad`),
    CONSTRAINT `fk_novarch_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `novedades` (`id_novedad`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. ALTER a tablas existentes
-- ------------------------------------------------------------
ALTER TABLE `personal`
  ADD COLUMN `id_roster` INT(11) NULL DEFAULT NULL,
  ADD COLUMN `cct` VARCHAR(50) NULL DEFAULT NULL,
  ADD COLUMN `cargo` VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN `nacionalidad` VARCHAR(50) NULL DEFAULT NULL,
  ADD CONSTRAINT `fk_personal_roster` FOREIGN KEY (`id_roster`) REFERENCES `rosters` (`id_roster`) ON DELETE RESTRICT;

ALTER TABLE `equipos`
  ADD COLUMN `codigo_interno` VARCHAR(10) NULL DEFAULT NULL,
  ADD COLUMN `color` CHAR(7) NULL DEFAULT NULL,
  ADD UNIQUE KEY `uq_equipo_codint` (`id_cuenta`, `codigo_interno`);

ALTER TABLE `tipo_orden_servicio`
  ADD COLUMN `genera_guia` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE `ordenes_servicio`
  ADD COLUMN `nro_plan_viaje_subida` VARCHAR(50) NULL DEFAULT NULL,
  ADD COLUMN `nro_plan_viaje_bajada` VARCHAR(50) NULL DEFAULT NULL;

UPDATE `ordenes_servicio` SET `nro_plan_viaje_subida` = `nro_plan_viaje` WHERE `nro_plan_viaje` IS NOT NULL;
-- nro_plan_viaje NO se borra todavía (se deja hasta que no quede código que la use).

ALTER TABLE `ordenes_servicio_archivos`
  ADD COLUMN `etapa` ENUM('subida','bajada') NULL DEFAULT NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 3a. Seeds de los 5 tipos del SISTEMA (TU/DE/G/GC/FG) — se cargan solos,
--     para TODAS las cuentas existentes, cada vez que se corre este script.
--     No son datos de negocio de Thorkell: son los códigos que el motor de
--     cálculo (RosterCalculo/GrillaCalculoComun) espera literalmente para
--     poder pintar la grilla — sin ellos, cualquier cuenta que use Personal
--     con roster asignado muestra el código en texto plano en vez de color
--     (como pasó la primera vez, al cargarlos a mano desde el ABM con
--     códigos equivocados). El ABM de Tipos de Novedad no permite crearlos
--     —solo "manual"— así que van acá. Es re-ejecutable: el
--     "WHERE NOT EXISTS" evita duplicar si una cuenta ya los tiene (por
--     ejemplo, si se corre de nuevo después de una carga manual parcial).
-- ------------------------------------------------------------
INSERT INTO `tipos_novedad` (`id_cuenta`, `codigo`, `descripcion`, `letra`, `color`, `uso`, `afecta_disponibilidad`, `informa_liquidacion`, `orden`, `activo`)
SELECT c.`id_cuenta`, v.`codigo`, v.`descripcion`, v.`letra`, v.`color`, v.`uso`, 0, 0, v.`orden`, 1
FROM `cuentas` c
CROSS JOIN (
    SELECT 'TU' AS `codigo`, 'En turno'              AS `descripcion`, ''  AS `letra`, '#97C459' AS `color`, 'roster' AS `uso`, 10 AS `orden`
    UNION ALL SELECT 'DE', 'En descanso',            'D', '#85E0EB', 'roster', 20
    UNION ALL SELECT 'G',  'Guía realizada',         'G', '#D4537E', 'guia',   30
    UNION ALL SELECT 'GC', 'Guía en curso',          '',  '#D4537E', 'guia',   40
    UNION ALL SELECT 'FG', 'Finalización de guía',   '',  '#72243E', 'guia',   50
) v
WHERE NOT EXISTS (
    SELECT 1 FROM `tipos_novedad` tn WHERE tn.`id_cuenta` = c.`id_cuenta` AND tn.`codigo` = v.`codigo`
);

-- ------------------------------------------------------------
-- 3b. Seeds de tipos manuales y rosters — estos sí son datos de negocio de
--     Thorkell (su propia planilla de referencias y sus ciclos reales), no
--     se generalizan a otras cuentas. SOLO correr esta parte en la
--     instancia/cuenta de Thorkell. Reemplazar <ID_CUENTA_PROPIA> por el
--     id_cuenta real antes de correr.
-- ------------------------------------------------------------
-- INSERT INTO `rosters` (`id_cuenta`, `codigo`, `descripcion`, `modo`, `dias_trabajo`, `dias_descanso`, `inicio_ciclo`, `dias_semana`, `activo`) VALUES
-- (<ID_CUENTA_PROPIA>, '14x14 A', 'Ciclo 14x14 — turno A', 'ciclo', 14, 14, '<FECHA_INICIO_CICLO_A>', NULL, 1),
-- (<ID_CUENTA_PROPIA>, '14x14 B', 'Ciclo 14x14 — turno B', 'ciclo', 14, 14, '<FECHA_INICIO_CICLO_B>', NULL, 1),
-- (<ID_CUENTA_PROPIA>, '5x2',     '5 días de trabajo, 2 de descanso', 'semanal', NULL, NULL, NULL, '1111100', 1),
-- (<ID_CUENTA_PROPIA>, '6x1',     '6 días de trabajo, 1 de descanso', 'semanal', NULL, NULL, NULL, '1111110', 1);
--
-- <FECHA_INICIO_CICLO_A> / <FECHA_INICIO_CICLO_B>: confirmar con Thorkell (sección 10 del
-- documento, "abierto"). La B arranca 14 días después que la A.
