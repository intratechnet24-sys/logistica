-- ============================================================
-- QA #11 — Marcas, Tipos de Accesorio y Secciones eran catálogos
-- globales compartidos entre todas las cuentas (sin id_cuenta).
-- Pasa a un modelo híbrido: id_cuenta NULL = catálogo base global
-- (solo lectura para cuentas normales, lo gestiona Superadmin
-- directamente en la base), id_cuenta = X = propio de esa cuenta.
--
-- Correr una sola vez contra la base de datos existente.
-- ============================================================

ALTER TABLE `marcas`
    ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL AFTER `id_marca`,
    ADD KEY `idx_marcas_cuenta` (`id_cuenta`),
    ADD CONSTRAINT `fk_marcas_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL;

ALTER TABLE `tipo_accesorios`
    ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL AFTER `id_tipo_accesorio`,
    ADD KEY `idx_tipoacc_cuenta` (`id_cuenta`),
    ADD CONSTRAINT `fk_tipoacc_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL;

ALTER TABLE `secciones`
    ADD COLUMN `id_cuenta` INT(11) NULL DEFAULT NULL AFTER `id_seccion`,
    ADD KEY `idx_secciones_cuenta` (`id_cuenta`),
    ADD CONSTRAINT `fk_secciones_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL;

-- Los registros ya existentes quedan con id_cuenta = NULL, es decir,
-- pasan a ser el catálogo base global (comportamiento igual al actual
-- para todas las cuentas: todas los seguían viendo).
