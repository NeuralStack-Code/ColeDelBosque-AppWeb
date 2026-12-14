-- ============================================================================================
-- Colegio del Bosque · Boletos con QR para eventos y festivales (2026-12-14)
--
--   evento_acceso   el evento con boletos (festival navideño…): lo que se imprime en el boleto
--   boleto          UNO por alumno y por evento: folio consecutivo y un token aleatorio (lo único que lleva el QR)
--   boleto_lectura  cada lectura de la cámara del administrador, valga o no (bitácora)
--
-- La tabla `evento` que ya existe es la del calendario (feriados, vacaciones) y no se toca.
-- Aditivo e idempotente: solo crea (IF NOT EXISTS). Procedures: webService/sql/sp/sp_boleto.sql y sp_padre.sql.
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evento_acceso (
    id_evento_acceso INT          NOT NULL AUTO_INCREMENT,
    nombre           VARCHAR(80)  NOT NULL,            -- Festival Navideño 2026 (la línea roja de arriba)
    titulo           VARCHAR(120) NOT NULL,            -- Una luz para el mundo
    fecha            DATE         NOT NULL,
    hora             TIME         NULL,
    lugar            VARCHAR(80)  NULL,                -- Teatro Sor Juana
    lugar_detalle    VARCHAR(80)  NULL,                -- San Mateo Atenco
    imagen           MEDIUMTEXT   NULL,                -- ilustración del boleto en base64 (sin archivos en el servidor)
    imagen_tipo      VARCHAR(20)  NULL,                -- image/jpeg · image/png · image/webp
    activo           TINYINT(1)   NOT NULL DEFAULT 1,  -- 0 = cerrado: no se emiten boletos y la cámara no deja pasar
    fecha_registro   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_evento_acceso),
    KEY ix_evento_acceso_fecha (activo, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boleto (
    id_boleto        INT       NOT NULL AUTO_INCREMENT,
    evento_acceso_id INT       NOT NULL,
    cuenta_id        INT       NOT NULL,              -- el alumno (la cuenta con la que entra la familia)
    folio            INT       NOT NULL,              -- consecutivo por evento: 1, 2, 3…
    token            CHAR(32)  NOT NULL,              -- 128 bits aleatorios en hexadecimal: lo que lleva el QR
    fecha_emision    DATETIME  NOT NULL,
    usado_en         DATETIME  NULL,                  -- la primera lectura válida (hora de México)
    PRIMARY KEY (id_boleto),
    UNIQUE KEY uq_boleto_token (token),
    UNIQUE KEY uq_boleto_evento_cuenta (evento_acceso_id, cuenta_id),
    UNIQUE KEY uq_boleto_evento_folio (evento_acceso_id, folio),
    KEY ix_boleto_cuenta (cuenta_id),
    CONSTRAINT fk_boleto_evento FOREIGN KEY (evento_acceso_id) REFERENCES evento_acceso (id_evento_acceso),
    CONSTRAINT fk_boleto_cuenta FOREIGN KEY (cuenta_id) REFERENCES cuenta (id_cuenta) ON DELETE CASCADE   -- se va con el alumno
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boleto_lectura (
    id_lectura       INT          NOT NULL AUTO_INCREMENT,
    evento_acceso_id INT          NOT NULL,
    boleto_id        INT          NULL,               -- NULL = el código no es de ningún boleto
    codigo           VARCHAR(64)  NULL,               -- lo que se leyó, solo si no era un boleto (recortado)
    resultado        VARCHAR(20)  NOT NULL,           -- valido · usado · adeudo · baja · otro_evento · cerrado · invalido
    cuenta_lector_id INT          NULL,               -- la cuenta del administrador que escaneó
    fecha            DATETIME     NOT NULL,           -- hora de México
    PRIMARY KEY (id_lectura),
    KEY ix_lectura_evento (evento_acceso_id, fecha),
    KEY ix_lectura_boleto (boleto_id),
    CONSTRAINT fk_lectura_evento FOREIGN KEY (evento_acceso_id) REFERENCES evento_acceso (id_evento_acceso),
    CONSTRAINT fk_lectura_boleto FOREIGN KEY (boleto_id) REFERENCES boleto (id_boleto) ON DELETE SET NULL  -- la lectura se queda en la bitácora
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
