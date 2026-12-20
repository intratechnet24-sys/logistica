-- ============================================================
-- Gestión documental (Etapa 1) — Fase 4: origen del ítem requerido
-- (para distinguir en la UI los ítems que vinieron de una plantilla de
-- los que el usuario agregó a mano — ver maqueta de "Documentación
-- requerida", badge "agregado a mano")
-- ============================================================

ALTER TABLE `contrato_documentos`
  ADD COLUMN `origen` ENUM('plantilla','manual') NOT NULL DEFAULT 'manual' AFTER `id_perfil`;
