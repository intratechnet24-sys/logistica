-- Resetea los flags de alerta SOLO para la cuenta "Empresa de prueba", para poder
-- re-testear el digest de alertas sin esperar a que aparezcan vencimientos nuevos
-- o a que pase un día (ahora el sistema avisa como máximo una vez por día).
-- No hace falta correr esto en uso normal de producción.

UPDATE documentaciones SET email_alerta_enviado = NULL, email_vencido_enviado = NULL
  WHERE id_cuenta = (SELECT id_cuenta FROM cuentas WHERE nombre_cuenta = 'Empresa de prueba');

UPDATE certificados cert
  JOIN componentes c ON c.id_componente = cert.id_componente
  SET cert.email_alerta_enviado = NULL, cert.email_vencido_enviado = NULL
  WHERE c.id_cuenta = (SELECT id_cuenta FROM cuentas WHERE nombre_cuenta = 'Empresa de prueba');

UPDATE componentes SET email_control_enviado = NULL, email_venc_alerta_enviado = NULL, email_venc_vencido_enviado = NULL
  WHERE id_cuenta = (SELECT id_cuenta FROM cuentas WHERE nombre_cuenta = 'Empresa de prueba');

UPDATE servicios SET email_alerta_enviado = NULL, email_vencido_enviado = NULL
  WHERE id_cuenta = (SELECT id_cuenta FROM cuentas WHERE nombre_cuenta = 'Empresa de prueba');
