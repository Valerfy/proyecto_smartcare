-- =====================================================================
-- Migración: flujo de "Citas reasignadas" (el médico acepta o rechaza)
-- Ejecutar una sola vez en la base de datos del sistema.
-- (La aplicación también intenta crear esto sola al usarse, pero si el
--  usuario de MySQL no tiene permiso ALTER, ejecuta este archivo.)
-- =====================================================================

-- 1) Nuevo estado de cita
INSERT INTO estado_cita (nombre)
SELECT 'pendiente_aceptacion' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM estado_cita WHERE nombre = 'pendiente_aceptacion');

-- 2) Guardar el médico y el estado anteriores, para poder devolver la cita
--    si el médico nuevo la rechaza (medico_id no admite NULL).
ALTER TABLE cita
  ADD COLUMN IF NOT EXISTS medico_anterior_id INT UNSIGNED NULL AFTER medico_id,
  ADD COLUMN IF NOT EXISTS estado_anterior_id TINYINT UNSIGNED NULL AFTER medico_anterior_id;

-- 3) Notificaciones para el administrador (respuesta del médico a una reasignación)
CREATE TABLE IF NOT EXISTS notificacion_admin (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cita_id   INT UNSIGNED NULL,
  tipo      VARCHAR(20)  NOT NULL DEFAULT 'info',
  titulo    VARCHAR(150) NOT NULL,
  mensaje   TEXT NULL,
  leida     TINYINT(1)   NOT NULL DEFAULT 0,
  creado_en TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_admin_leida (leida, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
