-- Recuperación de cuenta por código enviado al correo.
-- Ejecutar una vez sobre la base `cns_sistema_v2` (phpMyAdmin > SQL).
-- Nota: si no la ejecutas, el sistema crea esta tabla automáticamente la primera vez
-- que alguien usa "¿Olvidaste tu contraseña?" (siempre que el usuario de MySQL pueda crear tablas).

CREATE TABLE IF NOT EXISTS `recuperacion_clave` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` int(10) UNSIGNED NOT NULL,
  `codigo_hash` varchar(255) NOT NULL,          -- el código NUNCA se guarda en claro
  `expira_ts` int(10) UNSIGNED NOT NULL,        -- unix time en que vence el código
  `creado_ts` int(10) UNSIGNED NOT NULL,        -- unix time en que se generó
  `intentos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `usado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_recuperacion_usuario` (`usuario_id`, `usado`),
  CONSTRAINT `fk_recuperacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
