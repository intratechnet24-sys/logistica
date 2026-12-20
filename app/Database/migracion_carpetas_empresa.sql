-- ============================================================
-- Carpetas de Empresa — estructura tipo Drive (hasta 3 niveles)
-- CREATE TABLE IF NOT EXISTS + ALTERs idempotentes (re-ejecutable,
-- también sobre una instancia donde ya se corrió la versión anterior
-- de este mismo script). No altera ninguna otra tabla, no requiere backup.
-- ============================================================

CREATE TABLE IF NOT EXISTS `carpetas_empresa` (
    `id_carpeta`         INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`          INT(11) NOT NULL,
    `id_empresa`         INT(11) NOT NULL,
    `id_carpeta_padre`   INT(11) NULL DEFAULT NULL,
    `nombre`             VARCHAR(100) NOT NULL,
    `profundidad`        TINYINT NOT NULL DEFAULT 1,
    `id_usuario_creador` INT(11) NULL DEFAULT NULL,
    `created_at`         DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_carpeta`),
    KEY `ix_ce_padre` (`id_carpeta_padre`),
    KEY `ix_ce_empresa` (`id_empresa`),
    CONSTRAINT `fk_ce_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id_empresa`) ON DELETE CASCADE,
    CONSTRAINT `fk_ce_padre`   FOREIGN KEY (`id_carpeta_padre`) REFERENCES `carpetas_empresa` (`id_carpeta`) ON DELETE CASCADE,
    CONSTRAINT `chk_ce_profundidad` CHECK (`profundidad` BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- `id_carpeta` NULL = archivo "suelto" en la raíz de la empresa (sin
-- carpeta), igual que un archivo en la raíz de Google Drive. `id_cuenta` e
-- `id_empresa` quedan siempre en la fila (no solo quienes tienen carpeta),
-- así el chequeo IDOR no depende de un JOIN.
CREATE TABLE IF NOT EXISTS `carpeta_empresa_archivos` (
    `idarchivo`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`         INT(11) NOT NULL,
    `id_empresa`        INT(11) NOT NULL,
    `id_carpeta`        INT(11) NULL DEFAULT NULL,
    `nombre_original`   VARCHAR(255) NOT NULL,
    `nombre_archivo`    VARCHAR(255) NOT NULL,
    `tipo_mime`         VARCHAR(100) NOT NULL,
    `tamanio`           INT(11) NOT NULL DEFAULT 0,
    `created_at`        DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `ix_cea_carpeta` (`id_carpeta`),
    KEY `ix_cea_empresa` (`id_empresa`),
    CONSTRAINT `fk_cea_carpeta` FOREIGN KEY (`id_carpeta`) REFERENCES `carpetas_empresa` (`id_carpeta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Si esta instancia ya había corrido la versión anterior del script
-- (tabla `carpeta_empresa_archivos` sin `id_cuenta`/`id_empresa` y con
-- `id_carpeta` obligatorio), este bloque la actualiza sin perder datos.
-- Sobre una instancia nueva (recién creada arriba, ya con estas columnas)
-- cada paso no hace nada. Re-ejecutable las veces que haga falta.
--
-- No usa "ADD COLUMN IF NOT EXISTS" / "ADD INDEX IF NOT EXISTS" porque esa
-- sintaxis no la soportan todas las versiones de MySQL/MariaDB (algunos
-- hostings la rechazan con error de sintaxis). En su lugar, un procedimiento
-- descartable atrapa el error nativo "ya existe" (1060/1061) y sigue de largo.
-- ------------------------------------------------------------

DELIMITER $$
DROP PROCEDURE IF EXISTS `_mig_carpetas_empresa_upgrade`$$
CREATE PROCEDURE `_mig_carpetas_empresa_upgrade`()
BEGIN
    DECLARE CONTINUE HANDLER FOR 1060 BEGIN END; -- Duplicate column name
    DECLARE CONTINUE HANDLER FOR 1061 BEGIN END; -- Duplicate key name

    ALTER TABLE `carpeta_empresa_archivos` ADD COLUMN `id_cuenta`  INT(11) NULL DEFAULT NULL AFTER `idarchivo`;
    ALTER TABLE `carpeta_empresa_archivos` ADD COLUMN `id_empresa` INT(11) NULL DEFAULT NULL AFTER `id_cuenta`;
    ALTER TABLE `carpeta_empresa_archivos` ADD INDEX `ix_cea_empresa` (`id_empresa`);
END$$
DELIMITER ;

CALL `_mig_carpetas_empresa_upgrade`();
DROP PROCEDURE IF EXISTS `_mig_carpetas_empresa_upgrade`;

ALTER TABLE `carpeta_empresa_archivos`
    MODIFY COLUMN `id_carpeta` INT(11) NULL DEFAULT NULL;

UPDATE `carpeta_empresa_archivos` a
    JOIN `carpetas_empresa` c ON c.id_carpeta = a.id_carpeta
    SET a.id_cuenta = c.id_cuenta, a.id_empresa = c.id_empresa
    WHERE a.id_cuenta IS NULL;

ALTER TABLE `carpeta_empresa_archivos`
    MODIFY COLUMN `id_cuenta`  INT(11) NOT NULL,
    MODIFY COLUMN `id_empresa` INT(11) NOT NULL;
