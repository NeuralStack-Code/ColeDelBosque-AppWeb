-- ============================================================================================
-- Colegio del Bosque · Procedures para cerrar las sesiones de una cuenta (2026-12-16)
-- (webService/libs/SesionCuenta.php, AuthController::entrar y CuentaController::cerrarSesiones). Idempotente (DROP + CREATE).
-- Requiere: 01_columna_sesion_version.sql. No cambia datos al correrse.
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER $$

-- La versión de sesión de una cuenta. Sin filas = la cuenta ya no existe (su sesión se cierra).
-- Se consulta al entrar y en cada petición con sesión: es una lectura por llave primaria.
DROP PROCEDURE IF EXISTS sp_auth_sesion_version $$
CREATE PROCEDURE sp_auth_sesion_version(IN pIdCuenta INT)
SQL SECURITY INVOKER
BEGIN
    SELECT sesion_version AS Version FROM cuenta WHERE id_cuenta = pIdCuenta;
END $$

-- Cierra todas las sesiones abiertas de la cuenta: sube su versión. 'notfound' si no existe.
DROP PROCEDURE IF EXISTS sp_cuenta_cerrar_sesiones $$
CREATE PROCEDURE sp_cuenta_cerrar_sesiones(IN pIdCuenta INT)
SQL SECURITY INVOKER
BEGIN
    IF NOT EXISTS (SELECT 1 FROM cuenta WHERE id_cuenta = pIdCuenta) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró la cuenta.';
    ELSE
        UPDATE cuenta SET sesion_version = sesion_version + 1 WHERE id_cuenta = pIdCuenta;
        SELECT ROW_COUNT() AS Afectadas;
    END IF;
END $$

DELIMITER ;
