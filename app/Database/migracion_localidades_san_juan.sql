-- ============================================================
-- QA #25 — Faltaban departamentos de San Juan (id_provincia = 18)
-- en el seed de `localidades`. Agrega los 9 que faltaban.
-- Seguro de re-ejecutar: cada INSERT valida que no exista ya la
-- fila (no hay UNIQUE KEY en localidades para usar INSERT IGNORE).
-- ============================================================

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Jáchal' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Jáchal');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Calingasta' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Calingasta');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Valle Fértil' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Valle Fértil');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Sarmiento' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Sarmiento');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, '25 de Mayo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = '25 de Mayo');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Ullum' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Ullum');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Zonda' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Zonda');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'Angaco' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'Angaco');

INSERT INTO `localidades` (`id_provincia`, `localidad`)
SELECT 18, 'San Martín' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `localidades` WHERE `id_provincia` = 18 AND `localidad` = 'San Martín');
