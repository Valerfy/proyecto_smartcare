CREATE TABLE tratamiento (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  paciente_id INT UNSIGNED NOT NULL,
  medico_id   INT UNSIGNED NOT NULL,
  cita_id     INT UNSIGNED NULL,                 -- consulta donde se inició
  descripcion VARCHAR(300) NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin_prevista DATE NULL,
  proximo_control DATE NULL,
  estado ENUM('activo','completado','suspendido') NOT NULL DEFAULT 'activo',
  motivo_cierre VARCHAR(255) NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (paciente_id) REFERENCES usuario(id),
  FOREIGN KEY (medico_id)   REFERENCES usuario(id),
  CHECK (fecha_fin_prevista IS NULL OR fecha_fin_prevista >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seguimiento_tratamiento (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tratamiento_id INT UNSIGNED NOT NULL,
  medico_id INT UNSIGNED NOT NULL,
  evolucion ENUM('mejora','estable','empeora') NOT NULL,
  nota TEXT NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tratamiento_id) REFERENCES tratamiento(id) ON DELETE CASCADE,
  FOREIGN KEY (medico_id) REFERENCES usuario(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;