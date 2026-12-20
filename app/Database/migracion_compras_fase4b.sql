-- ============================================================
-- Compras — Fase 4b: permite recibir ítems sin artículo (regla 11 —
-- "se reciben contra la OC pero no mueven stock"). stock_movimiento_detalles
-- exigía id_producto NOT NULL, así que una línea de recepción sin artículo
-- (descripción libre) no se podía ni guardar; quedaba descartada en
-- silencio. No es re-ejecutable (se corre una sola vez), pero es un ALTER
-- aditivo (vuelve nullable una columna existente) — no toca filas, no hay
-- riesgo de datos.
-- ============================================================

ALTER TABLE `stock_movimiento_detalles`
  MODIFY `id_producto` INT(11) NULL DEFAULT NULL;
