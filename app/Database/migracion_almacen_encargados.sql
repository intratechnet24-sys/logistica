-- ============================================================
-- Encargados de depósito: cualquier usuario de la cuenta
-- (administrador o colaborador) puede asignarse como encargado
-- de uno o varios almacenes. Un encargado ve el inventario de
-- sus almacenes y puede cargar/confirmar entradas y salidas para
-- ellos, sin acceso a Productos/Categorías/Almacenes/Transferencias.
-- ============================================================

CREATE TABLE IF NOT EXISTS `stock_almacen_encargados` (
    `id_almacen`  INT(11) NOT NULL,
    `id_usuario`  INT(11) NOT NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_almacen`, `id_usuario`),
    KEY `idx_encargado_usuario` (`id_usuario`),
    CONSTRAINT `fk_encargado_almacen` FOREIGN KEY (`id_almacen`) REFERENCES `stock_almacenes` (`id_almacen`) ON DELETE CASCADE,
    CONSTRAINT `fk_encargado_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
