-- ═══════════════════════════════════════════════════════════════════════
-- Migración: Artículos (API de integración con Sistema de Gestión externo)
-- Ejecutar en la base de datos de INTRA (MariaDB / MySQL).
-- ═══════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `articulos` (
    `id`           INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`    INT(11) NOT NULL,
    `cod_articulo` VARCHAR(14)  NOT NULL,
    `descripcion`  VARCHAR(200) NOT NULL,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_articulos_cuenta_codigo` (`cuenta_id`, `cod_articulo`),
    CONSTRAINT `fk_articulos_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
