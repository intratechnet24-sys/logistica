-- Columnas anti-duplicado para el sistema de alertas por email (una sola vez).
-- Necesarias para app/Commands/EnviarAlertas.php

ALTER TABLE componentes
  ADD COLUMN email_control_enviado      TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN email_venc_alerta_enviado  TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN email_venc_vencido_enviado TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE certificados
  ADD COLUMN email_alerta_enviado  TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN email_vencido_enviado TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE documentaciones
  ADD COLUMN email_alerta_enviado  TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN email_vencido_enviado TINYINT(1) NOT NULL DEFAULT 0;
