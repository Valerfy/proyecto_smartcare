-- PARCHE: los procedimientos de agendar y cancelar guardan el error SQL real
-- para mostrarlo en pantalla. Importar con la base `cns_sistema_v2` seleccionada.
DROP PROCEDURE IF EXISTS sp_agendar_cita;
DROP PROCEDURE IF EXISTS sp_cancelar_cita;

DELIMITER $$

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

DELIMITER ;
