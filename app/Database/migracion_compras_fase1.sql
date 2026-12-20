-- ============================================================
-- Compras — Fase 1 (dentro de Stock / Almacenes)
-- Aísla `proveedores` por cuenta + centros de costo + compras_roles +
-- proveedor_rubros/condición de pago + 4º titular "proveedor" en la
-- gestión documental (Etapa 1) para el legajo de proveedor.
--
-- Re-ejecutable: usa CREATE TABLE IF NOT EXISTS para las tablas nuevas.
-- Los ALTER de `proveedores` y `documentaciones` NO son re-ejecutables
-- (se corren una sola vez). Esta misma base de código se despliega en 2
-- instancias separadas, cada una con su propia base de datos (Thorkell y
-- Avícola del Sur) — este script se corre una vez EN CADA UNA, con su
-- propio id_cuenta. Antes de aplicar en cada instancia:
--   1) Backup (exportado por el usuario desde phpMyAdmin/cPanel).
--   2) SELECT id_cuenta, nombre_cuenta FROM cuentas;
--      Reemplazar <ID_CUENTA_PROPIA> más abajo por el id_cuenta real de
--      ESA instancia antes de correr (ninguna de las dos tiene todavía
--      proveedores reales cargados, solo de prueba — no hay reparto de
--      datos reales en juego, cualquier proveedor de prueba existente
--      queda asignado a ese id_cuenta).
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Aislar `proveedores` por cuenta
-- ------------------------------------------------------------
ALTER TABLE `proveedores`
  ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL AFTER `id_proveedor`;

UPDATE `proveedores` SET `id_cuenta` = <ID_CUENTA_PROPIA> WHERE `id_cuenta` IS NULL;

ALTER TABLE `proveedores` MODIFY `id_cuenta` INT(11) NOT NULL;

ALTER TABLE `proveedores`
  ADD COLUMN `condicion_pago` VARCHAR(50) NULL DEFAULT NULL,
  ADD KEY `idx_proveedor_cuenta` (`id_cuenta`),
  ADD CONSTRAINT `fk_proveedor_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`);

-- ------------------------------------------------------------
-- 2. Centros de costo (criterio Tango: 2 niveles, mismo código y tipo
--    de auxiliar) y roles de compras por usuario
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `centros_costo` (
    `id_centro_costo` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`        INT(11) NOT NULL,
    `tipo_auxiliar`    VARCHAR(10) NOT NULL,
    `codigo`           VARCHAR(20) NOT NULL,
    `nombre`           VARCHAR(100) NOT NULL,
    `id_centro_padre`  INT(11) NULL DEFAULT NULL,
    `id_contrato`      INT(11) NULL DEFAULT NULL,
    `activo`           TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`       DATETIME NULL DEFAULT NULL,
    `updated_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_centro_costo`),
    UNIQUE KEY `uq_cc` (`id_cuenta`, `tipo_auxiliar`, `codigo`),
    KEY `idx_cc_padre` (`id_centro_padre`),
    KEY `idx_cc_contrato` (`id_contrato`),
    CONSTRAINT `fk_cc_cuenta`   FOREIGN KEY (`id_cuenta`)       REFERENCES `cuentas`       (`id_cuenta`),
    CONSTRAINT `fk_cc_padre`    FOREIGN KEY (`id_centro_padre`) REFERENCES `centros_costo` (`id_centro_costo`) ON DELETE RESTRICT,
    CONSTRAINT `fk_cc_contrato` FOREIGN KEY (`id_contrato`)     REFERENCES `contratos`     (`id_contrato`)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `compras_roles` (
    `id_cuenta`  INT(11) NOT NULL,
    `id_usuario` INT(11) NOT NULL,
    `rol`        ENUM('solicitante','aprobador','compras') NOT NULL,
    PRIMARY KEY (`id_cuenta`, `id_usuario`, `rol`),
    CONSTRAINT `fk_comprol_cuenta`  FOREIGN KEY (`id_cuenta`)  REFERENCES `cuentas`  (`id_cuenta`)  ON DELETE CASCADE,
    CONSTRAINT `fk_comprol_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. Rubros de proveedor (rubro = stock_categorias)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `proveedor_rubros` (
    `id_proveedor` INT(11) NOT NULL,
    `id_categoria` INT(11) NOT NULL,
    PRIMARY KEY (`id_proveedor`, `id_categoria`),
    CONSTRAINT `fk_provrubro_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores`      (`id_proveedor`) ON DELETE CASCADE,
    CONSTRAINT `fk_provrubro_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `stock_categorias`  (`id_categoria`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. 4º titular en gestión documental: proveedor (regla 17 — legajo
--    de proveedor vía la misma gestión documental de Etapa 1)
-- ------------------------------------------------------------
ALTER TABLE `documentaciones` DROP INDEX `idx_doc_titular`;

ALTER TABLE `documentaciones`
  ADD COLUMN `id_proveedor` INT(11) NULL DEFAULT NULL AFTER `id_empresa`,
  ADD CONSTRAINT `fk_doc_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON DELETE RESTRICT;

ALTER TABLE `documentaciones` DROP CONSTRAINT `chk_un_titular`;
ALTER TABLE `documentaciones` DROP COLUMN `titular_tipo`;

ALTER TABLE `documentaciones`
  ADD CONSTRAINT `chk_un_titular` CHECK (
    (`id_equipo` IS NOT NULL) + (`id_personal` IS NOT NULL) + (`id_empresa` IS NOT NULL) + (`id_proveedor` IS NOT NULL) = 1
  ),
  ADD COLUMN `titular_tipo` VARCHAR(10) AS (
    CASE WHEN `id_equipo`   IS NOT NULL THEN 'vehiculo'
         WHEN `id_personal` IS NOT NULL THEN 'personal'
         WHEN `id_empresa`  IS NOT NULL THEN 'empresa'
         ELSE 'proveedor' END
  ) STORED,
  ADD INDEX `idx_doc_titular` (`titular_tipo`, `id_equipo`, `id_personal`, `id_empresa`, `id_proveedor`);

ALTER TABLE `tipo_documentaciones`
  MODIFY `titular_tipo` ENUM('vehiculo','personal','empresa','proveedor') NOT NULL DEFAULT 'vehiculo';

CREATE OR REPLACE VIEW `v_documentaciones_titular` AS
SELECT d.*,
       COALESCE(d.id_equipo, d.id_personal, d.id_empresa, d.id_proveedor) AS titular_id,
       CASE d.titular_tipo
         WHEN 'vehiculo'  THEN CONCAT(e.codigo, ' · ', e.dominio)
         WHEN 'personal'  THEN CONCAT(p.apellido, ', ', p.nombre)
         WHEN 'proveedor' THEN pr.razon_social
         ELSE em.razon_social END AS titular_nombre
FROM `documentaciones` d
LEFT JOIN `equipos`     e  ON e.id_equipo     = d.id_equipo
LEFT JOIN `personal`    p  ON p.id_personal   = d.id_personal
LEFT JOIN `empresas`    em ON em.id_empresa   = d.id_empresa
LEFT JOIN `proveedores` pr ON pr.id_proveedor = d.id_proveedor;

SET FOREIGN_KEY_CHECKS = 1;
