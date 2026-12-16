-- ============================================================================================
-- Colegio del Bosque · Al cambiar la matrícula se cierran las sesiones de la cuenta (2026-12-16)
--
-- Cambian sin cambiar su firma los dos procedures que editan la matrícula:
--   sp_cuenta_editar   (Desarrollador → Cuentas, CuentaController::guardar)
--   sp_persona_editar  (Administrador → Alumnos y Maestros, AlumnoController/DocenteController::guardar)
-- Si la matrícula guardada es distinta de la que ya tenía, suben cuenta.sesion_version: quien estaba dentro con esa
-- cuenta, en cualquier dispositivo, vuelve a /auth/entrar en su siguiente petición (webService/libs/SesionCuenta.php).
-- Guardar sin cambiar la matrícula (nombre, grupo, correos…) no saca a nadie. La comparación es binaria: la matrícula
-- va cifrada en base64, donde mayúsculas y minúsculas son distintas.
--
-- Copias de la versión vigente (2026-11-19_framework-catalogo y 2026-12-15_whatsapp-tutores) más vCambiaMatricula.
-- Requiere: 2026-12-16_cerrar-sesiones (cuenta.sesion_version). Idempotente (DROP + CREATE). No cambia datos al correrse.
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_cuenta_editar $$
CREATE PROCEDURE sp_cuenta_editar(
    IN pIdCuenta  INT,
    IN pNombre    VARCHAR(25),
    IN pPaterno   VARCHAR(25),
    IN pMaterno   VARCHAR(25),
    IN pMatricula VARCHAR(150),
    IN pIdPermiso INT,
    IN pIdGrupo   INT,
    IN pEstatus   VARCHAR(30)
)
SQL SECURITY INVOKER
BEGIN
    DECLARE vIdUsuario INT DEFAULT NULL;
    DECLARE vCambiaMatricula TINYINT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT usuario_id, IF(BINARY matricula <=> BINARY pMatricula, 0, 1) INTO vIdUsuario, vCambiaMatricula
      FROM cuenta WHERE id_cuenta = pIdCuenta;
    IF vIdUsuario IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró la cuenta.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM permisos WHERE id_permiso = pIdPermiso) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'invalido:Rol (permiso) no válido.';
    END IF;
    IF EXISTS (SELECT 1 FROM cuenta WHERE matricula = pMatricula COLLATE utf8mb4_unicode_ci AND id_cuenta <> pIdCuenta) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'dup:La matrícula ya existe en otra cuenta.';
    END IF;

    UPDATE usuario SET nombre = pNombre, paterno = pPaterno, materno = pMaterno WHERE id_usuario = vIdUsuario;

    UPDATE cuenta
       SET matricula = pMatricula, grupo_id = COALESCE(pIdGrupo, 0), permiso_id = pIdPermiso,
           status_id = COALESCE((SELECT id_status FROM status WHERE ambito = 'alumno' AND clave = pEstatus COLLATE utf8mb4_unicode_ci),
                                (SELECT id_status FROM status WHERE ambito = 'alumno' AND clave = 'activo'))
     WHERE id_cuenta = pIdCuenta;

    -- Matrícula nueva: se cierran las sesiones abiertas con la anterior.
    IF vCambiaMatricula = 1 THEN
        UPDATE cuenta SET sesion_version = sesion_version + 1 WHERE id_cuenta = pIdCuenta;
    END IF;

    COMMIT;

    SELECT 1 AS Afectadas;
END $$

DROP PROCEDURE IF EXISTS sp_persona_editar $$
CREATE PROCEDURE sp_persona_editar(IN pIdCuenta INT, IN pNombre VARCHAR(25), IN pPaterno VARCHAR(25), IN pMaterno VARCHAR(25),
                                   IN pIdGrupo INT, IN pSinGrupo TINYINT, IN pMatricula VARCHAR(150), IN pIdPermiso INT,
                                   IN pNivelesIngles VARCHAR(30), IN pCorreoTutor VARCHAR(255), IN pCorreoTutor2 VARCHAR(255))
SQL SECURITY INVOKER
BEGIN
    DECLARE vIdUsuario INT;
    DECLARE vCambiaMatricula TINYINT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT usuario_id, IF(BINARY matricula <=> BINARY pMatricula, 0, 1) INTO vIdUsuario, vCambiaMatricula
      FROM cuenta WHERE id_cuenta = pIdCuenta;
    IF vIdUsuario IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró la cuenta.';
    END IF;
    IF EXISTS (SELECT 1 FROM cuenta WHERE matricula = pMatricula COLLATE utf8mb4_unicode_ci AND id_cuenta <> pIdCuenta) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'dup:Esa matrícula ya es de otra cuenta.';
    END IF;

    UPDATE usuario SET nombre = pNombre, paterno = pPaterno, materno = pMaterno WHERE id_usuario = vIdUsuario;
    UPDATE cuenta
       SET matricula = pMatricula,
           grupo_id = IF(COALESCE(pIdGrupo, 0) > 0, pIdGrupo, grupo_id)
     WHERE id_cuenta = pIdCuenta;

    -- Matrícula nueva: se cierran las sesiones abiertas con la anterior.
    IF vCambiaMatricula = 1 THEN
        UPDATE cuenta SET sesion_version = sesion_version + 1 WHERE id_cuenta = pIdCuenta;
    END IF;

    IF pIdPermiso = 3 THEN
        UPDATE cuenta SET correo_tutor = pCorreoTutor, correo_tutor2 = pCorreoTutor2 WHERE id_cuenta = pIdCuenta;
    END IF;
    IF pIdPermiso = 2 THEN
        UPDATE cuenta SET niveles_ingles = pNivelesIngles WHERE id_cuenta = pIdCuenta AND permiso_id = 2;
        IF pSinGrupo = 1 THEN
            UPDATE cuenta SET grupo_id = 0 WHERE id_cuenta = pIdCuenta AND permiso_id = 2;
        END IF;
    END IF;

    COMMIT;

    SELECT 1 AS Afectadas;
END $$

DELIMITER ;
