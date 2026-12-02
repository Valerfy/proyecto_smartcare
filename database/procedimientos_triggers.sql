-- =====================================================================
--  SMARTCARE CNS  ·  Procedimientos almacenados y Triggers
--  Evaluación procesual (EDA / Base de Datos 2)
--
--  CÓMO IMPORTARLO
--    1) Importa primero  database/cns_sistema_v2.sql
--    2) Selecciona la base `cns_sistema_v2` en phpMyAdmin
--    3) Pestaña "Importar" -> elige ESTE archivo -> Continuar
--    (es re-ejecutable: usa DROP ... IF EXISTS / IF NOT EXISTS)
--
--  CONTENIDO
--    A. Tablas nuevas ........ auditoria, resumen_medico
--    B. Índices de optimización
--    C. Procedimientos almacenados (11)
--    D. Triggers de AUDITORÍA (12)  -> usuario, cita, historial, receta
--    E. Triggers de OPTIMIZACIÓN (4) -> cita y medico mantienen resumen_medico
--    F. Carga inicial del resumen
--
--  Requiere MariaDB 10.4+ (XAMPP 8.2.12) o MySQL 5.7+.
-- =====================================================================

SET NAMES utf8mb4;

-- =====================================================================
--  A. TABLAS NUEVAS
-- =====================================================================

-- Bitácora de auditoría: la llenan los triggers, nunca la aplicación.
-- No tiene llaves foráneas a propósito: el registro debe sobrevivir
-- aunque el usuario o la cita auditada sean eliminados.
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tabla`            VARCHAR(40)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `operacion`        ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  `registro_id`      VARCHAR(40)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `datos_anteriores` LONGTEXT     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `datos_nuevos`     LONGTEXT     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_app_id`   INT UNSIGNED DEFAULT NULL,
  `ip_cliente`       VARCHAR(45)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_bd`       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha`            TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aud_tabla_fecha` (`tabla`, `fecha`),
  KEY `idx_aud_usuario`     (`usuario_app_id`),
  KEY `idx_aud_fecha`       (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resumen precalculado de citas por médico (lo mantienen los triggers de
-- optimización). Evita recorrer toda la tabla `cita` con COUNT/GROUP BY.
CREATE TABLE IF NOT EXISTS `resumen_medico` (
  `medico_id`            INT UNSIGNED NOT NULL,
  `total_citas`          INT NOT NULL DEFAULT 0,
  `pendientes`           INT NOT NULL DEFAULT 0,
  `confirmadas`          INT NOT NULL DEFAULT 0,
  `completadas`          INT NOT NULL DEFAULT 0,
  `canceladas`           INT NOT NULL DEFAULT 0,
  `ultima_actualizacion` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`medico_id`),
  CONSTRAINT `fk_resumen_medico` FOREIGN KEY (`medico_id`) REFERENCES `medico` (`usuario_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  B. ÍNDICES DE OPTIMIZACIÓN
-- =====================================================================
CREATE INDEX IF NOT EXISTS `idx_cita_paciente_estado` ON `cita` (`paciente_id`, `estado_cita_id`);
CREATE INDEX IF NOT EXISTS `idx_cita_estado_fecha`    ON `cita` (`estado_cita_id`, `fecha`);
CREATE INDEX IF NOT EXISTS `idx_usuario_rol_estado`   ON `usuario` (`rol_id`, `estado`);

-- =====================================================================
--  C. PROCEDIMIENTOS ALMACENADOS
-- =====================================================================
DROP PROCEDURE IF EXISTS sp_registrar_auditoria;
DROP PROCEDURE IF EXISTS sp_ajustar_resumen_medico;
DROP PROCEDURE IF EXISTS sp_reconstruir_resumen_medico;
DROP PROCEDURE IF EXISTS sp_agendar_cita;
DROP PROCEDURE IF EXISTS sp_cancelar_cita;
DROP PROCEDURE IF EXISTS sp_cambiar_estado_cita;
DROP PROCEDURE IF EXISTS sp_registrar_usuario;
DROP PROCEDURE IF EXISTS sp_cambiar_estado_usuario;
DROP PROCEDURE IF EXISTS sp_reporte_citas;
DROP PROCEDURE IF EXISTS sp_resumen_sistema;
DROP PROCEDURE IF EXISTS sp_listar_auditoria;

DELIMITER $$

-- ---------------------------------------------------------------------
-- 1. sp_registrar_auditoria  (interno: lo llaman los triggers de auditoría)
--    Inserta una fila en `auditoria` con quién (usuario de la app, tomado de
--    la variable de sesión @app_usuario_id que fija config/conexion.php),
--    desde qué IP y con qué usuario de MySQL.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_auditoria(
    IN p_tabla       VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_operacion   VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_registro_id VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_anteriores  LONGTEXT    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_nuevos      LONGTEXT    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
    INSERT INTO auditoria
        (tabla, operacion, registro_id, datos_anteriores, datos_nuevos,
         usuario_app_id, ip_cliente, usuario_bd)
    VALUES
        (p_tabla, p_operacion, p_registro_id, p_anteriores, p_nuevos,
         @app_usuario_id, @app_ip, USER());
END$$

-- ---------------------------------------------------------------------
-- 2. sp_ajustar_resumen_medico  (interno: lo llaman los triggers de optimización)
--    Suma (+1) o resta (-1) una cita al contador del médico según su estado.
--    Si el médico aún no tiene fila en resumen_medico, la crea.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_ajustar_resumen_medico(
    IN p_medico_id INT UNSIGNED,
    IN p_estado_id TINYINT UNSIGNED,
    IN p_delta     INT
)
BEGIN
    DECLARE v_estado VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SELECT nombre INTO v_estado FROM estado_cita WHERE id = p_estado_id;

    INSERT IGNORE INTO resumen_medico (medico_id) VALUES (p_medico_id);

    UPDATE resumen_medico
    SET total_citas = total_citas + p_delta,
        pendientes  = pendientes  + IF(v_estado = 'pendiente',  p_delta, 0),
        confirmadas = confirmadas + IF(v_estado = 'confirmada', p_delta, 0),
        completadas = completadas + IF(v_estado = 'completada', p_delta, 0),
        canceladas  = canceladas  + IF(v_estado = 'cancelada',  p_delta, 0)
    WHERE medico_id = p_medico_id;
END$$

-- ---------------------------------------------------------------------
-- 3. sp_reconstruir_resumen_medico
--    Recalcula todo resumen_medico desde la tabla `cita` (carga inicial o
--    reparación si alguien modificó datos con los triggers desactivados).
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_reconstruir_resumen_medico()
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    DELETE FROM resumen_medico;

    INSERT INTO resumen_medico (medico_id, total_citas, pendientes, confirmadas, completadas, canceladas)
    SELECT m.usuario_id,
           COUNT(c.id),
           COALESCE(SUM(ec.nombre = 'pendiente'),  0),
           COALESCE(SUM(ec.nombre = 'confirmada'), 0),
           COALESCE(SUM(ec.nombre = 'completada'), 0),
           COALESCE(SUM(ec.nombre = 'cancelada'),  0)
    FROM medico m
    LEFT JOIN cita c         ON c.medico_id = m.usuario_id
    LEFT JOIN estado_cita ec ON ec.id = c.estado_cita_id
    GROUP BY m.usuario_id;

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 4. sp_agendar_cita
--    Agenda una cita completa: valida que existan paciente y médico, que
--    ninguno tenga otra cita activa a esa hora, libera citas CANCELADAS que
--    ocupaban el mismo horario y inserta la nueva cita como 'pendiente'.
--    OUT p_resultado: ok | paciente_invalido | medico_invalido |
--                     medico_ocupado | paciente_ocupado | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_agendar_cita(
    IN  p_paciente_id     INT UNSIGNED,
    IN  p_medico_id       INT UNSIGNED,
    IN  p_fecha           DATE,
    IN  p_hora            TIME,
    IN  p_motivo          VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_recepcionista_id INT UNSIGNED,
    OUT p_cita_id         INT UNSIGNED,
    OUT p_resultado       VARCHAR(30)
)
proc: BEGIN
    DECLARE v_pendiente TINYINT UNSIGNED;
    DECLARE v_existe    INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 @agendar_error = MESSAGE_TEXT;
        ROLLBACK;
        SET p_cita_id   = NULL;
        SET p_resultado = 'error';
    END;

    SET p_cita_id   = NULL;
    SET p_resultado = 'error';

    SELECT COUNT(*) INTO v_existe FROM paciente WHERE usuario_id = p_paciente_id;
    IF v_existe = 0 THEN
        SET p_resultado = 'paciente_invalido';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe FROM medico WHERE usuario_id = p_medico_id;
    IF v_existe = 0 THEN
        SET p_resultado = 'medico_invalido';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.medico_id = p_medico_id AND c.fecha = p_fecha AND c.hora = p_hora
      AND ec.nombre <> 'cancelada';
    IF v_existe > 0 THEN
        SET p_resultado = 'medico_ocupado';
        LEAVE proc;
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM cita c JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.paciente_id = p_paciente_id AND c.fecha = p_fecha AND c.hora = p_hora
      AND ec.nombre <> 'cancelada';
    IF v_existe > 0 THEN
        SET p_resultado = 'paciente_ocupado';
        LEAVE proc;
    END IF;

    SELECT id INTO v_pendiente FROM estado_cita WHERE nombre = 'pendiente';

    START TRANSACTION;

    -- Las citas canceladas siguen ocupando el índice único (médico/paciente,
    -- fecha, hora); se eliminan para poder reutilizar el horario.
    DELETE c FROM cita c
    JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE ec.nombre = 'cancelada'
      AND c.fecha = p_fecha AND c.hora = p_hora
      AND (c.medico_id = p_medico_id OR c.paciente_id = p_paciente_id);

    INSERT INTO cita (paciente_id, medico_id, recepcionista_id, estado_cita_id, fecha, hora, motivo)
    VALUES (p_paciente_id, p_medico_id, p_recepcionista_id, v_pendiente,
            p_fecha, p_hora, NULLIF(p_motivo, ''));

    SET p_cita_id   = LAST_INSERT_ID();
    SET p_resultado = 'ok';

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 5. sp_cancelar_cita
--    Cancela la cita de un paciente solo si está pendiente/confirmada y
--    todavía está dentro de la ventana de cancelación (en segundos).
--    OUT p_resultado: ok | no_cancelable | expirada | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cancelar_cita(
    IN  p_cita_id     INT UNSIGNED,
    IN  p_paciente_id INT UNSIGNED,
    IN  p_ventana_seg INT,
    OUT p_resultado   VARCHAR(20)
)
BEGIN
    DECLARE v_estado        VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL;
    DECLARE v_transcurridos INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 @cancelar_error = MESSAGE_TEXT;
        SET p_resultado = 'error';
    END;

    SELECT ec.nombre, TIMESTAMPDIFF(SECOND, c.creado_en, NOW())
      INTO v_estado, v_transcurridos
    FROM cita c
    JOIN estado_cita ec ON ec.id = c.estado_cita_id
    WHERE c.id = p_cita_id AND c.paciente_id = p_paciente_id;

    IF v_estado IS NULL OR v_estado NOT IN ('pendiente', 'confirmada') THEN
        SET p_resultado = 'no_cancelable';
    ELSEIF v_transcurridos > p_ventana_seg THEN
        SET p_resultado = 'expirada';
    ELSE
        UPDATE cita
        SET estado_cita_id = (SELECT id FROM estado_cita WHERE nombre = 'cancelada')
        WHERE id = p_cita_id AND paciente_id = p_paciente_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 6. sp_cambiar_estado_cita
--    Cambia el estado de una cita por nombre (pendiente, confirmada,
--    completada, cancelada).
--    OUT p_resultado: ok | estado_invalido | no_encontrada | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cambiar_estado_cita(
    IN  p_cita_id   INT UNSIGNED,
    IN  p_estado    VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    OUT p_resultado VARCHAR(20)
)
BEGIN
    DECLARE v_estado_id TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_existe    INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_resultado = 'error';
    END;

    SELECT id INTO v_estado_id FROM estado_cita WHERE nombre = p_estado;
    SELECT COUNT(*) INTO v_existe FROM cita WHERE id = p_cita_id;

    IF v_estado_id IS NULL THEN
        SET p_resultado = 'estado_invalido';
    ELSEIF v_existe = 0 THEN
        SET p_resultado = 'no_encontrada';
    ELSE
        UPDATE cita SET estado_cita_id = v_estado_id WHERE id = p_cita_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 7. sp_registrar_usuario
--    Crea el usuario y su perfil según el rol (paciente / medico /
--    recepcionista / administrador) en UNA transacción. La contraseña llega
--    ya cifrada (password_hash de PHP). Si hay un error (CI/correo/matrícula
--    duplicados, etc.) revierte todo y relanza el error original (RESIGNAL)
--    para que el backend muestre el mensaje correspondiente.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_registrar_usuario(
    IN  p_nombre          VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_paterno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ap_materno      VARCHAR(80)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ci              VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_telefono        VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_correo          VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_clave_hash      VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_fecha_nac       DATE,
    IN  p_direccion       VARCHAR(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_matricula       VARCHAR(30)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_ocupacion       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_foto            VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_rol             VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN  p_especialidad_id TINYINT UNSIGNED,
    OUT p_usuario_id      INT UNSIGNED
)
BEGIN
    DECLARE v_rol_id TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_ocupacion_id SMALLINT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_usuario_id = NULL;

    SELECT id INTO v_rol_id FROM rol WHERE nombre = p_rol;
    IF v_rol_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rol inválido.';
    END IF;
    IF p_rol = 'medico' AND p_especialidad_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un médico necesita especialidad.';
    END IF;

    START TRANSACTION;

    INSERT INTO usuario
        (rol_id, ci, nombre, ap_paterno, ap_materno, correo, clave, telefono, fecha_nac, direccion, foto, estado)
    VALUES
        (v_rol_id, p_ci, p_nombre, p_ap_paterno, NULLIF(TRIM(p_ap_materno), ''), p_correo, p_clave_hash, p_telefono,
         p_fecha_nac, p_direccion, p_foto, 1);

    SET p_usuario_id = LAST_INSERT_ID();

    IF p_rol = 'paciente' THEN
        IF NULLIF(TRIM(p_ocupacion), '') IS NOT NULL THEN
            INSERT IGNORE INTO ocupacion (nombre) VALUES (TRIM(p_ocupacion));
            SELECT id INTO v_ocupacion_id FROM ocupacion WHERE nombre = TRIM(p_ocupacion);
        END IF;
        INSERT INTO paciente (usuario_id, ocupacion_id) VALUES (p_usuario_id, v_ocupacion_id);
    ELSEIF p_rol = 'medico' THEN
        INSERT INTO medico (usuario_id, especialidad_id, matricula)
        VALUES (p_usuario_id, p_especialidad_id, NULLIF(p_matricula, ''));
    ELSEIF p_rol = 'recepcionista' THEN
        INSERT INTO recepcionista (usuario_id) VALUES (p_usuario_id);
    ELSEIF p_rol = 'administrador' THEN
        INSERT INTO administrador (usuario_id) VALUES (p_usuario_id);
    END IF;

    COMMIT;
END$$

-- ---------------------------------------------------------------------
-- 8. sp_cambiar_estado_usuario
--    Activa (1) o desactiva (0) una cuenta.
--    OUT p_resultado: ok | estado_invalido | no_encontrado | error
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_cambiar_estado_usuario(
    IN  p_usuario_id INT UNSIGNED,
    IN  p_estado     TINYINT,
    OUT p_resultado  VARCHAR(20)
)
BEGIN
    DECLARE v_existe INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_resultado = 'error';
    END;

    SELECT COUNT(*) INTO v_existe FROM usuario WHERE id = p_usuario_id;

    IF p_estado NOT IN (0, 1) THEN
        SET p_resultado = 'estado_invalido';
    ELSEIF v_existe = 0 THEN
        SET p_resultado = 'no_encontrado';
    ELSE
        UPDATE usuario SET estado = p_estado WHERE id = p_usuario_id;
        SET p_resultado = 'ok';
    END IF;
END$$

-- ---------------------------------------------------------------------
-- 9. sp_reporte_citas
--    Reporte de citas con filtros opcionales (NULL = sin filtro).
--    Devuelve un conjunto de resultados.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_reporte_citas(
    IN p_desde     DATE,
    IN p_hasta     DATE,
    IN p_medico_id INT UNSIGNED,
    IN p_estado    VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
    SELECT v.cita_id,
           v.fecha,
           v.hora,
           v.estado,
           CONCAT(v.paciente_nombre, ' ', v.paciente_apellido)      AS paciente,
           v.paciente_ci                                            AS ci,
           CONCAT('Dr(a). ', v.medico_nombre, ' ', v.medico_apellido) AS medico,
           v.especialidad,
           v.costo_consulta,
           v.motivo
    FROM vw_citas_detalle v
    WHERE (p_desde     IS NULL OR v.fecha >= p_desde)
      AND (p_hasta     IS NULL OR v.fecha <= p_hasta)
      AND (p_medico_id IS NULL OR v.medico_id = p_medico_id)
      AND (p_estado    IS NULL OR p_estado = '' OR v.estado = p_estado)
    ORDER BY v.fecha DESC, v.hora DESC;
END$$

-- ---------------------------------------------------------------------
-- 10. sp_resumen_sistema
--     Una sola fila con los indicadores generales. Las cifras de citas salen
--     de resumen_medico (precalculado por triggers), no de recorrer `cita`.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_resumen_sistema()
BEGIN
    SELECT
        (SELECT COUNT(*) FROM usuario WHERE estado = 1)                     AS usuarios_activos,
        (SELECT COUNT(*) FROM paciente)                                     AS pacientes,
        (SELECT COUNT(*) FROM medico)                                       AS medicos,
        (SELECT COALESCE(SUM(total_citas), 0) FROM resumen_medico)          AS citas_total,
        (SELECT COALESCE(SUM(pendientes),  0) FROM resumen_medico)          AS citas_pendientes,
        (SELECT COALESCE(SUM(completadas), 0) FROM resumen_medico)          AS citas_completadas,
        (SELECT COALESCE(SUM(canceladas),  0) FROM resumen_medico)          AS citas_canceladas,
        (SELECT COUNT(*) FROM auditoria)                                    AS eventos_auditoria;
END$$

-- ---------------------------------------------------------------------
-- 11. sp_listar_auditoria
--     Consulta la bitácora con filtros opcionales (NULL = sin filtro).
--     p_limite acota la cantidad de filas devueltas.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_listar_auditoria(
    IN p_tabla      VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_operacion  VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_usuario_id INT UNSIGNED,
    IN p_desde      DATE,
    IN p_hasta      DATE,
    IN p_limite     INT
)
BEGIN
    SELECT a.id, a.tabla, a.operacion, a.registro_id,
           a.datos_anteriores, a.datos_nuevos,
           a.usuario_app_id,
           CONCAT(u.nombre, ' ', u.apellido) AS usuario_nombre,
           r.nombre                          AS usuario_rol,
           a.ip_cliente, a.usuario_bd, a.fecha
    FROM auditoria a
    LEFT JOIN usuario u ON u.id = a.usuario_app_id
    LEFT JOIN rol r     ON r.id = u.rol_id
    WHERE (p_tabla      IS NULL OR p_tabla     = '' OR a.tabla     = p_tabla)
      AND (p_operacion  IS NULL OR p_operacion = '' OR a.operacion = p_operacion)
      AND (p_usuario_id IS NULL OR a.usuario_app_id = p_usuario_id)
      AND (p_desde      IS NULL OR a.fecha >= p_desde)
      AND (p_hasta      IS NULL OR a.fecha <  DATE_ADD(p_hasta, INTERVAL 1 DAY))
    ORDER BY a.id DESC
    LIMIT p_limite;
END$$

DELIMITER ;

DROP TRIGGER IF EXISTS trg_usuario_aud_insert;
DROP TRIGGER IF EXISTS trg_usuario_aud_update;
DROP TRIGGER IF EXISTS trg_usuario_aud_delete;
DROP TRIGGER IF EXISTS trg_cita_aud_insert;
DROP TRIGGER IF EXISTS trg_cita_aud_update;
DROP TRIGGER IF EXISTS trg_cita_aud_delete;
DROP TRIGGER IF EXISTS trg_historial_aud_insert;
DROP TRIGGER IF EXISTS trg_historial_aud_update;
DROP TRIGGER IF EXISTS trg_historial_aud_delete;
DROP TRIGGER IF EXISTS trg_receta_aud_insert;
DROP TRIGGER IF EXISTS trg_receta_aud_update;
DROP TRIGGER IF EXISTS trg_receta_aud_delete;

DELIMITER $$

-- ---------------------------- usuario --------------------------------
CREATE TRIGGER trg_usuario_aud_insert AFTER INSERT ON usuario FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('usuario', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'rol_id', NEW.rol_id, 'ci', NEW.ci,
                    'nombre', NEW.nombre, 'apellido', NEW.apellido, 'correo', NEW.correo,
                    'clave', '[PROTEGIDA]', 'telefono', NEW.telefono,
                    'fecha_nac', NEW.fecha_nac, 'direccion', NEW.direccion,
                    'foto', NEW.foto, 'estado', NEW.estado));
END$$

CREATE TRIGGER trg_usuario_aud_update AFTER UPDATE ON usuario FOR EACH ROW
BEGIN
    IF NOT (OLD.rol_id <=> NEW.rol_id AND OLD.ci <=> NEW.ci AND OLD.nombre <=> NEW.nombre
            AND OLD.apellido <=> NEW.apellido AND OLD.correo <=> NEW.correo
            AND OLD.clave <=> NEW.clave AND OLD.telefono <=> NEW.telefono
            AND OLD.fecha_nac <=> NEW.fecha_nac AND OLD.direccion <=> NEW.direccion
            AND OLD.foto <=> NEW.foto AND OLD.estado <=> NEW.estado) THEN
        CALL sp_registrar_auditoria('usuario', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'rol_id', OLD.rol_id, 'ci', OLD.ci,
                        'nombre', OLD.nombre, 'apellido', OLD.apellido, 'correo', OLD.correo,
                        'clave', '[PROTEGIDA]', 'telefono', OLD.telefono,
                        'fecha_nac', OLD.fecha_nac, 'direccion', OLD.direccion,
                        'foto', OLD.foto, 'estado', OLD.estado),
            JSON_OBJECT('id', NEW.id, 'rol_id', NEW.rol_id, 'ci', NEW.ci,
                        'nombre', NEW.nombre, 'apellido', NEW.apellido, 'correo', NEW.correo,
                        'clave', IF(OLD.clave <=> NEW.clave, '[PROTEGIDA]', '[CAMBIADA]'),
                        'telefono', NEW.telefono,
                        'fecha_nac', NEW.fecha_nac, 'direccion', NEW.direccion,
                        'foto', NEW.foto, 'estado', NEW.estado));
    END IF;
END$$

CREATE TRIGGER trg_usuario_aud_delete AFTER DELETE ON usuario FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('usuario', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'rol_id', OLD.rol_id, 'ci', OLD.ci,
                    'nombre', OLD.nombre, 'apellido', OLD.apellido, 'correo', OLD.correo,
                    'clave', '[PROTEGIDA]', 'telefono', OLD.telefono,
                    'fecha_nac', OLD.fecha_nac, 'direccion', OLD.direccion,
                    'foto', OLD.foto, 'estado', OLD.estado),
        NULL);
END$$

-- ------------------------------ cita ---------------------------------
CREATE TRIGGER trg_cita_aud_insert AFTER INSERT ON cita FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('cita', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'paciente_id', NEW.paciente_id, 'medico_id', NEW.medico_id,
                    'recepcionista_id', NEW.recepcionista_id,
                    'estado', (SELECT nombre FROM estado_cita WHERE id = NEW.estado_cita_id),
                    'fecha', NEW.fecha, 'hora', NEW.hora, 'motivo', NEW.motivo));
END$$

CREATE TRIGGER trg_cita_aud_update AFTER UPDATE ON cita FOR EACH ROW
BEGIN
    IF NOT (OLD.paciente_id <=> NEW.paciente_id AND OLD.medico_id <=> NEW.medico_id
            AND OLD.recepcionista_id <=> NEW.recepcionista_id
            AND OLD.estado_cita_id <=> NEW.estado_cita_id
            AND OLD.fecha <=> NEW.fecha AND OLD.hora <=> NEW.hora
            AND OLD.motivo <=> NEW.motivo) THEN
        CALL sp_registrar_auditoria('cita', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'paciente_id', OLD.paciente_id, 'medico_id', OLD.medico_id,
                        'recepcionista_id', OLD.recepcionista_id,
                        'estado', (SELECT nombre FROM estado_cita WHERE id = OLD.estado_cita_id),
                        'fecha', OLD.fecha, 'hora', OLD.hora, 'motivo', OLD.motivo),
            JSON_OBJECT('id', NEW.id, 'paciente_id', NEW.paciente_id, 'medico_id', NEW.medico_id,
                        'recepcionista_id', NEW.recepcionista_id,
                        'estado', (SELECT nombre FROM estado_cita WHERE id = NEW.estado_cita_id),
                        'fecha', NEW.fecha, 'hora', NEW.hora, 'motivo', NEW.motivo));
    END IF;
END$$

CREATE TRIGGER trg_cita_aud_delete AFTER DELETE ON cita FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('cita', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'paciente_id', OLD.paciente_id, 'medico_id', OLD.medico_id,
                    'recepcionista_id', OLD.recepcionista_id,
                    'estado', (SELECT nombre FROM estado_cita WHERE id = OLD.estado_cita_id),
                    'fecha', OLD.fecha, 'hora', OLD.hora, 'motivo', OLD.motivo),
        NULL);
END$$

-- ---------------------------- historial ------------------------------
CREATE TRIGGER trg_historial_aud_insert AFTER INSERT ON historial FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('historial', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'cita_id', NEW.cita_id, 'diagnostico', NEW.diagnostico,
                    'observacion', NEW.observacion, 'receta_texto', NEW.receta_texto, 'presion_sistolica', NEW.presion_sistolica, 'presion_diastolica', NEW.presion_diastolica,
                    'peso', NEW.peso, 'talla', NEW.talla));
END$$

CREATE TRIGGER trg_historial_aud_update AFTER UPDATE ON historial FOR EACH ROW
BEGIN
    IF NOT (OLD.cita_id <=> NEW.cita_id AND OLD.diagnostico <=> NEW.diagnostico
            AND OLD.observacion <=> NEW.observacion AND OLD.receta_texto <=> NEW.receta_texto
            AND OLD.presion_sistolica <=> NEW.presion_sistolica
            AND OLD.presion_diastolica <=> NEW.presion_diastolica
            AND OLD.peso <=> NEW.peso AND OLD.talla <=> NEW.talla) THEN
        CALL sp_registrar_auditoria('historial', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'cita_id', OLD.cita_id, 'diagnostico', OLD.diagnostico,
                        'observacion', OLD.observacion, 'receta_texto', OLD.receta_texto, 'presion_sistolica', OLD.presion_sistolica, 'presion_diastolica', OLD.presion_diastolica,
                        'peso', OLD.peso, 'talla', OLD.talla),
            JSON_OBJECT('id', NEW.id, 'cita_id', NEW.cita_id, 'diagnostico', NEW.diagnostico,
                        'observacion', NEW.observacion, 'receta_texto', NEW.receta_texto, 'presion_sistolica', NEW.presion_sistolica, 'presion_diastolica', NEW.presion_diastolica,
                        'peso', NEW.peso, 'talla', NEW.talla));
    END IF;
END$$

CREATE TRIGGER trg_historial_aud_delete AFTER DELETE ON historial FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('historial', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'cita_id', OLD.cita_id, 'diagnostico', OLD.diagnostico,
                    'observacion', OLD.observacion, 'receta_texto', OLD.receta_texto, 'presion_sistolica', OLD.presion_sistolica, 'presion_diastolica', OLD.presion_diastolica,
                    'peso', OLD.peso, 'talla', OLD.talla),
        NULL);
END$$

-- ------------------------------ receta -------------------------------
CREATE TRIGGER trg_receta_aud_insert AFTER INSERT ON receta FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('receta', 'INSERT', NEW.id, NULL,
        JSON_OBJECT('id', NEW.id, 'historial_id', NEW.historial_id, 'medicamento_id', NEW.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = NEW.medicamento_id)));
END$$

CREATE TRIGGER trg_receta_aud_update AFTER UPDATE ON receta FOR EACH ROW
BEGIN
    IF NOT (OLD.historial_id <=> NEW.historial_id AND OLD.medicamento_id <=> NEW.medicamento_id) THEN
        CALL sp_registrar_auditoria('receta', 'UPDATE', NEW.id,
            JSON_OBJECT('id', OLD.id, 'historial_id', OLD.historial_id, 'medicamento_id', OLD.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = OLD.medicamento_id)),
            JSON_OBJECT('id', NEW.id, 'historial_id', NEW.historial_id, 'medicamento_id', NEW.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = NEW.medicamento_id)));
    END IF;
END$$

CREATE TRIGGER trg_receta_aud_delete AFTER DELETE ON receta FOR EACH ROW
BEGIN
    CALL sp_registrar_auditoria('receta', 'DELETE', OLD.id,
        JSON_OBJECT('id', OLD.id, 'historial_id', OLD.historial_id, 'medicamento_id', OLD.medicamento_id,
                    'medicamento', (SELECT nombre FROM medicamento WHERE id = OLD.medicamento_id)),
        NULL);
END$$

DELIMITER ;

-- =====================================================================
--  E. TRIGGERS DE OPTIMIZACIÓN
--     Mantienen resumen_medico al día en cada INSERT / UPDATE / DELETE de
--     `cita`. Así las consultas de totales leen UNA fila por médico en lugar
--     de recorrer y agrupar todas las citas.
-- =====================================================================
DROP TRIGGER IF EXISTS trg_cita_opt_insert;
DROP TRIGGER IF EXISTS trg_cita_opt_update;
DROP TRIGGER IF EXISTS trg_cita_opt_delete;
DROP TRIGGER IF EXISTS trg_medico_opt_insert;

DELIMITER $$

CREATE TRIGGER trg_cita_opt_insert AFTER INSERT ON cita FOR EACH ROW
BEGIN
    CALL sp_ajustar_resumen_medico(NEW.medico_id, NEW.estado_cita_id, 1);
END$$

CREATE TRIGGER trg_cita_opt_update AFTER UPDATE ON cita FOR EACH ROW
BEGIN
    -- Solo se recalcula si cambió el médico o el estado de la cita.
    IF NOT (OLD.medico_id <=> NEW.medico_id AND OLD.estado_cita_id <=> NEW.estado_cita_id) THEN
        CALL sp_ajustar_resumen_medico(OLD.medico_id, OLD.estado_cita_id, -1);
        CALL sp_ajustar_resumen_medico(NEW.medico_id, NEW.estado_cita_id,  1);
    END IF;
END$$

CREATE TRIGGER trg_cita_opt_delete AFTER DELETE ON cita FOR EACH ROW
BEGIN
    CALL sp_ajustar_resumen_medico(OLD.medico_id, OLD.estado_cita_id, -1);
END$$

-- Todo médico nuevo nace con su fila de resumen en cero.
CREATE TRIGGER trg_medico_opt_insert AFTER INSERT ON medico FOR EACH ROW
BEGIN
    INSERT IGNORE INTO resumen_medico (medico_id) VALUES (NEW.usuario_id);
END$$

DELIMITER ;

-- =====================================================================
--  F. CARGA INICIAL DEL RESUMEN (con los datos que ya existen)
-- =====================================================================
CALL sp_reconstruir_resumen_medico();

-- =====================================================================
--  PRUEBAS RÁPIDAS (opcionales, para la demostración)
-- =====================================================================
--  -- Ver todos los triggers y procedimientos creados:
--  SHOW TRIGGERS;
--  SHOW PROCEDURE STATUS WHERE Db = DATABASE();
--
--  -- Auditoría: cambiar algo y ver el registro
--  UPDATE usuario SET telefono = '70000099' WHERE id = 37;
--  SELECT * FROM auditoria ORDER BY id DESC LIMIT 5;
--
--  -- Optimización: el resumen se actualiza solo
--  SELECT * FROM resumen_medico WHERE medico_id = 6;
--  CALL sp_cambiar_estado_cita(15, 'confirmada', @r);  SELECT @r;
--  SELECT * FROM resumen_medico WHERE medico_id = 6;
--
--  -- Procedimientos con resultado y con parámetros OUT
--  CALL sp_reporte_citas('2026-10-01', '2026-10-31', NULL, 'pendiente');
--  CALL sp_resumen_sistema();
--  CALL sp_cancelar_cita(21, 37, 180, @r);  SELECT @r;
-- =====================================================================
