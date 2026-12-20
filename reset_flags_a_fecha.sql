-- Cambia las columnas de "ya avisado" de flag fijo (0/1, una sola vez para siempre)
-- a fecha del último aviso (NULL = nunca avisado). Con esto el sistema vuelve a
-- avisar una vez por día mientras la alerta siga pendiente, en vez de una sola
-- vez para siempre por estado.
--
-- Se recrean las columnas (drop + add) en vez de convertir el tipo in-place para
-- evitar problemas de conversión 0/1 -> DATE en modo estricto de MySQL. Se pierde
-- el historial de "ya avisado" (a lo sumo se repite un aviso una vez más), no hay
-- otro dato que preservar.

ALTER TABLE componentes
  DROP COLUMN email_control_enviado,
  DROP COLUMN email_venc_alerta_enviado,
  DROP COLUMN email_venc_vencido_enviado;
ALTER TABLE componentes
  ADD COLUMN email_control_enviado      DATE NULL DEFAULT NULL,
  ADD COLUMN email_venc_alerta_enviado  DATE NULL DEFAULT NULL,
  ADD COLUMN email_venc_vencido_enviado DATE NULL DEFAULT NULL;

ALTER TABLE certificados
  DROP COLUMN email_alerta_enviado,
  DROP COLUMN email_vencido_enviado;
ALTER TABLE certificados
  ADD COLUMN email_alerta_enviado  DATE NULL DEFAULT NULL,
  ADD COLUMN email_vencido_enviado DATE NULL DEFAULT NULL;

ALTER TABLE documentaciones
  DROP COLUMN email_alerta_enviado,
  DROP COLUMN email_vencido_enviado;
ALTER TABLE documentaciones
  ADD COLUMN email_alerta_enviado  DATE NULL DEFAULT NULL,
  ADD COLUMN email_vencido_enviado DATE NULL DEFAULT NULL;

-- servicios.email_alerta_enviado ya era DATE. Solo hace falta unificar el tipo
-- de email_vencido_enviado (era 0/1 fijo).
ALTER TABLE servicios
  DROP COLUMN email_vencido_enviado;
ALTER TABLE servicios
  ADD COLUMN email_vencido_enviado DATE NULL DEFAULT NULL;
