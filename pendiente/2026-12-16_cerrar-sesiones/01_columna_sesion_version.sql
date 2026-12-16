-- ============================================================================================
-- Colegio del Bosque · Cerrar las sesiones de una cuenta (2026-12-16)
--
--   cuenta.sesion_version   INT NOT NULL DEFAULT 0. Cada sesión guarda el número que tenía su cuenta al entrar;
--                           /cuenta/cerrarSesiones lo sube y las sesiones viejas se cierran en su siguiente petición
--                           (webService/libs/SesionCuenta.php). Las sesiones de PHP viven en archivos del servidor:
--                           desde la base no se pueden borrar, por eso el número.
--
-- Aditivo e idempotente: solo agrega la columna si no existe (vale en MariaDB y en MySQL 8). Todas las cuentas
-- empiezan en 0, igual que las sesiones abiertas antes de esto: al aplicarla NO se saca a nadie.
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER $$
DROP PROCEDURE IF EXISTS tmp_agregar_sesion_version $$
CREATE PROCEDURE tmp_agregar_sesion_version()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cuenta' AND COLUMN_NAME = 'sesion_version') THEN
        ALTER TABLE cuenta ADD COLUMN sesion_version INT NOT NULL DEFAULT 0;
    END IF;
END $$
DELIMITER ;

CALL tmp_agregar_sesion_version();
DROP PROCEDURE IF EXISTS tmp_agregar_sesion_version;
