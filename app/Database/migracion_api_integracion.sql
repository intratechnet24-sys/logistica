-- ═══════════════════════════════════════════════════════════════════════
-- Migración: API de integración con Sistema de Gestión externo
-- Ejecutar en la base de datos de INTRA (MariaDB / MySQL).
-- No modifica `clientes` (ya tiene cod_cliente cargado y en uso).
-- ═══════════════════════════════════════════════════════════════════════

-- ───────────────────────────────────────────────────────────────────────
-- GVA12 — Encabezado de comprobante
-- ───────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `GVA12` (
    `Id_gva12`   INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`  INT(11) NOT NULL,
    `Cod_client` VARCHAR(30)  NOT NULL,
    `Fecha`      DATE         NOT NULL,
    `N_comp`     VARCHAR(15)  NOT NULL,
    `T_comp`     VARCHAR(3)   NOT NULL,
    `Filler`     VARCHAR(200) NULL DEFAULT NULL,
    `created_at` DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`Id_gva12`),
    UNIQUE KEY `uq_gva12_cuenta_comp` (`cuenta_id`, `N_comp`, `T_comp`),
    KEY `idx_gva12_cod_client` (`Cod_client`),
    KEY `idx_gva12_fecha` (`Fecha`),
    CONSTRAINT `fk_gva12_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────────────
-- GVA53 — Detalle / líneas del comprobante
-- ───────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `GVA53` (
    `ID_gva53`   INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`  INT(11) NOT NULL,
    `N_comp`     VARCHAR(15)  NOT NULL,
    `T_comp`     VARCHAR(3)   NOT NULL,
    `cod_articu` VARCHAR(14)  NOT NULL,
    `cantidad`   FLOAT        NOT NULL,
    `Precio`     FLOAT        NOT NULL,
    `Filler`     VARCHAR(200) NULL DEFAULT NULL,
    PRIMARY KEY (`ID_gva53`),
    KEY `idx_gva53_comp` (`cuenta_id`, `N_comp`, `T_comp`),
    CONSTRAINT `fk_gva53_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
