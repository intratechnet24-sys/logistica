-- ============================================================
-- Esquema completo para "acces1" (fork single-tenant de GestionAccesorios)
--
-- Reemplaza a los scripts incrementales del proyecto original
-- (crear_tablas_maestras.sql, freemium_usuarios.sql, certificados_tabla.sql,
-- documentaciones.sql, servicios.sql, alter_*.sql, update_produccion.sql)
-- que ya no aplican: se quitaron los módulos de planes/facturación,
-- portal-marketplace de proveedores y panel SuperAdmin.
--
-- Después de este script, correr datos_argentina.sql para poblar
-- paises/provincias/localidades.
--
-- NOTA: las tablas `equipos` y `componentes` se reconstruyeron a partir de
-- los `allowedFields` de EquipoModel/ComponenteModel y los ALTER TABLE
-- históricos, porque su CREATE TABLE original no está en el repositorio
-- (se creó directamente en phpMyAdmin). Ajustar tipos/tamaños si hace falta.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ── Tablas maestras geográficas ──────────────────────────────
CREATE TABLE IF NOT EXISTS `paises` (
    `id_pais` INT(11) NOT NULL AUTO_INCREMENT,
    `pais`    VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_pais`),
    UNIQUE KEY `uq_pais` (`pais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `provincias` (
    `id_provincia` INT(11) NOT NULL AUTO_INCREMENT,
    `id_pais`      INT(11) NOT NULL,
    `provincia`    VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_provincia`),
    KEY `idx_provincia_pais` (`id_pais`),
    CONSTRAINT `fk_provincia_pais` FOREIGN KEY (`id_pais`) REFERENCES `paises` (`id_pais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `localidades` (
    `id_localidad` INT(11) NOT NULL AUTO_INCREMENT,
    `id_provincia` INT(11) NOT NULL,
    `localidad`    VARCHAR(150) NOT NULL,
    PRIMARY KEY (`id_localidad`),
    KEY `idx_localidad_provincia` (`id_provincia`),
    CONSTRAINT `fk_localidad_provincia` FOREIGN KEY (`id_provincia`) REFERENCES `provincias` (`id_provincia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ── Catálogos ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `marcas` (
    `id_marca` INT(11) NOT NULL AUTO_INCREMENT,
    `marca`    VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_marca`),
    UNIQUE KEY `uq_marca` (`marca`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `proveedores` (
    `id_proveedor`  INT(11) NOT NULL AUTO_INCREMENT,
    `cuit_cuil_dni` VARCHAR(20)  NULL DEFAULT NULL,
    `razon_social`  VARCHAR(200) NOT NULL,
    `direccion`     VARCHAR(200) NULL DEFAULT NULL,
    `id_localidad`  INT(11) NULL DEFAULT NULL,
    `telefono`      VARCHAR(30)  NULL DEFAULT NULL,
    `whatsapp`      VARCHAR(30)  NULL DEFAULT NULL,
    `email`         VARCHAR(200) NULL DEFAULT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_proveedor`),
    KEY `idx_proveedor_localidad` (`id_localidad`),
    CONSTRAINT `fk_proveedor_localidad` FOREIGN KEY (`id_localidad`) REFERENCES `localidades` (`id_localidad`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `tipo_accesorios` (
    `id_tipo_accesorio` INT(11) NOT NULL AUTO_INCREMENT,
    `nombre`            VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_tipo_accesorio`),
    UNIQUE KEY `uq_tipo_accesorio` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tipo_accesorios` (`nombre`) VALUES
('Baterías'), ('Cubiertas'), ('Motor'), ('Tren delantero'), ('Otros');

CREATE TABLE IF NOT EXISTS `secciones` (
    `id_seccion` INT(11) NOT NULL AUTO_INCREMENT,
    `nombre`     VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_seccion`),
    UNIQUE KEY `uq_seccion` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `secciones` (`nombre`) VALUES
('Motor'), ('Tren rodante'), ('Carrocería'), ('Eléctrico'), ('Hidráulico'), ('Otros');

CREATE TABLE IF NOT EXISTS `marca_tipo_accesorio` (
    `id_marca`          INT(11) NOT NULL,
    `id_tipo_accesorio` INT(11) NOT NULL,
    PRIMARY KEY (`id_marca`, `id_tipo_accesorio`),
    CONSTRAINT `fk_mta_marca` FOREIGN KEY (`id_marca`) REFERENCES `marcas` (`id_marca`) ON DELETE CASCADE,
    CONSTRAINT `fk_mta_tipo`  FOREIGN KEY (`id_tipo_accesorio`) REFERENCES `tipo_accesorios` (`id_tipo_accesorio`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tipo_servicios` (
    `id_tipo_servicio` INT(11) NOT NULL AUTO_INCREMENT,
    `nombre`           VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_tipo_servicio`),
    UNIQUE KEY `uq_tipo_servicio` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tipo_servicios` (`nombre`) VALUES
('Cambio de aceite'), ('Service general'), ('Cambio de cubiertas'),
('Alineación y balanceo'), ('Frenos'), ('Suspensión'), ('Otros');

CREATE TABLE IF NOT EXISTS `tipo_documentaciones` (
    `idtipodocumentacion` INT(11) NOT NULL AUTO_INCREMENT,
    `codigo`              VARCHAR(20)  NOT NULL,
    `descripcion`         VARCHAR(150) NOT NULL,
    PRIMARY KEY (`idtipodocumentacion`),
    UNIQUE KEY `uq_tipo_doc_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tipo_documentaciones` (`codigo`, `descripcion`) VALUES
('HABLIT',  'Habilitación Municipal'),
('SEGURO',  'Seguro del Vehículo'),
('VTECNIC', 'Verificación Técnica'),
('RUTA',    'Permiso de Ruta'),
('CARGA',   'Permiso de Carga');

-- ── Usuarios y cuenta única (single-tenant) ──────────────────
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id_usuario`    INT(11) NOT NULL AUTO_INCREMENT,
    `nombre`        VARCHAR(100) NOT NULL,
    `apellido`      VARCHAR(100) NOT NULL,
    `email`         VARCHAR(200) NOT NULL,
    `username`      VARCHAR(100) NOT NULL,
    `password`      VARCHAR(255) NOT NULL,
    `foto`          VARCHAR(255) NULL DEFAULT NULL,
    `google_id`     VARCHAR(100) NULL DEFAULT NULL,
    `es_superadmin` TINYINT(1) NOT NULL DEFAULT 0,
    `ultimo_acceso` DATETIME NULL DEFAULT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_usuario`),
    UNIQUE KEY `uq_email`    (`email`),
    UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Las cuentas se crean desde el panel de Superadmin (no hay auto-registro público).
CREATE TABLE IF NOT EXISTS `cuentas` (
    `id_cuenta`               INT(11) NOT NULL AUTO_INCREMENT,
    `nombre_cuenta`           VARCHAR(200) NOT NULL,
    `activa`                  TINYINT(1) NOT NULL DEFAULT 1,
    `modulos_deshabilitados`  TEXT NULL DEFAULT NULL,
    `widgets_deshabilitados`  TEXT NULL DEFAULT NULL,
    `telefono`                VARCHAR(30)  NULL DEFAULT NULL,
    `contacto`               VARCHAR(150) NULL DEFAULT NULL,
    `id_usuario_creador`     INT(11) NOT NULL,
    `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cuenta`),
    KEY `idx_cuenta_creador` (`id_usuario_creador`),
    CONSTRAINT `fk_cuenta_creador` FOREIGN KEY (`id_usuario_creador`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `cuenta_usuarios` (
    `id`         INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`  INT(11) NOT NULL,
    `id_usuario` INT(11) NOT NULL,
    `rol`        ENUM('administrador','colaborador','conductor') NOT NULL DEFAULT 'colaborador',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cuenta_usuario` (`id_cuenta`, `id_usuario`),
    KEY `idx_cu_usuario` (`id_usuario`),
    CONSTRAINT `fk_cu_cuenta`  FOREIGN KEY (`id_cuenta`)  REFERENCES `cuentas`  (`id_cuenta`)  ON DELETE CASCADE,
    CONSTRAINT `fk_cu_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `invitaciones` (
    `id_invitacion` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`     INT(11) NOT NULL,
    `nombre`        VARCHAR(100) NOT NULL,
    `apellido`      VARCHAR(100) NOT NULL,
    `email`         VARCHAR(200) NOT NULL,
    `rol`           ENUM('administrador','colaborador','conductor') NOT NULL DEFAULT 'colaborador',
    `token`         VARCHAR(64) NOT NULL,
    `estado`        ENUM('pendiente','aceptada','expirada') NOT NULL DEFAULT 'pendiente',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_invitacion`),
    UNIQUE KEY `uq_token` (`token`),
    KEY `idx_inv_cuenta` (`id_cuenta`),
    CONSTRAINT `fk_inv_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Núcleo: equipos, componentes, certificados, documentación ─
CREATE TABLE IF NOT EXISTS `equipos` (
    `id_equipo`            INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`            INT(11) NULL DEFAULT NULL,
    `codigo`               VARCHAR(50)  NOT NULL,
    `descripcion`          VARCHAR(255) NULL DEFAULT NULL,
    `marca`                VARCHAR(100) NULL DEFAULT NULL,
    `id_marca`             INT(11) NULL DEFAULT NULL,
    `modelo`               VARCHAR(100) NULL DEFAULT NULL,
    `dominio`              VARCHAR(20)  NULL DEFAULT NULL,
    `numero_serie`         VARCHAR(100) NULL DEFAULT NULL,
    `fecha_garantia`       DATE NULL DEFAULT NULL,
    `descripcion_tecnica`  TEXT NULL DEFAULT NULL,
    `fecha_ingreso`        DATE NULL DEFAULT NULL,
    `fecha_alta`           DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `estado`               TINYINT(1) NOT NULL DEFAULT 1,
    `token_consulta`       VARCHAR(64) NULL DEFAULT NULL,
    PRIMARY KEY (`id_equipo`),
    UNIQUE KEY `idx_equipo_token` (`token_consulta`),
    KEY `idx_equipo_cuenta` (`id_cuenta`),
    KEY `idx_equipo_marca`  (`id_marca`),
    CONSTRAINT `fk_equipo_cuenta` FOREIGN KEY (`id_cuenta`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE SET NULL,
    CONSTRAINT `fk_equipo_marca`  FOREIGN KEY (`id_marca`)  REFERENCES `marcas`  (`id_marca`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `componentes` (
    `id_componente`          INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`              INT(11) NULL DEFAULT NULL,
    `id_equipo`              INT(11) NOT NULL,
    `tipo`                   INT(11) NOT NULL COMMENT 'FK logica a tipo_accesorios.id_tipo_accesorio',
    `seccion`                INT(11) NOT NULL COMMENT 'FK logica a secciones.id_seccion',
    `descripcion`            VARCHAR(255) NULL DEFAULT NULL,
    `codigo_trazabilidad`    VARCHAR(100) NULL DEFAULT NULL,
    `lugar`                  VARCHAR(150) NULL DEFAULT NULL,
    `id_marca`               INT(11) NULL DEFAULT NULL,
    `id_proveedor`           INT(11) NULL DEFAULT NULL,
    `fecha_alta`             DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_vencimiento`      DATE NOT NULL,
    `fecha_proximo_control`  DATE NULL DEFAULT NULL,
    `estado`                 ENUM('vigente','por_vencer','vencido') NOT NULL DEFAULT 'vigente',
    `token_consulta`         VARCHAR(64) NULL DEFAULT NULL,
    PRIMARY KEY (`id_componente`),
    UNIQUE KEY `idx_componente_token` (`token_consulta`),
    KEY `idx_componente_cuenta`    (`id_cuenta`),
    KEY `idx_componente_equipo`    (`id_equipo`),
    KEY `idx_componente_marca`     (`id_marca`),
    KEY `idx_componente_proveedor` (`id_proveedor`),
    CONSTRAINT `fk_componente_cuenta`    FOREIGN KEY (`id_cuenta`)    REFERENCES `cuentas`    (`id_cuenta`)    ON DELETE SET NULL,
    CONSTRAINT `fk_componente_equipo`    FOREIGN KEY (`id_equipo`)    REFERENCES `equipos`    (`id_equipo`)    ON DELETE CASCADE,
    CONSTRAINT `fk_componente_marca`     FOREIGN KEY (`id_marca`)     REFERENCES `marcas`     (`id_marca`)     ON DELETE SET NULL,
    CONSTRAINT `fk_componente_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `certificados` (
    `id_certificado`        INT(11) NOT NULL AUTO_INCREMENT,
    `id_componente`         INT(11) NOT NULL,
    `numero_certificado`    VARCHAR(100) NOT NULL,
    `entidad_certificadora` VARCHAR(200) NOT NULL,
    `fecha_emision`         DATE NOT NULL,
    `fecha_vencimiento`     DATE NOT NULL,
    `observaciones`         TEXT NULL DEFAULT NULL,
    `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_certificado`),
    KEY `idx_id_componente` (`id_componente`),
    CONSTRAINT `fk_certificados_componente` FOREIGN KEY (`id_componente`) REFERENCES `componentes` (`id_componente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `certificado_documentos` (
    `id_documento`     INT(11) NOT NULL AUTO_INCREMENT,
    `id_certificado`   INT(11) NOT NULL,
    `nombre_original`  VARCHAR(255) NOT NULL,
    `nombre_archivo`   VARCHAR(255) NOT NULL,
    `tipo_mime`        VARCHAR(100) NOT NULL,
    `tamanio`          INT(11) NOT NULL DEFAULT 0,
    `created_at`       DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_documento`),
    KEY `idx_certdoc_certificado` (`id_certificado`),
    CONSTRAINT `fk_certdoc_certificado` FOREIGN KEY (`id_certificado`) REFERENCES `certificados` (`id_certificado`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `documentaciones` (
    `iddocumentacion`     INT(11) NOT NULL AUTO_INCREMENT,
    `id_equipo`           INT(11) NOT NULL,
    `id_cuenta`           INT(11) NULL DEFAULT NULL,
    `idtipodocumentacion` INT(11) NOT NULL,
    `fecha`               DATE NOT NULL,
    `fecha_vencimiento`   DATE NULL DEFAULT NULL,
    `descripcion`         TEXT NULL DEFAULT NULL,
    `estado`              ENUM('vigente','critico','vencido','deshabilitado') NOT NULL DEFAULT 'vigente',
    `created_at`          DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`iddocumentacion`),
    KEY `idx_doc_equipo` (`id_equipo`),
    KEY `idx_doc_cuenta` (`id_cuenta`),
    KEY `idx_doc_tipo`   (`idtipodocumentacion`),
    CONSTRAINT `fk_doc_equipo` FOREIGN KEY (`id_equipo`) REFERENCES `equipos` (`id_equipo`) ON DELETE CASCADE,
    CONSTRAINT `fk_doc_tipo`   FOREIGN KEY (`idtipodocumentacion`) REFERENCES `tipo_documentaciones` (`idtipodocumentacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `documentacion_archivos` (
    `idarchivo`       INT(11) NOT NULL AUTO_INCREMENT,
    `iddocumentacion` INT(11) NOT NULL,
    `nombre_original` VARCHAR(255) NOT NULL,
    `nombre_archivo`  VARCHAR(255) NOT NULL,
    `tipo_mime`       VARCHAR(100) NOT NULL,
    `tamanio`         INT(11) NOT NULL DEFAULT 0,
    `created_at`      DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`idarchivo`),
    KEY `idx_arch_doc` (`iddocumentacion`),
    CONSTRAINT `fk_arch_doc` FOREIGN KEY (`iddocumentacion`) REFERENCES `documentaciones` (`iddocumentacion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Servicios (mantenimiento periódico) ───────────────────────
CREATE TABLE IF NOT EXISTS `servicios` (
    `id_servicio`           INT NOT NULL AUTO_INCREMENT,
    `id_equipo`             INT NOT NULL,
    `id_cuenta`             INT NULL,
    `id_proveedor`          INT NULL,
    `id_tipo_servicio`      INT NULL,
    `descripcion`           VARCHAR(255) NOT NULL,
    `tipo`                  ENUM('fecha','horas','kilometros') NOT NULL,
    `lectura_base_num`      DECIMAL(12,2) NULL,
    `lectura_base_fecha`    DATE NULL,
    `intervalo`             DECIMAL(10,2) NOT NULL,
    `lectura_actual_num`    DECIMAL(12,2) NULL,
    `lectura_actual_fecha`  DATE NULL,
    `estado`                ENUM('vigente','alerta','vencido') NOT NULL DEFAULT 'vigente',
    `email_vencido_enviado` TINYINT(1) NOT NULL DEFAULT 0,
    `email_alerta_enviado`  DATE NULL,
    `fecha_creacion`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_servicio`),
    KEY `idx_srv_equipo`       (`id_equipo`),
    KEY `idx_srv_cuenta`       (`id_cuenta`),
    KEY `idx_srv_proveedor`    (`id_proveedor`),
    KEY `idx_srv_tiposervicio` (`id_tipo_servicio`),
    KEY `idx_srv_estado`       (`estado`),
    CONSTRAINT `fk_srv_equipo`       FOREIGN KEY (`id_equipo`)        REFERENCES `equipos`       (`id_equipo`)        ON DELETE CASCADE,
    CONSTRAINT `fk_srv_cuenta`       FOREIGN KEY (`id_cuenta`)        REFERENCES `cuentas`       (`id_cuenta`)        ON DELETE SET NULL,
    CONSTRAINT `fk_srv_proveedor`    FOREIGN KEY (`id_proveedor`)     REFERENCES `proveedores`   (`id_proveedor`)     ON DELETE SET NULL,
    CONSTRAINT `fk_srv_tiposervicio` FOREIGN KEY (`id_tipo_servicio`) REFERENCES `tipo_servicios` (`id_tipo_servicio`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Distribución: Zonas / Clientes / Circuitos / Rutas ────────
CREATE TABLE IF NOT EXISTS `zonas` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`   INT(11) NOT NULL,
    `descripcion` VARCHAR(100) NOT NULL,
    `created_at`  DATETIME NULL DEFAULT NULL,
    `updated_at`  DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_zonas_cuenta` (`cuenta_id`),
    CONSTRAINT `fk_zonas_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `clientes` (
    `id`           INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`    INT(11) NOT NULL,
    `cod_cliente`  VARCHAR(30)  NOT NULL,
    `razon_social` VARCHAR(150) NOT NULL,
    `cuit`         VARCHAR(20)  NOT NULL,
    `direccion`    VARCHAR(200) NULL DEFAULT NULL,
    `id_provincia` INT(11) NULL DEFAULT NULL,
    `id_localidad` INT(11) NULL DEFAULT NULL,
    `lat`          DECIMAL(10,8) NULL DEFAULT NULL,
    `lng`          DECIMAL(11,8) NULL DEFAULT NULL,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_clientes_cuenta` (`cuenta_id`),
    UNIQUE KEY `uq_clientes_cuenta_cod` (`cuenta_id`, `cod_cliente`),
    CONSTRAINT `fk_clientes_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- GVA12 — Encabezado de comprobante (API de integración)
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `GVA12` (
    `Id_gva12`   INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`  INT(11) NOT NULL,
    `Cod_client` VARCHAR(30)  NOT NULL,
    `Fecha`      DATE         NOT NULL,
    `N_comp`     VARCHAR(15)  NOT NULL,
    `T_comp`     VARCHAR(3)   NOT NULL,
    `Filler`     VARCHAR(200) NULL DEFAULT NULL,
    `created_at` DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`Id_gva12`),
    UNIQUE KEY `uq_gva12_cuenta_comp` (`cuenta_id`, `N_comp`, `T_comp`),
    KEY `idx_gva12_cod_client` (`Cod_client`),
    KEY `idx_gva12_fecha` (`Fecha`),
    CONSTRAINT `fk_gva12_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- GVA53 — Detalle / líneas del comprobante (API de integración)
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `GVA53` (
    `ID_gva53`   INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`  INT(11) NOT NULL,
    `N_comp`     VARCHAR(15)  NOT NULL,
    `T_comp`     VARCHAR(3)   NOT NULL,
    `cod_articu` VARCHAR(14)  NOT NULL,
    `cantidad`   FLOAT        NOT NULL,
    `Precio`     FLOAT        NOT NULL,
    `Filler`     VARCHAR(200) NULL DEFAULT NULL,
    PRIMARY KEY (`ID_gva53`),
    KEY `idx_gva53_comp` (`cuenta_id`, `N_comp`, `T_comp`),
    CONSTRAINT `fk_gva53_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `circuitos` (
    `id`           INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`    INT(11) NOT NULL,
    `nro_circuito` VARCHAR(30)  NOT NULL,
    `descripcion`  VARCHAR(200) NULL DEFAULT NULL,
    `zona_id`      INT(11) NOT NULL,
    `vehiculo_id`  INT(11) NULL DEFAULT NULL,
    `chofer_id`    INT(11) NULL DEFAULT NULL,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_circuitos_cuenta` (`cuenta_id`),
    KEY `idx_circuitos_zona`   (`zona_id`),
    CONSTRAINT `fk_circuitos_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE,
    CONSTRAINT `fk_circuitos_zona`   FOREIGN KEY (`zona_id`)   REFERENCES `zonas`   (`id`)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `circuito_clientes` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `circuito_id` INT(11) NOT NULL,
    `cliente_id`  INT(11) NOT NULL,
    `orden`       INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_cc_circuito` (`circuito_id`),
    KEY `idx_cc_cliente`  (`cliente_id`),
    CONSTRAINT `fk_cc_circuito` FOREIGN KEY (`circuito_id`) REFERENCES `circuitos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cc_cliente`  FOREIGN KEY (`cliente_id`)  REFERENCES `clientes`  (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rutas` (
    `id_ruta`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_circuito`  INT NOT NULL,
    `id_usuario`   INT NOT NULL,
    `fecha_inicio` DATETIME NOT NULL,
    `lat_inicio`   DECIMAL(10,7) NULL,
    `lng_inicio`   DECIMAL(10,7) NULL,
    `fecha_fin`    DATETIME NULL,
    `estado`       ENUM('activa','finalizada') NOT NULL DEFAULT 'activa',
    PRIMARY KEY (`id_ruta`),
    KEY `idx_circ_estado` (`id_circuito`, `estado`),
    KEY `idx_usuario`     (`id_usuario`),
    CONSTRAINT `fk_ruta_circuito` FOREIGN KEY (`id_circuito`) REFERENCES `circuitos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ruta_usuario`  FOREIGN KEY (`id_usuario`)  REFERENCES `usuarios`  (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `detalle_rutas` (
    `id_detalle` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_ruta`    INT UNSIGNED NOT NULL,
    `cliente_id` INT NULL,
    `lat`        DECIMAL(10,7) NULL,
    `lng`        DECIMAL(10,7) NULL,
    `fecha_hora` DATETIME NOT NULL,
    `estado`     VARCHAR(30) NOT NULL DEFAULT 'visitado',
    PRIMARY KEY (`id_detalle`),
    KEY `idx_ruta` (`id_ruta`),
    CONSTRAINT `fk_detruta_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`) ON DELETE CASCADE,
    CONSTRAINT `fk_detruta_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Checklists de inspección ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `checklists` (
    `id`          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `cuenta_id`   INT(11) NOT NULL,
    `codigo`      VARCHAR(30)  NOT NULL,
    `nombre`      VARCHAR(150) NOT NULL,
    `descripcion` TEXT NULL,
    `created_at`  DATETIME NULL,
    `updated_at`  DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_cuenta` (`cuenta_id`),
    CONSTRAINT `fk_checklist_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `checklist_parametros` (
    `id`                  INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `checklist_id`        INT(11) UNSIGNED NOT NULL,
    `orden`               SMALLINT(5) NOT NULL DEFAULT 0,
    `nombre`              VARCHAR(255) NOT NULL,
    `tipo`                VARCHAR(30)  NOT NULL DEFAULT 'texto_corto',
    `opciones`            JSON NULL,
    `escala_min`          TINYINT(3) NULL DEFAULT 1,
    `escala_max`          TINYINT(3) NULL DEFAULT 5,
    `requerido`           TINYINT(1) NOT NULL DEFAULT 0,
    `permite_foto`        TINYINT(1) NOT NULL DEFAULT 0,
    `permite_observacion` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_checklist` (`checklist_id`),
    CONSTRAINT `fk_chkparam_checklist` FOREIGN KEY (`checklist_id`) REFERENCES `checklists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `equipo_checklists` (
    `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_equipo`    INT(11) NOT NULL,
    `checklist_id` INT(11) UNSIGNED NOT NULL,
    `obligatorio`  TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`   DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_equipo_checklist` (`id_equipo`, `checklist_id`),
    CONSTRAINT `fk_eqchk_equipo`    FOREIGN KEY (`id_equipo`)    REFERENCES `equipos`    (`id_equipo`) ON DELETE CASCADE,
    CONSTRAINT `fk_eqchk_checklist` FOREIGN KEY (`checklist_id`) REFERENCES `checklists` (`id`)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `checklist_respuestas` (
    `id`                  INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `checklist_id`        INT(11) UNSIGNED NOT NULL,
    `id_equipo`           INT(11) NOT NULL,
    `id_usuario`          INT(11) NOT NULL,
    `cuenta_id`           INT(11) NOT NULL,
    `fecha_hora`          DATETIME NOT NULL,
    `observacion_general` TEXT NULL,
    `created_at`          DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_cl_eq` (`checklist_id`, `id_equipo`),
    KEY `idx_cuenta` (`cuenta_id`),
    CONSTRAINT `fk_chkresp_checklist` FOREIGN KEY (`checklist_id`) REFERENCES `checklists` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `fk_chkresp_equipo`    FOREIGN KEY (`id_equipo`)    REFERENCES `equipos`    (`id_equipo`) ON DELETE CASCADE,
    CONSTRAINT `fk_chkresp_usuario`   FOREIGN KEY (`id_usuario`)   REFERENCES `usuarios`   (`id_usuario`) ON DELETE CASCADE,
    CONSTRAINT `fk_chkresp_cuenta`    FOREIGN KEY (`cuenta_id`)    REFERENCES `cuentas`    (`id_cuenta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `checklist_respuesta_items` (
    `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `respuesta_id` INT(11) UNSIGNED NOT NULL,
    `parametro_id` INT(11) UNSIGNED NOT NULL,
    `valor`        TEXT NULL,
    `foto`         VARCHAR(255) NULL,
    `observacion`  TEXT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_respuesta` (`respuesta_id`),
    CONSTRAINT `fk_chkitem_respuesta` FOREIGN KEY (`respuesta_id`) REFERENCES `checklist_respuestas` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_chkitem_parametro` FOREIGN KEY (`parametro_id`) REFERENCES `checklist_parametros` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DEL ESQUEMA. Después de crear las tablas, correr:
--   1. datos_argentina.sql   (paises/provincias/localidades)
--   2. Crear el primer superadmin (php spark superadmin:create, o INSERT
--      manual con es_superadmin=1) y usar /superadmin para crear la cuenta.
--   3. Crear la carpeta writable/uploads/ (y sus subcarpetas) con permisos
--      de escritura para fotos de usuario, adjuntos de certificados/
--      documentaciones y fotos de checklists.
-- ============================================================
