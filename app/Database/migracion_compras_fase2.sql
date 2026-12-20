-- ============================================================
-- Compras — Fase 2: Solicitud de pedido + Bandeja de aprobación
-- Totalmente re-ejecutable (CREATE TABLE IF NOT EXISTS), no toca tablas
-- existentes — no requiere backup previo ni id_cuenta a completar.
-- ============================================================

CREATE TABLE IF NOT EXISTS `solicitudes_pedido` (
    `id_solicitud`            INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`               INT(11) NOT NULL,
    `numero`                  VARCHAR(20) NOT NULL,
    `fecha`                   DATE NOT NULL,
    `id_usuario_solicitante`  INT(11) NOT NULL,
    `id_centro_costo`         INT(11) NOT NULL,
    `motivo`                  TEXT NOT NULL,
    `estado`                  ENUM('borrador','pendiente','aprobada','rechazada','en_compra','cumplida') NOT NULL DEFAULT 'borrador',
    `id_usuario_aprobador`    INT(11) NULL DEFAULT NULL,
    `fecha_aprobacion`        DATETIME NULL DEFAULT NULL,
    `motivo_rechazo`          VARCHAR(255) NULL DEFAULT NULL,
    `created_at`              DATETIME NULL DEFAULT NULL,
    `updated_at`              DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_solicitud`),
    UNIQUE KEY `uq_sp_cuenta_numero` (`id_cuenta`, `numero`),
    KEY `idx_sp_centro` (`id_centro_costo`),
    KEY `idx_sp_solicitante` (`id_usuario_solicitante`),
    KEY `idx_sp_aprobador` (`id_usuario_aprobador`),
    CONSTRAINT `fk_sp_cuenta`      FOREIGN KEY (`id_cuenta`)              REFERENCES `cuentas`       (`id_cuenta`),
    CONSTRAINT `fk_sp_centro`      FOREIGN KEY (`id_centro_costo`)        REFERENCES `centros_costo` (`id_centro_costo`) ON DELETE RESTRICT,
    CONSTRAINT `fk_sp_solicitante` FOREIGN KEY (`id_usuario_solicitante`) REFERENCES `usuarios`      (`id_usuario`),
    CONSTRAINT `fk_sp_aprobador`   FOREIGN KEY (`id_usuario_aprobador`)   REFERENCES `usuarios`      (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `solicitud_items` (
    `id_solicitud_item` INT(11) NOT NULL AUTO_INCREMENT,
    `id_solicitud`       INT(11) NOT NULL,
    `id_producto`        INT(11) NULL DEFAULT NULL,
    `descripcion`        VARCHAR(255) NULL DEFAULT NULL,
    `cantidad`           DECIMAL(12,4) NOT NULL,
    `unidad`             VARCHAR(20) NULL DEFAULT NULL,
    PRIMARY KEY (`id_solicitud_item`),
    KEY `idx_spi_solicitud` (`id_solicitud`),
    KEY `idx_spi_producto`  (`id_producto`),
    CONSTRAINT `fk_spitem_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes_pedido` (`id_solicitud`) ON DELETE CASCADE,
    CONSTRAINT `fk_spitem_producto`  FOREIGN KEY (`id_producto`)  REFERENCES `stock_productos`     (`id_producto`)  ON DELETE RESTRICT,
    CONSTRAINT `chk_spitem_item` CHECK (`id_producto` IS NOT NULL OR `descripcion` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
