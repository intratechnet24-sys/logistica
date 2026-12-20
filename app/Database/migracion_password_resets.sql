-- ============================================================
-- Recuperación de contraseña ("olvidé mi contraseña") en el login.
-- Mismo patrón que `invitaciones` (token + ventana de validez), pero con
-- ventana mucho más corta (1 hora) por ser un flujo de seguridad de cuenta,
-- no de onboarding. Tabla nueva, re-ejecutable, no toca nada existente.
-- ============================================================

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id_reset`   INT(11) NOT NULL AUTO_INCREMENT,
    `id_usuario` INT(11) NOT NULL,
    `token`      VARCHAR(64) NOT NULL,
    `estado`     ENUM('pendiente','usado') NOT NULL DEFAULT 'pendiente',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_reset`),
    UNIQUE KEY `uq_pwreset_token` (`token`),
    KEY `idx_pwreset_usuario` (`id_usuario`),
    CONSTRAINT `fk_pwreset_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
