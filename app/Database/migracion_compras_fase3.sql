-- ============================================================
-- Compras — Fase 3: Comparativo + Orden de Compra + Apropiación
-- Totalmente re-ejecutable (CREATE TABLE IF NOT EXISTS), no toca tablas
-- existentes.
-- ============================================================

CREATE TABLE IF NOT EXISTS `cotizaciones` (
    `id_cotizacion`          INT(11) NOT NULL AUTO_INCREMENT,
    `id_solicitud`           INT(11) NOT NULL,
    `id_proveedor`           INT(11) NOT NULL,
    `fecha`                  DATE NOT NULL,
    `plazo_entrega_dias`     INT(11) NULL DEFAULT NULL,
    `observaciones_calidad`  TEXT NULL DEFAULT NULL,
    `elegida`                TINYINT(1) NOT NULL DEFAULT 0,
    `adjunto`                VARCHAR(255) NULL DEFAULT NULL,
    `created_at`             DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_cotizacion`),
    KEY `idx_cot_solicitud` (`id_solicitud`),
    KEY `idx_cot_proveedor` (`id_proveedor`),
    CONSTRAINT `fk_cot_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes_pedido` (`id_solicitud`) ON DELETE CASCADE,
    CONSTRAINT `fk_cot_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores`         (`id_proveedor`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `cotizacion_items` (
    `id_cotizacion`     INT(11) NOT NULL,
    `id_solicitud_item` INT(11) NOT NULL,
    `precio_unitario`   DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (`id_cotizacion`, `id_solicitud_item`),
    CONSTRAINT `fk_coti_cotizacion` FOREIGN KEY (`id_cotizacion`)     REFERENCES `cotizaciones`     (`id_cotizacion`)     ON DELETE CASCADE,
    CONSTRAINT `fk_coti_spitem`     FOREIGN KEY (`id_solicitud_item`) REFERENCES `solicitud_items`  (`id_solicitud_item`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ordenes_compra` (
    `id_orden_compra`    INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`          INT(11) NOT NULL,
    `numero`             VARCHAR(20) NOT NULL,
    `fecha`              DATE NOT NULL,
    `id_proveedor`       INT(11) NOT NULL,
    `id_solicitud`       INT(11) NOT NULL,
    `id_cotizacion`      INT(11) NULL DEFAULT NULL,
    `id_centro_costo`    INT(11) NOT NULL,
    `id_almacen_entrega` INT(11) NOT NULL,
    `condicion_pago`     VARCHAR(50) NULL DEFAULT NULL,
    `estado`             ENUM('emitida','enviada','recibida_parcial','recibida_total','anulada') NOT NULL DEFAULT 'emitida',
    `motivo_anulacion`   VARCHAR(255) NULL DEFAULT NULL,
    `id_usuario`         INT(11) NOT NULL,
    `created_at`         DATETIME NULL DEFAULT NULL,
    `updated_at`         DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_orden_compra`),
    UNIQUE KEY `uq_oc_cuenta_numero` (`id_cuenta`, `numero`),
    KEY `idx_oc_proveedor` (`id_proveedor`),
    KEY `idx_oc_solicitud` (`id_solicitud`),
    KEY `idx_oc_centro` (`id_centro_costo`),
    KEY `idx_oc_almacen` (`id_almacen_entrega`),
    CONSTRAINT `fk_oc_cuenta`      FOREIGN KEY (`id_cuenta`)          REFERENCES `cuentas`          (`id_cuenta`),
    CONSTRAINT `fk_oc_proveedor`   FOREIGN KEY (`id_proveedor`)       REFERENCES `proveedores`      (`id_proveedor`)     ON DELETE RESTRICT,
    CONSTRAINT `fk_oc_solicitud`   FOREIGN KEY (`id_solicitud`)       REFERENCES `solicitudes_pedido` (`id_solicitud`)   ON DELETE RESTRICT,
    CONSTRAINT `fk_oc_cotizacion`  FOREIGN KEY (`id_cotizacion`)      REFERENCES `cotizaciones`     (`id_cotizacion`)    ON DELETE RESTRICT,
    CONSTRAINT `fk_oc_centro`      FOREIGN KEY (`id_centro_costo`)    REFERENCES `centros_costo`    (`id_centro_costo`)  ON DELETE RESTRICT,
    CONSTRAINT `fk_oc_almacen`     FOREIGN KEY (`id_almacen_entrega`) REFERENCES `stock_almacenes`  (`id_almacen`)       ON DELETE RESTRICT,
    CONSTRAINT `fk_oc_usuario`     FOREIGN KEY (`id_usuario`)         REFERENCES `usuarios`         (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `oc_items` (
    `id_oc_item`         INT(11) NOT NULL AUTO_INCREMENT,
    `id_orden_compra`    INT(11) NOT NULL,
    `id_solicitud_item`  INT(11) NOT NULL,
    `id_producto`        INT(11) NULL DEFAULT NULL,
    `descripcion`        VARCHAR(255) NULL DEFAULT NULL,
    `cantidad`           DECIMAL(12,4) NOT NULL,
    `precio_unitario`    DECIMAL(14,2) NOT NULL,
    `cantidad_recibida`  DECIMAL(12,4) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_oc_item`),
    KEY `idx_ocitem_oc` (`id_orden_compra`),
    KEY `idx_ocitem_spitem` (`id_solicitud_item`),
    KEY `idx_ocitem_producto` (`id_producto`),
    CONSTRAINT `fk_ocitem_oc`     FOREIGN KEY (`id_orden_compra`)   REFERENCES `ordenes_compra`  (`id_orden_compra`)   ON DELETE CASCADE,
    CONSTRAINT `fk_ocitem_spitem` FOREIGN KEY (`id_solicitud_item`) REFERENCES `solicitud_items` (`id_solicitud_item`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ocitem_producto` FOREIGN KEY (`id_producto`)     REFERENCES `stock_productos` (`id_producto`)       ON DELETE RESTRICT,
    CONSTRAINT `chk_ocitem_recibida` CHECK (`cantidad_recibida` <= `cantidad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `apropiacion_setup` (
    `id_setup`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`       INT(11) NOT NULL,
    `id_categoria`    INT(11) NULL DEFAULT NULL,
    `id_producto`     INT(11) NULL DEFAULT NULL,
    `id_centro_costo` INT(11) NOT NULL,
    `porcentaje`      DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (`id_setup`),
    KEY `idx_aps_categoria` (`id_categoria`),
    KEY `idx_aps_producto` (`id_producto`),
    KEY `idx_aps_centro` (`id_centro_costo`),
    CONSTRAINT `fk_aps_cuenta`    FOREIGN KEY (`id_cuenta`)       REFERENCES `cuentas`         (`id_cuenta`)       ON DELETE CASCADE,
    CONSTRAINT `fk_aps_categoria` FOREIGN KEY (`id_categoria`)    REFERENCES `stock_categorias` (`id_categoria`)   ON DELETE CASCADE,
    CONSTRAINT `fk_aps_producto`  FOREIGN KEY (`id_producto`)     REFERENCES `stock_productos`  (`id_producto`)    ON DELETE CASCADE,
    CONSTRAINT `fk_aps_centro`    FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo`    (`id_centro_costo`) ON DELETE RESTRICT,
    CONSTRAINT `chk_aps_uno` CHECK ((`id_categoria` IS NOT NULL) + (`id_producto` IS NOT NULL) = 1),
    CONSTRAINT `chk_aps_pct` CHECK (`porcentaje` > 0 AND `porcentaje` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `oc_item_apropiaciones` (
    `id_oc_item`      INT(11) NOT NULL,
    `id_centro_costo` INT(11) NOT NULL,
    `porcentaje`      DECIMAL(5,2) NOT NULL,
    `origen`          ENUM('articulo','categoria','solicitud','manual') NOT NULL,
    PRIMARY KEY (`id_oc_item`, `id_centro_costo`),
    CONSTRAINT `fk_ocap_item`   FOREIGN KEY (`id_oc_item`)      REFERENCES `oc_items`      (`id_oc_item`)      ON DELETE CASCADE,
    CONSTRAINT `fk_ocap_centro` FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo` (`id_centro_costo`) ON DELETE RESTRICT,
    CONSTRAINT `chk_ocap_pct` CHECK (`porcentaje` > 0 AND `porcentaje` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
