-- Foto de perfil para Personal (una sola vez).
-- Necesaria para app/Controllers/Personal.php (subida de foto opcional).

ALTER TABLE personal
  ADD COLUMN foto VARCHAR(255) NULL DEFAULT NULL AFTER email;
