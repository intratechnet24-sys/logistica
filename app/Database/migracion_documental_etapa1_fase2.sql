-- ============================================================
-- Gestión documental (Etapa 1) — Fase 2: tablas nuevas + seeds
-- (Thorkell — Documento funcional: Gestión documental (Etapa 1), 24/10/2026)
--
-- Requiere que la Fase 1 (migracion_documental_etapa1.sql) ya esté corrida
-- (usa `empresas`, `tipo_documentaciones.id_cuenta`/`titular_tipo`/etc.,
-- `documentaciones.iddocumentacion`).
--
-- A diferencia de la Fase 1, este script SÍ es seguro de re-correr: todo es
-- CREATE TABLE IF NOT EXISTS + INSERT IGNORE / INSERT...WHERE NOT EXISTS.
-- No hace falta backup aparte (no toca ninguna tabla con datos reales).
-- ============================================================

-- ------------------------------------------------------------
-- 1. Perfiles (CHOFER, CHOFER_CP, ADMIN) y su vínculo con Personal
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `perfiles` (
    `id_perfil`   INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`   INT(11) NOT NULL,
    `codigo`      VARCHAR(20) NOT NULL,
    `descripcion` VARCHAR(100) NOT NULL,
    `activo`      TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_perfil`),
    UNIQUE KEY `uq_perfil` (`id_cuenta`, `codigo`),
    CONSTRAINT `fk_perfil_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `personal_perfiles` (
    `id_personal` INT(11) NOT NULL,
    `id_perfil`   INT(11) NOT NULL,
    PRIMARY KEY (`id_personal`, `id_perfil`),
    CONSTRAINT `fk_personalperfil_personal` FOREIGN KEY (`id_personal`) REFERENCES `personal` (`id_personal`) ON DELETE CASCADE,
    CONSTRAINT `fk_personalperfil_perfil`   FOREIGN KEY (`id_perfil`)   REFERENCES `perfiles` (`id_perfil`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- NOTA: no se siembran filas de `perfiles` acá (CHOFER / CHOFER_CP / ADMIN)
-- porque `id_cuenta` es obligatorio y no hay un id_cuenta de Thorkell
-- confirmado para hardcodear en este script. Cargarlos a mano o desde el
-- ABM de Perfiles (fase siguiente) una vez que exista.

-- ------------------------------------------------------------
-- 2. Datos extra por tipo de documento (tipo_doc_campos) + sus valores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tipo_doc_campos` (
    `idcampo`              INT(11) NOT NULL AUTO_INCREMENT,
    `idtipodocumentacion`  INT(11) NOT NULL,
    `etiqueta`             VARCHAR(80) NOT NULL,
    `tipo_dato`            ENUM('texto','numero','fecha') NOT NULL DEFAULT 'texto',
    `obligatorio`          TINYINT(1) NOT NULL DEFAULT 0,
    `orden`                INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (`idcampo`),
    UNIQUE KEY `uq_campo` (`idtipodocumentacion`, `etiqueta`),
    CONSTRAINT `fk_campo_tipo` FOREIGN KEY (`idtipodocumentacion`) REFERENCES `tipo_documentaciones` (`idtipodocumentacion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `documentacion_valores` (
    `iddocumentacion` INT(11) NOT NULL,
    `idcampo`          INT(11) NOT NULL,
    `valor`            VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`iddocumentacion`, `idcampo`),
    CONSTRAINT `fk_docvalor_doc`   FOREIGN KEY (`iddocumentacion`) REFERENCES `documentaciones`  (`iddocumentacion`) ON DELETE CASCADE,
    CONSTRAINT `fk_docvalor_campo` FOREIGN KEY (`idcampo`)         REFERENCES `tipo_doc_campos`   (`idcampo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 3. Documentación requerida por contrato + plantillas de ayuda
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contrato_documentos` (
    `id_contrato_documento` INT(11) NOT NULL AUTO_INCREMENT,
    `id_contrato`           INT(11) NOT NULL,
    `idtipodocumentacion`   INT(11) NOT NULL,
    `obligatorio`           TINYINT(1) NOT NULL DEFAULT 1,
    `id_perfil`             INT(11) NULL DEFAULT NULL,
    PRIMARY KEY (`id_contrato_documento`),
    KEY `idx_cd_contrato` (`id_contrato`),
    CONSTRAINT `fk_cd_contrato` FOREIGN KEY (`id_contrato`)         REFERENCES `contratos`             (`id_contrato`)         ON DELETE CASCADE,
    CONSTRAINT `fk_cd_tipo`     FOREIGN KEY (`idtipodocumentacion`) REFERENCES `tipo_documentaciones`  (`idtipodocumentacion`),
    CONSTRAINT `fk_cd_perfil`   FOREIGN KEY (`id_perfil`)           REFERENCES `perfiles`              (`id_perfil`)
    -- Unicidad (id_contrato, idtipodocumentacion, id_perfil) se valida en
    -- código, no acá: MySQL no trata NULLs repetidos como duplicados en un
    -- UNIQUE, así que una constraint de base no alcanzaría para el caso
    -- id_perfil IS NULL (ver doc funcional, sección 5).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `plantillas_doc` (
    `id_plantilla` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`    INT(11) NOT NULL,
    `nombre`       VARCHAR(100) NOT NULL,
    `descripcion`  TEXT NULL DEFAULT NULL,
    `activo`       TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_plantilla`),
    CONSTRAINT `fk_plantilla_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `plantilla_doc_items` (
    `id_item`              INT(11) NOT NULL AUTO_INCREMENT,
    `id_plantilla`         INT(11) NOT NULL,
    `idtipodocumentacion`  INT(11) NOT NULL,
    `obligatorio`          TINYINT(1) NOT NULL DEFAULT 1,
    `id_perfil`            INT(11) NULL DEFAULT NULL,
    PRIMARY KEY (`id_item`),
    KEY `idx_pdi_plantilla` (`id_plantilla`),
    CONSTRAINT `fk_pdi_plantilla` FOREIGN KEY (`id_plantilla`)        REFERENCES `plantillas_doc`        (`id_plantilla`)        ON DELETE CASCADE,
    CONSTRAINT `fk_pdi_tipo`      FOREIGN KEY (`idtipodocumentacion`) REFERENCES `tipo_documentaciones`  (`idtipodocumentacion`),
    CONSTRAINT `fk_pdi_perfil`    FOREIGN KEY (`id_perfil`)           REFERENCES `perfiles`              (`id_perfil`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 4. Responsables de alerta por tipo de titular
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alerta_responsables` (
    `id`           INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`    INT(11) NOT NULL,
    `titular_tipo` ENUM('vehiculo','personal','empresa') NOT NULL,
    `id_usuario`   INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_resp` (`id_cuenta`, `titular_tipo`, `id_usuario`),
    CONSTRAINT `fk_resp_cuenta`  FOREIGN KEY (`id_cuenta`)  REFERENCES `cuentas`  (`id_cuenta`),
    CONSTRAINT `fk_resp_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. Formularios descargables (confirmado con Ramiro — incluir)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `formularios` (
    `id_formulario` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`     INT(11) NOT NULL,
    `categoria`     VARCHAR(50) NOT NULL,
    `nombre`        VARCHAR(150) NOT NULL,
    PRIMARY KEY (`id_formulario`),
    CONSTRAINT `fk_formulario_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `formulario_versiones` (
    `id_version`      INT(11) NOT NULL AUTO_INCREMENT,
    `id_formulario`   INT(11) NOT NULL,
    `version`         INT(11) NOT NULL,
    `nombre_original` VARCHAR(255) NOT NULL,
    `nombre_archivo`  VARCHAR(255) NOT NULL,
    `es_actual`       TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`      DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id_version`),
    KEY `idx_fv_formulario` (`id_formulario`),
    CONSTRAINT `fk_fv_formulario` FOREIGN KEY (`id_formulario`) REFERENCES `formularios` (`id_formulario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 6. Seed: catálogo base de tipos de documento (id_cuenta NULL = compartido
--    por todas las cuentas, igual que los 5 tipos de vehículo que ya existían)
--
-- OJO: acá NO se puede confiar en INSERT IGNORE + la UNIQUE KEY
-- (id_cuenta, codigo) para evitar duplicados — MySQL/MariaDB no trata dos
-- NULL como iguales dentro de un índice único, así que con id_cuenta NULL
-- esa unique key no frena nada. Se filtra a mano con WHERE NOT EXISTS.
-- ------------------------------------------------------------

INSERT INTO `tipo_documentaciones` (`codigo`, `descripcion`, `id_cuenta`, `titular_tipo`, `maneja_vencimiento`, `vigencia_meses`, `dias_preaviso`, `activo`)
SELECT x.codigo, x.descripcion, NULL, x.titular_tipo, x.maneja_vencimiento, x.vigencia_meses, 10, 1
FROM (
    -- Personal
    SELECT 'DNI'        AS codigo, 'DNI'                                    AS descripcion, 'personal' AS titular_tipo, 1 AS maneja_vencimiento, NULL AS vigencia_meses UNION ALL
    SELECT 'LICCOND',    'Licencia de conducir',                             'personal', 1, NULL UNION ALL
    SELECT 'HABCARGPEL', 'Habilitación transporte carga peligrosa',          'personal', 1, NULL UNION ALL
    SELECT 'ANTPEN',     'Certificado de antecedentes penales',              'personal', 1, 12   UNION ALL
    SELECT 'APTOMED',    'Examen preocupacional / apto médico',              'personal', 1, 12   UNION ALL
    SELECT 'ALTAARCA',   'Alta en ARCA',                                     'personal', 0, NULL UNION ALL
    SELECT 'ART',        'Constancia de cobertura ART',                     'personal', 1, NULL UNION ALL
    SELECT 'SEGVIDA',    'Seguro de vida obligatorio',                      'personal', 1, NULL UNION ALL
    -- Empresa
    SELECT 'CONTRSOC',   'Contrato social',               'empresa', 1, NULL UNION ALL
    SELECT 'ARCAIIBB',   'Constancias ARCA / IIBB',       'empresa', 1, NULL UNION ALL
    SELECT 'ARTPOL',     'Contrato ART / póliza',          'empresa', 1, NULL UNION ALL
    SELECT 'HYSTERC',    'Contrato tercerizado HyS',       'empresa', 1, NULL UNION ALL
    SELECT 'HABCOM',     'Habilitación comercial',        'empresa', 1, NULL UNION ALL
    -- Vehículo — faltantes del requerimiento (HABLIT/SEGURO/VTECNIC/RUTA/CARGA ya existían)
    SELECT 'TITCED',     'Título / Cédula',    'vehiculo', 0, NULL UNION ALL
    SELECT 'MATAFUEGO',  'Matafuegos',         'vehiculo', 1, NULL UNION ALL
    SELECT 'GPSVEH',     'GPS',                'vehiculo', 1, NULL UNION ALL
    SELECT 'INSPCLI',    'Inspección Cliente', 'vehiculo', 1, NULL
) x
WHERE NOT EXISTS (
    SELECT 1 FROM `tipo_documentaciones` t2 WHERE t2.id_cuenta IS NULL AND t2.codigo = x.codigo
);

-- Datos extra (tipo_doc_campos) de los 3 tipos de empresa que los piden
INSERT INTO `tipo_doc_campos` (`idtipodocumentacion`, `etiqueta`, `tipo_dato`, `obligatorio`, `orden`)
SELECT t.idtipodocumentacion, 'Aseguradora', 'texto', 1, 1
FROM `tipo_documentaciones` t WHERE t.codigo = 'ARTPOL' AND t.id_cuenta IS NULL
  AND NOT EXISTS (SELECT 1 FROM `tipo_doc_campos` WHERE idtipodocumentacion = t.idtipodocumentacion AND etiqueta = 'Aseguradora');
INSERT INTO `tipo_doc_campos` (`idtipodocumentacion`, `etiqueta`, `tipo_dato`, `obligatorio`, `orden`)
SELECT t.idtipodocumentacion, 'N.º de póliza', 'texto', 1, 2
FROM `tipo_documentaciones` t WHERE t.codigo = 'ARTPOL' AND t.id_cuenta IS NULL
  AND NOT EXISTS (SELECT 1 FROM `tipo_doc_campos` WHERE idtipodocumentacion = t.idtipodocumentacion AND etiqueta = 'N.º de póliza');

INSERT INTO `tipo_doc_campos` (`idtipodocumentacion`, `etiqueta`, `tipo_dato`, `obligatorio`, `orden`)
SELECT t.idtipodocumentacion, 'Profesional', 'texto', 1, 1
FROM `tipo_documentaciones` t WHERE t.codigo = 'HYSTERC' AND t.id_cuenta IS NULL
  AND NOT EXISTS (SELECT 1 FROM `tipo_doc_campos` WHERE idtipodocumentacion = t.idtipodocumentacion AND etiqueta = 'Profesional');
INSERT INTO `tipo_doc_campos` (`idtipodocumentacion`, `etiqueta`, `tipo_dato`, `obligatorio`, `orden`)
SELECT t.idtipodocumentacion, 'N.º de matrícula', 'texto', 1, 2
FROM `tipo_documentaciones` t WHERE t.codigo = 'HYSTERC' AND t.id_cuenta IS NULL
  AND NOT EXISTS (SELECT 1 FROM `tipo_doc_campos` WHERE idtipodocumentacion = t.idtipodocumentacion AND etiqueta = 'N.º de matrícula');

INSERT INTO `tipo_doc_campos` (`idtipodocumentacion`, `etiqueta`, `tipo_dato`, `obligatorio`, `orden`)
SELECT t.idtipodocumentacion, 'Municipio', 'texto', 1, 1
FROM `tipo_documentaciones` t WHERE t.codigo = 'HABCOM' AND t.id_cuenta IS NULL
  AND NOT EXISTS (SELECT 1 FROM `tipo_doc_campos` WHERE idtipodocumentacion = t.idtipodocumentacion AND etiqueta = 'Municipio');
