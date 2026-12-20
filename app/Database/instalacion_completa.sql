-- ============================================================
-- SCRIPT DE INSTALACION COMPLETA - base de datos nueva, vacia
-- Genera TODAS las tablas del sistema (core + Stock + Encargados
-- de deposito + API de integracion + alertas + push) y los datos
-- de referencia (paises/provincias/localidades de Argentina +
-- marcas iniciales). Pensado para clonar el proyecto a un cliente
-- nuevo (hosting/carpeta/base de datos propios, mismo codigo app/).
--
-- Reemplaza y consolida, en un solo paso, lo que en acces1 se fue
-- aplicando por separado con el tiempo:
--   produccion_acces1.sql + migracion_stock.sql +
--   migracion_almacen_encargados.sql + migracion_catalogos_cuenta.sql +
--   migracion_articulos.sql + push_subscriptions.sql + alertas_columnas.sql
--   (ya con el ajuste de reset_flags_a_fecha.sql aplicado desde el inicio).
-- No incluye datos de ninguna cuenta/cliente existente.
--
-- Seguro de re-ejecutar: usa CREATE TABLE IF NOT EXISTS e INSERT IGNORE,
-- no borra ni sobrescribe nada existente.
--
-- COMO IMPORTAR (phpMyAdmin):
--   1. Crear la base de datos vacia desde el panel de hosting
--      (cPanel / Ferozo / etc.), con collation utf8mb4_general_ci.
--   2. Entrar a phpMyAdmin, seleccionar esa base.
--   3. Pestaña 'Importar' -> elegir este archivo -> Continuar.
--   4. Verificar en 'Estructura' que aparezcan ~41 tablas.
--
-- DESPUES DE IMPORTAR:
--   - Actualizar el .env de la carpeta nueva con host/usuario/password/
--     nombre reales de esta base (database.default.*), y las claves
--     propias del cliente nuevo (encryption.key, VAPID push, SMTP).
--   - Crear las carpetas writable/uploads/, writable/cache/,
--     writable/session/, writable/logs/, writable/debugbar/ con
--     permisos de escritura para el usuario del servidor web.
--   - Correr "php spark superadmin:create" (o insertar manualmente un
--     usuario con es_superadmin=1) y entrar a /superadmin para crear
--     la primera cuenta y su administrador. El resto del staff se
--     suma por invitacion (Cuentas -> Usuarios -> Invitar).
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
-- Modelo hibrido: id_cuenta NULL = catalogo base global (gestionado
-- por Superadmin), id_cuenta = X = propio de esa cuenta.
CREATE TABLE IF NOT EXISTS `marcas` (
    `id_marca`  INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta` INT(11) NULL DEFAULT NULL,
    `marca`     VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_marca`),
    UNIQUE KEY `uq_marca` (`marca`),
    KEY `idx_marcas_cuenta` (`id_cuenta`)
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
    `id_cuenta`         INT(11) NULL DEFAULT NULL,
    `nombre`            VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_tipo_accesorio`),
    UNIQUE KEY `uq_tipo_accesorio` (`nombre`),
    KEY `idx_tipoacc_cuenta` (`id_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tipo_accesorios` (`nombre`) VALUES
('Baterías'), ('Cubiertas'), ('Motor'), ('Tren delantero'), ('Otros');

CREATE TABLE IF NOT EXISTS `secciones` (
    `id_seccion` INT(11) NOT NULL AUTO_INCREMENT,
    `id_cuenta`  INT(11) NULL DEFAULT NULL,
    `nombre`     VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_seccion`),
    UNIQUE KEY `uq_seccion` (`nombre`),
    KEY `idx_secciones_cuenta` (`id_cuenta`)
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
    `email_control_enviado`      DATE NULL DEFAULT NULL,
    `email_venc_alerta_enviado`  DATE NULL DEFAULT NULL,
    `email_venc_vencido_enviado` DATE NULL DEFAULT NULL,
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
    `email_alerta_enviado`  DATE NULL DEFAULT NULL,
    `email_vencido_enviado` DATE NULL DEFAULT NULL,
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
    `email_alerta_enviado`  DATE NULL DEFAULT NULL,
    `email_vencido_enviado` DATE NULL DEFAULT NULL,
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
    `email_vencido_enviado` DATE NULL DEFAULT NULL,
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
-- API de integración con Sistema de Gestión externo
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

CREATE TABLE IF NOT EXISTS `articulos` (
    `id`           INT(11) NOT NULL AUTO_INCREMENT,
    `cuenta_id`    INT(11) NOT NULL,
    `cod_articulo` VARCHAR(14)  NOT NULL,
    `descripcion`  VARCHAR(200) NOT NULL,
    `created_at`   DATETIME NULL DEFAULT NULL,
    `updated_at`   DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_articulos_cuenta_codigo` (`cuenta_id`, `cod_articulo`),
    CONSTRAINT `fk_articulos_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id_cuenta`) ON DELETE CASCADE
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

-- ── Notificaciones push (una fila por dispositivo/navegador que
--    un usuario activó desde "Mi Perfil") ──────────────────────
CREATE TABLE IF NOT EXISTS `push_subscriptions` (
    `id`         INT(11) NOT NULL AUTO_INCREMENT,
    `id_usuario` INT(11) NOT NULL,
    `endpoint`   TEXT NOT NULL,
    `p256dh`     VARCHAR(255) NOT NULL,
    `auth`       VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_push_usuario` (`id_usuario`),
    CONSTRAINT `fk_push_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Módulo de Stock / Inventario (Productos, Categorías, Almacenes,
--    Entradas/Salidas/Transferencias) ──────────────────────────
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

-- ── Encargados de depósito: cualquier usuario de la cuenta
--    (administrador o colaborador) puede asignarse como encargado
--    de uno o varios almacenes ────────────────────────────────
CREATE TABLE IF NOT EXISTS `stock_almacen_encargados` (
    `id_almacen`  INT(11) NOT NULL,
    `id_usuario`  INT(11) NOT NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_almacen`, `id_usuario`),
    KEY `idx_encargado_usuario` (`id_usuario`),
    CONSTRAINT `fk_encargado_almacen` FOREIGN KEY (`id_almacen`) REFERENCES `stock_almacenes` (`id_almacen`) ON DELETE CASCADE,
    CONSTRAINT `fk_encargado_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DEL ESQUEMA. Después de crear las tablas:
--   1. Crear el primer superadmin (php spark superadmin:create, o INSERT
--      manual con es_superadmin=1) y usar /superadmin para crear la cuenta.
--   2. Crear la carpeta writable/uploads/ (y sus subcarpetas) con permisos
--      de escritura para fotos de usuario, adjuntos de certificados/
--      documentaciones, fotos de checklists e imágenes de productos.
-- ============================================================

-- ============================================================
-- DATOS DE REFERENCIA: Argentina (paises/provincias/localidades) + marcas
-- ============================================================

-- PAIS
INSERT IGNORE INTO `paises` (`id_pais`, `pais`) VALUES (1, 'Argentina');

-- ------------------------------------------------------------
-- PROVINCIAS (24)
-- ------------------------------------------------------------
INSERT IGNORE INTO `provincias` (`id_provincia`, `id_pais`, `provincia`) VALUES
(1,  1, 'Buenos Aires'),
(2,  1, 'Catamarca'),
(3,  1, 'Chaco'),
(4,  1, 'Chubut'),
(5,  1, 'Ciudad Autónoma de Buenos Aires'),
(6,  1, 'Córdoba'),
(7,  1, 'Corrientes'),
(8,  1, 'Entre Ríos'),
(9,  1, 'Formosa'),
(10, 1, 'Jujuy'),
(11, 1, 'La Pampa'),
(12, 1, 'La Rioja'),
(13, 1, 'Mendoza'),
(14, 1, 'Misiones'),
(15, 1, 'Neuquén'),
(16, 1, 'Río Negro'),
(17, 1, 'Salta'),
(18, 1, 'San Juan'),
(19, 1, 'San Luis'),
(20, 1, 'Santa Cruz'),
(21, 1, 'Santa Fe'),
(22, 1, 'Santiago del Estero'),
(23, 1, 'Tierra del Fuego'),
(24, 1, 'Tucumán');

-- ------------------------------------------------------------
-- LOCALIDADES PRINCIPALES POR PROVINCIA
-- ------------------------------------------------------------

-- Buenos Aires (id_provincia=1)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(1,'La Plata'),(1,'Mar del Plata'),(1,'Bahía Blanca'),(1,'Quilmes'),(1,'Lanús'),
(1,'Lomas de Zamora'),(1,'San Isidro'),(1,'Morón'),(1,'Tigre'),(1,'Vicente López'),
(1,'General San Martín'),(1,'Tres de Febrero'),(1,'Florencio Varela'),(1,'Berazategui'),
(1,'Almirante Brown'),(1,'Merlo'),(1,'Moreno'),(1,'La Matanza'),(1,'San Justo'),
(1,'Pergamino'),(1,'Tandil'),(1,'Junín'),(1,'Olavarría'),(1,'Necochea'),
(1,'San Nicolás de los Arroyos'),(1,'Campana'),(1,'Zárate'),(1,'Luján'),
(1,'Mercedes'),(1,'Azul'),(1,'Chivilcoy'),(1,'Coronel Suárez'),(1,'Pilar'),
(1,'San Fernando'),(1,'Escobar'),(1,'Bragado'),(1,'Pehuajó'),(1,'9 de Julio'),
(1,'Trenque Lauquen'),(1,'Dolores'),(1,'Chascomús'),(1,'Lobos'),(1,'Bolívar');

-- Catamarca (id_provincia=2)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(2,'San Fernando del Valle de Catamarca'),(2,'San Isidro'),(2,'Santa Rosa'),
(2,'Andalgalá'),(2,'Belén'),(2,'Tinogasta'),(2,'Capayán'),(2,'Recreo'),
(2,'Huillapima'),(2,'Fray Mamerto Esquiú');

-- Chaco (id_provincia=3)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(3,'Resistencia'),(3,'Barranqueras'),(3,'Fontana'),(3,'Presidencia Roque Sáenz Peña'),
(3,'Villa Ángela'),(3,'Charata'),(3,'General Pinedo'),(3,'Las Breñas'),
(3,'Quitilipi'),(3,'Puerto Tirol'),(3,'Campo Largo');

-- Chubut (id_provincia=4)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(4,'Rawson'),(4,'Comodoro Rivadavia'),(4,'Trelew'),(4,'Puerto Madryn'),(4,'Esquel'),
(4,'Río Gallegos'),(4,'Sarmiento'),(4,'Gaiman'),(4,'Dolavon'),(4,'Rada Tilly');

-- CABA (id_provincia=5)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(5,'Buenos Aires'),(5,'Palermo'),(5,'Belgrano'),(5,'Caballito'),(5,'San Telmo'),
(5,'Recoleta'),(5,'Flores'),(5,'Villa Urquiza'),(5,'Almagro'),(5,'Boedo'),
(5,'Parque Patricios'),(5,'La Boca'),(5,'Monserrat'),(5,'San Nicolás'),
(5,'Puerto Madero'),(5,'Retiro'),(5,'Villa Crespo'),(5,'Chacarita'),
(5,'Devoto'),(5,'Saavedra');

-- Córdoba (id_provincia=6)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(6,'Córdoba'),(6,'Villa Carlos Paz'),(6,'Río Cuarto'),(6,'San Francisco'),
(6,'Villa María'),(6,'Alta Gracia'),(6,'Cosquín'),(6,'La Falda'),(6,'Cruz del Eje'),
(6,'Río Tercero'),(6,'Marcos Juárez'),(6,'Bell Ville'),(6,'Jesús María'),
(6,'Unquillo'),(6,'Río Ceballos'),(6,'Oncativo'),(6,'Villa del Totoral'),
(6,'Leones'),(6,'Laboulaye'),(6,'Arroyito');

-- Corrientes (id_provincia=7)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(7,'Corrientes'),(7,'Goya'),(7,'Paso de los Libres'),(7,'Curuzú Cuatiá'),
(7,'Mercedes'),(7,'Bella Vista'),(7,'Santo Tomé'),(7,'Ituzaingó'),
(7,'Esquina'),(7,'Monte Caseros');

-- Entre Ríos (id_provincia=8)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(8,'Paraná'),(8,'Concordia'),(8,'Gualeguaychú'),(8,'Concepción del Uruguay'),
(8,'Gualeguay'),(8,'Villaguay'),(8,'La Paz'),(8,'Federación'),(8,'Colón'),
(8,'Victoria'),(8,'Diamante'),(8,'Rosario del Tala');

-- Formosa (id_provincia=9)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(9,'Formosa'),(9,'Clorinda'),(9,'Pirané'),(9,'General Mosconi'),(9,'Las Lomitas'),
(9,'Ibarreta'),(9,'Ingeniero Juárez'),(9,'El Colorado');

-- Jujuy (id_provincia=10)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(10,'San Salvador de Jujuy'),(10,'San Pedro de Jujuy'),(10,'Palpalá'),(10,'Libertador General San Martín'),
(10,'Perico'),(10,'Tilcara'),(10,'Humahuaca'),(10,'La Quiaca'),(10,'Abra Pampa'),
(10,'Fraile Pintado');

-- La Pampa (id_provincia=11)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(11,'Santa Rosa'),(11,'General Pico'),(11,'Toay'),(11,'Realicó'),(11,'Eduardo Castex'),
(11,'General Acha'),(11,'Victorica'),(11,'Guatraché'),(11,'Catriló'),(11,'25 de Mayo');

-- La Rioja (id_provincia=12)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(12,'La Rioja'),(12,'Chilecito'),(12,'Aimogasta'),(12,'Chamical'),(12,'Chepes'),
(12,'Vinchina'),(12,'Villa Unión'),(12,'Famatina'),(12,'Nonogasta');

-- Mendoza (id_provincia=13)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(13,'Mendoza'),(13,'San Rafael'),(13,'Godoy Cruz'),(13,'Las Heras'),(13,'Maipú'),
(13,'Luján de Cuyo'),(13,'Guaymallén'),(13,'General Alvear'),(13,'Rivadavia'),
(13,'Junín'),(13,'Malargüe'),(13,'Tupungato'),(13,'La Paz'),(13,'San Martín');

-- Misiones (id_provincia=14)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(14,'Posadas'),(14,'Oberá'),(14,'Eldorado'),(14,'Puerto Iguazú'),(14,'Apóstoles'),
(14,'Leandro N. Alem'),(14,'Jardín América'),(14,'San Vicente'),(14,'Aristóbulo del Valle'),
(14,'Montecarlo'),(14,'Campo Grande'),(14,'Puerto Rico');

-- Neuquén (id_provincia=15)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(15,'Neuquén'),(15,'Cipolletti'),(15,'Zapala'),(15,'Cutral-Có'),(15,'Plaza Huincul'),
(15,'San Martín de los Andes'),(15,'Villa La Angostura'),(15,'Junín de los Andes'),
(15,'Centenario'),(15,'Plottier'),(15,'Chos Malal'),(15,'Rincón de los Sauces');

-- Río Negro (id_provincia=16)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(16,'Viedma'),(16,'San Carlos de Bariloche'),(16,'General Roca'),(16,'Cipolletti'),
(16,'Allen'),(16,'Ingeniero Jacobacci'),(16,'El Bolsón'),(16,'Cinco Saltos'),
(16,'Catriel'),(16,'Las Grutas'),(16,'Sierra Grande'),(16,'Choele Choel');

-- Salta (id_provincia=17)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(17,'Salta'),(17,'San Ramón de la Nueva Orán'),(17,'Tartagal'),(17,'General Güemes'),
(17,'Embarcación'),(17,'Metán'),(17,'Cafayate'),(17,'Rosario de la Frontera'),
(17,'Rivadavia'),(17,'Salvador Mazza'),(17,'Aguaray'),(17,'Joaquín V. González');

-- San Juan (id_provincia=18) — 19 departamentos
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(18,'San Juan'),(18,'Rivadavia'),(18,'Caucete'),(18,'Santa Lucía'),(18,'Pocito'),
(18,'Rawson'),(18,'Chimbas'),(18,'9 de Julio'),(18,'Albardón'),(18,'Iglesia'),
(18,'Jáchal'),(18,'Calingasta'),(18,'Valle Fértil'),(18,'Sarmiento'),(18,'25 de Mayo'),
(18,'Ullum'),(18,'Zonda'),(18,'Angaco'),(18,'San Martín');

-- San Luis (id_provincia=19)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(19,'San Luis'),(19,'Villa Mercedes'),(19,'Merlo'),(19,'Río Cuarto'),(19,'Concarán'),
(19,'La Toma'),(19,'Arizona'),(19,'Juan Martín de Pueyrredón'),(19,'Alto Pelado');

-- Santa Cruz (id_provincia=20)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(20,'Río Gallegos'),(20,'Caleta Olivia'),(20,'Pico Truncado'),(20,'Las Heras'),
(20,'Puerto Deseado'),(20,'Perito Moreno'),(20,'El Calafate'),(20,'El Chaltén'),
(20,'Los Antiguos'),(20,'Puerto San Julián');

-- Santa Fe (id_provincia=21)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(21,'Santa Fe'),(21,'Rosario'),(21,'Rafaela'),(21,'Venado Tuerto'),(21,'Villa Constitución'),
(21,'San Lorenzo'),(21,'Reconquista'),(21,'Esperanza'),(21,'Casilda'),(21,'Cañada de Gómez'),
(21,'Firmat'),(21,'Rufino'),(21,'Vera'),(21,'Santo Tomé'),(21,'Gálvez'),
(21,'Sunchales'),(21,'Villada'),(21,'Las Rosas'),(21,'San Jorge'),(21,'Arroyo Seco');

-- Santiago del Estero (id_provincia=22)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(22,'Santiago del Estero'),(22,'La Banda'),(22,'Termas de Río Hondo'),(22,'Frías'),
(22,'Añatuya'),(22,'Loreto'),(22,'Clodomira'),(22,'Suncho Corral'),(22,'Villa Atamisqui'),
(22,'Quimilí'),(22,'Monte Quemado');

-- Tierra del Fuego (id_provincia=23)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(23,'Ushuaia'),(23,'Río Grande'),(23,'Tolhuin'),(23,'Puerto Almanza');

-- Tucumán (id_provincia=24)
INSERT IGNORE INTO `localidades` (`id_provincia`, `localidad`) VALUES
(24,'San Miguel de Tucumán'),(24,'Tafí Viejo'),(24,'Concepción'),(24,'Yerba Buena'),
(24,'Banda del Río Salí'),(24,'Famailla'),(24,'Monteros'),(24,'Aguilares'),
(24,'Lules'),(24,'Alderetes'),(24,'Bella Vista'),(24,'Simoca'),
(24,'Graneros'),(24,'Juan Bautista Alberdi'),(24,'Chicligasta');

-- ------------------------------------------------------------
-- MARCAS INICIALES (pueden agregarse mas desde el CRUD)
-- ------------------------------------------------------------
INSERT IGNORE INTO `marcas` (`marca`) VALUES
('Ford'),('Toyota'),('Volkswagen'),('Chevrolet'),('Renault'),('Peugeot'),
('Fiat'),('Citroen'),('Honda'),('Nissan'),('Hyundai'),('Kia'),
('Mercedez-Benz'),('Volvo'),('Scania'),('Iveco'),('Man'),('DAF'),
('Caterpillar'),('John Deere'),('Komatsu'),('Bosch'),('Continental'),
('Michelin'),('Bridgestone'),('Goodyear'),('Pirelli'),('Firestone'),
('Exide'),('Varta'),('Yuasa'),('Banner'),('Delphi'),('NGK'),
('Genérico'),('Sin Marca');
