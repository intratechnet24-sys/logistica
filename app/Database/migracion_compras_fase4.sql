-- ============================================================
-- Compras — Fase 4: Recepción (enganchada a Entradas) + Entrega
-- (enganchada a Salidas) + archivos adjuntos en movimientos.
-- Los ALTER no son re-ejecutables (se corren una sola vez). No requiere
-- backup: son columnas nuevas nullable, no tocan datos existentes.
--
-- "Exactamente un destinatario en una salida" se valida en código
-- (Salidas::guardar()), NO como CHECK de base — ya hay filas 'salida'
-- reales cargadas en las 2 instancias (de pruebas de Stock, antes de que
-- existieran estas columnas) que no van a tener ningún destinatario
-- cargado; un CHECK retroactivo las rechazaría y la migración fallaría.
-- ============================================================

ALTER TABLE `stock_movimientos`
  ADD COLUMN `id_orden_compra` INT(11) NULL DEFAULT NULL,
  ADD COLUMN `nro_remito`      VARCHAR(30) NULL DEFAULT NULL,
  ADD COLUMN `id_personal`     INT(11) NULL DEFAULT NULL,
  ADD COLUMN `id_equipo`       INT(11) NULL DEFAULT NULL,
  ADD COLUMN `id_centro_costo` INT(11) NULL DEFAULT NULL,
  ADD CONSTRAINT `fk_mov_oc`       FOREIGN KEY (`id_orden_compra`) REFERENCES `ordenes_compra` (`id_orden_compra`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mov_personal` FOREIGN KEY (`id_personal`)     REFERENCES `personal`        (`id_personal`)    ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mov_equipo`   FOREIGN KEY (`id_equipo`)       REFERENCES `equipos`          (`id_equipo`)      ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mov_cc`       FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo`    (`id_centro_costo`) ON DELETE RESTRICT;

ALTER TABLE `stock_movimiento_detalles`
  ADD COLUMN `id_oc_item` INT(11) NULL DEFAULT NULL,
  ADD CONSTRAINT `fk_det_ocitem` FOREIGN KEY (`id_oc_item`) REFERENCES `oc_items` (`id_oc_item`) ON DELETE RESTRICT;

CREATE TABLE IF NOT EXISTS `stock_movimiento_archivos` (
    `idarchivo`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_movimiento`    INT(11) NOT NULL,
    `nombre_original`  VARCHAR(255) NOT NULL,
    `nombre_archivo`   VARCHAR(255) NOT NULL,
    `tipo_mime`        VARCHAR(100) NOT NULL,
    `tamanio`          INT(11) NOT NULL DEFAULT 0,
    `created_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`idarchivo`),
    KEY `idx_movarch_movimiento` (`id_movimiento`),
    CONSTRAINT `fk_movarch_movimiento` FOREIGN KEY (`id_movimiento`) REFERENCES `stock_movimientos` (`id_movimiento`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
