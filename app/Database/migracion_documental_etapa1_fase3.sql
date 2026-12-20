-- ============================================================
-- Gestión documental (Etapa 1) — Fase 3b: documentación por contrato
-- (Thorkell — Documento funcional: Gestión documental, Etapa 1)
--
-- Agrega a `contratos` la empresa prestataria del servicio para ese
-- contrato (regla 5: uno de los titulares cuya documentación se exige es
-- "la empresa que presta el servicio"). Es opcional (NULL) porque un
-- contrato puede no tener todavía documentación de empresa configurada.
--
-- Depende de `empresas`, creada en migracion_documental_etapa1.sql.
-- Depende de `contrato_documentos`, creada en
-- migracion_documental_etapa1_fase2.sql.
-- ============================================================

ALTER TABLE `contratos`
  ADD COLUMN `id_empresa` INT(11) NULL DEFAULT NULL AFTER `id_cliente`,
  ADD KEY `idx_contrato_empresa` (`id_empresa`),
  ADD CONSTRAINT `fk_contrato_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id_empresa`) ON DELETE SET NULL;
