-- Tabla para las suscripciones de notificaciones push (una fila por dispositivo/navegador
-- que un usuario activó desde "Mi Perfil"). Necesaria para app/Models/PushSubscriptionModel.php

CREATE TABLE push_subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  endpoint TEXT NOT NULL,
  p256dh VARCHAR(255) NOT NULL,
  auth VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_id_usuario (id_usuario)
);
