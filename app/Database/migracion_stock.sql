-- ============================================================
-- Módulo de Stock / Inventario
-- Portado desde el proyecto Optimus (C:\xampp1\htdocs\optimus),
-- adaptado al esquema multi-tenant de Acces (id_cuenta en cada
-- tabla) y vinculado a la tabla `proveedores` ya existente.
--
-- Seguro de re-ejecutar: usa CREATE TABLE IF NOT EXISTS.
-- Correr este script manualmente contra la base de datos.
-- ============================================================

CREATE TABLE IF NOT EXISTS `stock_categorias` (
    `id_categoria` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`    INT(11) NULL DEFAULT NULL,
    `nombre`       VARCHAR(100) NOT NULL,
    `descripcion`  TEXT NULL DEFAULT NULL,
    `estado`       TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_categoria`),
    KEY `idx_stockcat_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_stockcat_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_almacenes` (
    `id_almacen`  INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`   INT(11) NULL DEFAULT NULL,
    `codigo`      VARCHAR(20)  NOT NULL,
    `nombre`      VARCHAR(100) NOT NULL,
    `descripcion` TEXT NULL DEFAULT NULL,
    `estado`      TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_almacen`),
    KEY `idx_stockalm_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_stockalm_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_productos` (
    `id_producto`    INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`      INT(11) NULL DEFAULT NULL,
    `codigo`         VARCHAR(50)  NOT NULL,
    `codigo_barras`  VARCHAR(50)  NULL DEFAULT NULL,
    `nombre`         VARCHAR(150) NOT NULL,
    `descripcion`    TEXT NULL DEFAULT NULL,
    `id_categoria`   INT(11) NULL DEFAULT NULL,
    `unidad_medida`  VARCHAR(20) NOT NULL DEFAULT 'unidad',
    `precio_costo`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `precio_venta`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `stock_minimo`   DECIMAL(12,4) NOT NULL DEFAULT 0,
    `stock_maximo`   DECIMAL(12,4) NULL DEFAULT NULL,
    `imagen`         VARCHAR(255) NULL DEFAULT NULL,
    `estado`         TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_producto`),
    UNIQUE KEY `uq_stockprod_cuenta_codigo` (`id_cuenta`, `codigo`),
    KEY `idx_stockprod_categoria` (`id_categoria`),
    KEY `idx_stockprod_barras`    (`codigo_barras`),
    CONSTRAINT `fk_stockprod_cuenta`    FOREIGN KEY (`id_cuenta`)    REFERENCES `cuentas`          (`id_cuenta`)    ON DELETE SET NULL,
    CONSTRAINT `fk_stockprod_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `stock_categorias` (`id_categoria`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_inventario` (
    `id_inventario` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`     INT(11) NULL DEFAULT NULL,
    `id_producto`   INT(11) NOT NULL,
    `id_almacen`    INT(11) NOT NULL,
    `cantidad`      DECIMAL(12,4) NOT NULL DEFAULT 0,
    `updated_at`    DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_inventario`),
    UNIQUE KEY `uq_stockinv_producto_almacen` (`id_producto`, `id_almacen`),
    KEY `idx_stockinv_cuenta`  (`id_cuenta`),
    KEY `idx_stockinv_almacen` (`id_almacen`),
    CONSTRAINT `fk_stockinv_cuenta`   FOREIGN KEY (`id_cuenta`)   REFERENCES `cuentas`          (`id_cuenta`)   ON DELETE SET NULL,
    CONSTRAINT `fk_stockinv_producto` FOREIGN KEY (`id_producto`) REFERENCES `stock_productos`  (`id_producto`) ON DELETE CASCADE,
    CONSTRAINT `fk_stockinv_almacen`  FOREIGN KEY (`id_almacen`)  REFERENCES `stock_almacenes`   (`id_almacen`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_movimientos` (
    `id_movimiento`      INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`          INT(11) NULL DEFAULT NULL,
    `tipo`                ENUM('entrada','salida','transferencia','ajuste') NOT NULL,
    `numero`              VARCHAR(20) NOT NULL,
    `fecha`               DATE NOT NULL,
    `id_almacen_origen`   INT(11) NULL DEFAULT NULL,
    `id_almacen_destino`  INT(11) NULL DEFAULT NULL,
    `id_proveedor`        INT(11) NULL DEFAULT NULL,
    `cliente_referencia`  VARCHAR(150) NULL DEFAULT NULL,
    `referencia_externa`  VARCHAR(100) NULL DEFAULT NULL,
    `observaciones`       TEXT NULL DEFAULT NULL,
    `estado`              ENUM('borrador','confirmado','anulado') NOT NULL DEFAULT 'borrador',
    `id_usuario`          INT(11) NOT NULL,
    `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_movimiento`),
    UNIQUE KEY `uq_stockmov_cuenta_numero` (`id_cuenta`, `numero`),
    KEY `idx_stockmov_origen`     (`id_almacen_origen`),
    KEY `idx_stockmov_destino`    (`id_almacen_destino`),
    KEY `idx_stockmov_proveedor`  (`id_proveedor`),
    KEY `idx_stockmov_usuario`    (`id_usuario`),
    CONSTRAINT `fk_stockmov_cuenta`     FOREIGN KEY (`id_cuenta`)         REFERENCES `cuentas`        (`id_cuenta`)   ON DELETE SET NULL,
    CONSTRAINT `fk_stockmov_origen`     FOREIGN KEY (`id_almacen_origen`) REFERENCES `stock_almacenes`(`id_almacen`)  ON DELETE SET NULL,
    CONSTRAINT `fk_stockmov_destino`    FOREIGN KEY (`id_almacen_destino`)REFERENCES `stock_almacenes`(`id_almacen`)  ON DELETE SET NULL,
    CONSTRAINT `fk_stockmov_proveedor`  FOREIGN KEY (`id_proveedor`)      REFERENCES `proveedores`    (`id_proveedor`) ON DELETE SET NULL,
    CONSTRAINT `fk_stockmov_usuario`    FOREIGN KEY (`id_usuario`)        REFERENCES `usuarios`       (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_movimiento_detalles` (
    `id_detalle`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_movimiento`     INT(11) NOT NULL,
    `id_producto`       INT(11) NOT NULL,
    `cantidad`          DECIMAL(12,4) NOT NULL,
    `precio_unitario`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `lote`              VARCHAR(50) NULL DEFAULT NULL,
    `fecha_vencimiento` DATE NULL DEFAULT NULL,
    PRIMARY KEY (`id_detalle`),
    KEY `idx_stockdet_movimiento` (`id_movimiento`),
    KEY `idx_stockdet_producto`  (`id_producto`),
    CONSTRAINT `fk_stockdet_movimiento` FOREIGN KEY (`id_movimiento`) REFERENCES `stock_movimientos` (`id_movimiento`) ON DELETE CASCADE,
    CONSTRAINT `fk_stockdet_producto`   FOREIGN KEY (`id_producto`)   REFERENCES `stock_productos`   (`id_producto`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
