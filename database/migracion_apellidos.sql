-- =====================================================================
--  MIGRACIÓN: apellido  ->  ap_paterno + ap_materno
--
--  CÓMO EJECUTARLO
--    1) Haz un respaldo de la base.
--    2) Selecciona tu base de datos en phpMyAdmin.
--    3) Pestaña "Importar" (o "SQL") -> este archivo -> Continuar.
--    (es re-ejecutable: revisa qué existe antes de tocar nada)
--
--  QUÉ HACE
--    - Crea usuario.ap_paterno y usuario.ap_materno si no existen.
--    - Si todavía hay datos en `apellido`, los reparte: primera palabra
--      = paterno, el resto = materno (revisa los casos raros a mano).
--    - Deja `apellido` como columna CALCULADA (paterno + materno) para que
--      vistas, triggers y reportes que aún leen `apellido` sigan funcionando.
--    - Actualiza la vista vw_usuarios_roles (agrega ap_paterno / ap_materno).
--    - Reemplaza sp_registrar_usuario por la versión con los dos apellidos.
--
--  Requiere MariaDB 10.4+ (XAMPP) .
-- =====================================================================

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS tmp_migrar_apellidos;

DELIMITER $$
CREATE PROCEDURE tmp_migrar_apellidos()
BEGIN
    DECLARE v_pat INT DEFAULT 0;
    DECLARE v_mat INT DEFAULT 0;
    DECLARE v_ape INT DEFAULT 0;
    DECLARE v_ape_gen INT DEFAULT 0;

    SELECT COUNT(*) INTO v_pat FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'ap_paterno';
    SELECT COUNT(*) INTO v_mat FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'ap_materno';
    SELECT COUNT(*) INTO v_ape FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'apellido';
    SELECT COUNT(*) INTO v_ape_gen FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'apellido'
       AND GENERATION_EXPRESSION IS NOT NULL AND GENERATION_EXPRESSION <> '';

    IF v_pat = 0 THEN
        ALTER TABLE usuario ADD COLUMN ap_paterno VARCHAR(80) NOT NULL DEFAULT '' AFTER nombre;
    END IF;
    IF v_mat = 0 THEN
        ALTER TABLE usuario ADD COLUMN ap_materno VARCHAR(80) NULL AFTER ap_paterno;
    END IF;

    -- Hay un `apellido` normal (no calculado): pasar sus datos y quitarlo
    IF v_ape = 1 AND v_ape_gen = 0 THEN
        UPDATE usuario
           SET ap_paterno = SUBSTRING_INDEX(TRIM(apellido), ' ', 1),
               ap_materno = NULLIF(TRIM(SUBSTRING(TRIM(apellido), LENGTH(SUBSTRING_INDEX(TRIM(apellido), ' ', 1)) + 1)), '')
         WHERE (ap_paterno IS NULL OR ap_paterno = '')
           AND apellido IS NOT NULL AND TRIM(apellido) <> '';
        ALTER TABLE usuario DROP COLUMN apellido;
        SET v_ape = 0;
    END IF;

    -- `apellido` calculado = paterno + materno (compatibilidad con el resto del sistema)
    IF v_ape = 0 THEN
        ALTER TABLE usuario
            ADD COLUMN apellido VARCHAR(161)
                GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', ap_paterno, ap_materno))) VIRTUAL
                AFTER ap_materno;
    END IF;
END$$
DELIMITER ;

CALL tmp_migrar_apellidos();
DROP PROCEDURE tmp_migrar_apellidos;

-- ---------------------------------------------------------------------
--  Vista que usan los formularios de administración y los perfiles
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_usuarios_roles AS
SELECT u.id AS id, u.rol_id AS rol_id,
       CASE r.nombre WHEN 'administrador' THEN 'admin' ELSE r.nombre END AS rol,
       u.ci AS ci, u.nombre AS nombre,
       u.ap_paterno AS ap_paterno, u.ap_materno AS ap_materno, u.apellido AS apellido,
       u.correo AS correo, u.telefono AS telefono, u.fecha_nac AS fecha_nac,
       u.direccion AS direccion, u.foto AS foto, u.estado AS estado, u.creado_en AS creado_en,
       m.usuario_id AS medico_id, m.matricula AS matricula,
       m.especialidad_id AS especialidad_id, e.nombre AS especialidad_nombre,
       oc.nombre AS ocupacion, ts.nombre AS tipo_sangre
FROM usuario u
JOIN rol r ON r.id = u.rol_id
LEFT JOIN medico m ON m.usuario_id = u.id
LEFT JOIN especialidad e ON e.id = m.especialidad_id
LEFT JOIN paciente pa ON pa.usuario_id = u.id
LEFT JOIN tipo_sangre ts ON ts.id = pa.tipo_sangre_id
LEFT JOIN ocupacion oc ON oc.id = pa.ocupacion_id;

-- ---------------------------------------------------------------------
--  Procedimiento de registro con los dos apellidos
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_registrar_usuario;

DELIMITER $$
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
DELIMITER ;
