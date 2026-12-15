-- ============================================================================================
-- Colegio del Bosque · WhatsApp de los tutores (2026-12-15)
--
--   cuenta.telefono_tutor / telefono_tutor2   WhatsApp de los tutores del alumno: 10 dígitos de México, ENCRIPTADOS
--                                            (como los correos). Los captura la familia en su portal o el
--                                            administrador en la ficha del alumno; por ahí se manda la matrícula.
--
-- Aditivo e idempotente: solo agrega las columnas si no existen (vale en MariaDB y en MySQL 8).
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER $$
DROP PROCEDURE IF EXISTS tmp_agregar_telefonos_tutor $$
CREATE PROCEDURE tmp_agregar_telefonos_tutor()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cuenta' AND COLUMN_NAME = 'telefono_tutor') THEN
        ALTER TABLE cuenta ADD COLUMN telefono_tutor VARCHAR(255) NULL AFTER correo_tutor2;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cuenta' AND COLUMN_NAME = 'telefono_tutor2') THEN
        ALTER TABLE cuenta ADD COLUMN telefono_tutor2 VARCHAR(255) NULL AFTER telefono_tutor;
    END IF;
END $$
DELIMITER ;

CALL tmp_agregar_telefonos_tutor();
DROP PROCEDURE IF EXISTS tmp_agregar_telefonos_tutor;
