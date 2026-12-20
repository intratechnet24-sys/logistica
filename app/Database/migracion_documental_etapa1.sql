-- ============================================================
-- Gestión documental (Etapa 1) — Fase 1
-- (Thorkell — Documento funcional: Gestión documental (Etapa 1), 24/10/2026)
--
-- Migra `documentaciones`/`tipo_documentaciones` para soportar 3 titulares
-- (vehículo, personal, empresa) sin romper nada de lo que ya funciona para
-- vehículos. La tabla `empresas` se crea acá (adelantada del lote de "tablas
-- nuevas" de una fase posterior) porque la FK de documentaciones.id_empresa
-- la necesita desde el principio.
--
-- IMPORTANTE: correr un backup de la base ANTES de este script en producción.
-- Pensado para correr UNA SOLA VEZ. No es idempotente (usa ALTER TABLE, no
-- CREATE TABLE IF NOT EXISTS para las tablas existentes).
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Tabla nueva: empresas (adelantada)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `empresas` (
    `id_empresa`   INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`    INT(11) NOT NULL,
    `razon_social` VARCHAR(150) NOT NULL,
    `cuit`         VARCHAR(13) NOT NULL,
    `activo`       TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_empresa`),
    UNIQUE KEY `uq_empresa_cuit` (`id_cuenta`, `cuit`),
    KEY `idx_empresa_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_empresa_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 2. tipo_documentaciones: titular, vencimiento, preaviso, por cuenta
-- ------------------------------------------------------------
ALTER TABLE `tipo_documentaciones`
  ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL AFTER `idtipodocumentacion`,
  ADD COLUMN `titular_tipo` ENUM('vehiculo','personal','empresa') NOT NULL DEFAULT 'vehiculo',
  ADD COLUMN `maneja_vencimiento` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN `vigencia_meses` INT(11) NULL DEFAULT NULL,
  ADD COLUMN `dias_preaviso` INT(11) NOT NULL DEFAULT 10,
  ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1,
  ADD CONSTRAINT `fk_tipodoc_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`);

ALTER TABLE `tipo_documentaciones`
  DROP INDEX `uq_tipo_doc_codigo`,
  ADD UNIQUE KEY `uq_tipo_doc_codigo` (`id_cuenta`, `codigo`);

-- ------------------------------------------------------------
-- 3. documentaciones: FK de titular + integridad + historial + rename de estado
-- ------------------------------------------------------------

-- 3.1 Nuevas FK de titular (empresas ya existe por el paso 1)
ALTER TABLE `documentaciones`
  ADD COLUMN `id_personal` INT(11) NULL DEFAULT NULL AFTER `id_equipo`,
  ADD COLUMN `id_empresa`  INT(11) NULL DEFAULT NULL AFTER `id_personal`,
  ADD CONSTRAINT `fk_doc_personal` FOREIGN KEY (`id_personal`) REFERENCES `personal` (`id_personal`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_doc_empresa`  FOREIGN KEY (`id_empresa`)  REFERENCES `empresas` (`id_empresa`)  ON DELETE RESTRICT;

-- 3.2 id_equipo pasa a opcional; la FK existente (fk_doc_equipo, ON DELETE
--     CASCADE) se recrea en RESTRICT. Equipos::eliminar() ya hace baja
--     lógica (estado=0), nunca DELETE físico, así que esto no cambia nada
--     en el comportamiento real de la app.
ALTER TABLE `documentaciones` DROP FOREIGN KEY `fk_doc_equipo`;
ALTER TABLE `documentaciones` MODIFY `id_equipo` INT(11) NULL DEFAULT NULL;
ALTER TABLE `documentaciones`
  ADD CONSTRAINT `fk_doc_equipo` FOREIGN KEY (`id_equipo`) REFERENCES `equipos` (`id_equipo`) ON DELETE RESTRICT;

-- 3.3 Un solo titular (CHECK) + columna generada con el tipo de titular
ALTER TABLE `documentaciones`
  ADD CONSTRAINT `chk_un_titular` CHECK (
    (`id_equipo` IS NOT NULL) + (`id_personal` IS NOT NULL) + (`id_empresa` IS NOT NULL) = 1
  ),
  ADD COLUMN `titular_tipo` VARCHAR(10) AS (
    CASE WHEN `id_equipo`   IS NOT NULL THEN 'vehiculo'
         WHEN `id_personal` IS NOT NULL THEN 'personal'
         ELSE 'empresa' END
  ) STORED,
  ADD INDEX `idx_doc_titular` (`titular_tipo`, `id_equipo`, `id_personal`, `id_empresa`);

-- 3.4 Historial y auditoría
ALTER TABLE `documentaciones`
  ADD COLUMN `es_actual` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN `reemplaza_a` INT(11) NULL DEFAULT NULL,
  ADD COLUMN `id_usuario_carga` INT(11) NULL DEFAULT NULL,
  ADD COLUMN `updated_at` DATETIME NULL DEFAULT NULL,
  ADD CONSTRAINT `fk_doc_reemplaza` FOREIGN KEY (`reemplaza_a`) REFERENCES `documentaciones` (`iddocumentacion`);

-- 3.5 Estado: 'critico' -> 'por_vencer' (el ENUM real de partida es
--     ENUM('vigente','critico','vencido','deshabilitado'))
ALTER TABLE `documentaciones` MODIFY `estado` ENUM('vigente','critico','por_vencer','vencido','deshabilitado') DEFAULT 'vigente';
UPDATE `documentaciones` SET `estado` = 'por_vencer' WHERE `estado` = 'critico';
ALTER TABLE `documentaciones` MODIFY `estado` ENUM('vigente','por_vencer','vencido','deshabilitado') DEFAULT 'vigente';

-- ------------------------------------------------------------
-- 4. Vista para otros sistemas
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW `v_documentaciones_titular` AS
SELECT d.*,
       COALESCE(d.id_equipo, d.id_personal, d.id_empresa) AS titular_id,
       CASE d.titular_tipo
         WHEN 'vehiculo' THEN CONCAT(e.codigo, ' · ', e.dominio)
         WHEN 'personal' THEN CONCAT(p.apellido, ', ', p.nombre)
         ELSE em.razon_social END AS titular_nombre
FROM `documentaciones` d
LEFT JOIN `equipos`  e  ON e.id_equipo   = d.id_equipo
LEFT JOIN `personal` p  ON p.id_personal = d.id_personal
LEFT JOIN `empresas` em ON em.id_empresa = d.id_empresa;

SET FOREIGN_KEY_CHECKS = 1;
