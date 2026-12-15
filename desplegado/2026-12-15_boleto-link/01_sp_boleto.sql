-- ============================================================
-- Colegio del Bosque · Procedures de los boletos con QR (webService/controllers/BoletoController.php)
-- Idempotente (DROP + CREATE). Antes: sp_sistema.sql y 2026-12-14_boletos_qr.sql (las tablas).
--
-- Un boleto por alumno y por evento; lo emite el portal de la familia (sp_padre_boletos, en sp_padre.sql).
-- El QR solo lleva el token (32 caracteres aleatorios): nunca el Id del alumno ni el folio.
-- Las fechas y horas llegan de PHP en hora de México (pHoy, pAhora): la base puede estar en UTC.
--
-- Adeudo = alguna COLEGIATURA (tipo 'colegiatura') NO pagada, ya vencida y con saldo (monto − descuento − abonado > 0).
-- Los cobros de libros, la inscripción y cualquier otro cargo NO bloquean el boleto (regla de la usuaria, 2026-12-14).
-- Es la misma regla en sp_padre_boletos: con adeudo la familia no ve su QR y la cámara no la deja pasar.
-- ============================================================

DELIMITER $$

-- Los eventos con lo que llevan: boletos emitidos y entradas. La imagen no viaja aquí (sp_boleto_evento_foto).
DROP PROCEDURE IF EXISTS sp_boleto_evento_listar $$
CREATE PROCEDURE sp_boleto_evento_listar()
SQL SECURITY INVOKER
BEGIN
    SELECT e.id_evento_acceso AS IdEvento, e.nombre AS Nombre, e.titulo AS Titulo,
           DATE_FORMAT(e.fecha, '%Y-%m-%d') AS Fecha, DATE_FORMAT(e.hora, '%H:%i') AS Hora,
           e.lugar AS Lugar, e.lugar_detalle AS LugarDetalle, e.activo AS Activo,
           (e.imagen IS NOT NULL) AS TieneImagen,
           (SELECT COUNT(*) FROM boleto b WHERE b.evento_acceso_id = e.id_evento_acceso) AS Emitidos,
           (SELECT COUNT(*) FROM boleto b WHERE b.evento_acceso_id = e.id_evento_acceso AND b.usado_en IS NOT NULL) AS Entradas
      FROM evento_acceso e
     ORDER BY e.fecha DESC, e.id_evento_acceso DESC;
END $$

-- Alta de un evento. pImagen en base64 (NULL = sin imagen).
DROP PROCEDURE IF EXISTS sp_boleto_evento_crear $$
CREATE PROCEDURE sp_boleto_evento_crear(IN pNombre VARCHAR(80), IN pTitulo VARCHAR(120), IN pFecha DATE, IN pHora TIME,
                                        IN pLugar VARCHAR(80), IN pLugarDetalle VARCHAR(80),
                                        IN pImagen MEDIUMTEXT, IN pImagenTipo VARCHAR(20), IN pActivo TINYINT)
SQL SECURITY INVOKER
BEGIN
    INSERT INTO evento_acceso (nombre, titulo, fecha, hora, lugar, lugar_detalle, imagen, imagen_tipo, activo)
    VALUES (pNombre, pTitulo, pFecha, pHora, pLugar, pLugarDetalle, pImagen, pImagenTipo, pActivo);

    SELECT LAST_INSERT_ID() AS Id;
END $$

-- Cambio de un evento. pImagen NULL = se queda la imagen que tenía. 'notfound' si no existe.
DROP PROCEDURE IF EXISTS sp_boleto_evento_editar $$
CREATE PROCEDURE sp_boleto_evento_editar(IN pIdEvento INT, IN pNombre VARCHAR(80), IN pTitulo VARCHAR(120), IN pFecha DATE,
                                         IN pHora TIME, IN pLugar VARCHAR(80), IN pLugarDetalle VARCHAR(80),
                                         IN pImagen MEDIUMTEXT, IN pImagenTipo VARCHAR(20), IN pActivo TINYINT)
SQL SECURITY INVOKER
BEGIN
    IF NOT EXISTS (SELECT 1 FROM evento_acceso WHERE id_evento_acceso = pIdEvento) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró el evento.';
    END IF;

    UPDATE evento_acceso
       SET nombre = pNombre, titulo = pTitulo, fecha = pFecha, hora = pHora, lugar = pLugar, lugar_detalle = pLugarDetalle,
           imagen = COALESCE(pImagen, imagen), imagen_tipo = IF(pImagen IS NULL, imagen_tipo, pImagenTipo),
           activo = pActivo
     WHERE id_evento_acceso = pIdEvento;

    SELECT ROW_COUNT() AS Afectadas;
END $$

-- Baja de un evento: solo si todavía no tiene boletos ('en_uso' si ya tiene; mejor cerrarlo).
DROP PROCEDURE IF EXISTS sp_boleto_evento_eliminar $$
CREATE PROCEDURE sp_boleto_evento_eliminar(IN pIdEvento INT)
SQL SECURITY INVOKER
BEGIN
    IF EXISTS (SELECT 1 FROM boleto WHERE evento_acceso_id = pIdEvento) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'en_uso:El evento ya tiene boletos emitidos. Ciérralo en lugar de eliminarlo.';
    END IF;

    DELETE FROM boleto_lectura WHERE evento_acceso_id = pIdEvento;
    DELETE FROM evento_acceso WHERE id_evento_acceso = pIdEvento;

    SELECT ROW_COUNT() AS Afectadas;
END $$

-- La ilustración de un evento (ninguna fila si no existe o no tiene).
DROP PROCEDURE IF EXISTS sp_boleto_evento_foto $$
CREATE PROCEDURE sp_boleto_evento_foto(IN pIdEvento INT)
SQL SECURITY INVOKER
BEGIN
    SELECT imagen AS Imagen, imagen_tipo AS ImagenTipo
      FROM evento_acceso
     WHERE id_evento_acceso = pIdEvento AND imagen IS NOT NULL;
END $$

-- Valida un QR en la entrada de un evento y deja la lectura en la bitácora, pase o no.
-- Resultado: valido (primera entrada: lo marca usado) · usado (ya entró) · adeudo · baja · otro_evento · cerrado · invalido.
-- 'notfound' si el evento no existe. pIdUsuarioRegistra lo llena Command con la cuenta en sesión.
DROP PROCEDURE IF EXISTS sp_boleto_validar $$
CREATE PROCEDURE sp_boleto_validar(IN pIdEvento INT, IN pCodigo VARCHAR(255), IN pHoy DATE, IN pAhora DATETIME,
                                   IN pIdUsuarioRegistra INT)
SQL SECURITY INVOKER
BEGIN
    DECLARE vActivo TINYINT;
    DECLARE vIdBoleto INT;
    DECLARE vIdEventoBoleto INT;
    DECLARE vIdCuenta INT;
    DECLARE vUsadoEn DATETIME;
    DECLARE vResultado VARCHAR(20);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT activo INTO vActivo FROM evento_acceso WHERE id_evento_acceso = pIdEvento;
    IF vActivo IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró el evento.';
    END IF;

    SELECT id_boleto, evento_acceso_id, cuenta_id, usado_en INTO vIdBoleto, vIdEventoBoleto, vIdCuenta, vUsadoEn
      FROM boleto
     WHERE token = pCodigo COLLATE utf8mb4_unicode_ci
       FOR UPDATE;

    IF vIdBoleto IS NULL THEN
        SET vResultado = 'invalido';
    ELSEIF vIdEventoBoleto <> pIdEvento THEN
        SET vResultado = 'otro_evento';
    ELSEIF vActivo = 0 THEN
        SET vResultado = 'cerrado';
    ELSEIF vUsadoEn IS NOT NULL THEN
        SET vResultado = 'usado';
    ELSEIF EXISTS (SELECT 1 FROM cuenta c JOIN status st ON st.id_status = c.status_id
                    WHERE c.id_cuenta = vIdCuenta AND st.ambito = 'alumno' AND st.clave = 'baja') THEN
        SET vResultado = 'baja';
    ELSEIF EXISTS (SELECT 1
                     FROM colegiatura col
                     LEFT JOIN status st ON st.id_status = col.status_id
                    WHERE col.cuenta_id = vIdCuenta
                      AND col.tipo = 'colegiatura'                  -- solo colegiaturas: libros, inscripción y otros cargos no bloquean
                      AND COALESCE(st.clave, 'pendiente') <> 'pagado'
                      AND col.fecha_vencimiento < pHoy
                      AND COALESCE(col.monto, 0) - col.descuento
                          - (SELECT COALESCE(SUM(rr.monto), 0) FROM recibo rr WHERE rr.colegiatura_id = col.id_pago) > 0.009) THEN
        SET vResultado = 'adeudo';
    ELSE
        SET vResultado = 'valido';
        SET vUsadoEn = pAhora;
        UPDATE boleto SET usado_en = pAhora WHERE id_boleto = vIdBoleto;
    END IF;

    INSERT INTO boleto_lectura (evento_acceso_id, boleto_id, codigo, resultado, cuenta_lector_id, fecha)
    VALUES (pIdEvento, vIdBoleto, IF(vIdBoleto IS NULL, LEFT(pCodigo, 64), NULL), vResultado, NULLIF(pIdUsuarioRegistra, 0), pAhora);

    COMMIT;

    SELECT vResultado AS Resultado,
           TRIM(CONCAT_WS(' ', u.nombre, u.paterno, u.materno)) AS Alumno, g.grado AS Grado, b.folio AS Folio,
           DATE_FORMAT(vUsadoEn, '%Y-%m-%d %H:%i') AS UsadoEn, eb.nombre AS EventoBoleto,
           (SELECT COUNT(*) FROM boleto x WHERE x.evento_acceso_id = pIdEvento AND x.usado_en IS NOT NULL) AS Entradas
      FROM (SELECT 1) uno
      LEFT JOIN boleto b         ON b.id_boleto = vIdBoleto
      LEFT JOIN evento_acceso eb ON eb.id_evento_acceso = b.evento_acceso_id
      LEFT JOIN cuenta c         ON c.id_cuenta = b.cuenta_id
      LEFT JOIN usuario u        ON u.id_usuario = c.usuario_id
      LEFT JOIN grupo g          ON g.id_grupo = c.grupo_id;
END $$

-- Las últimas 200 lecturas de un evento, la más reciente primero, con el alumno del boleto (si era uno).
DROP PROCEDURE IF EXISTS sp_boleto_lecturas $$
CREATE PROCEDURE sp_boleto_lecturas(IN pIdEvento INT)
SQL SECURITY INVOKER
BEGIN
    SELECT l.id_lectura AS IdLectura, DATE_FORMAT(l.fecha, '%Y-%m-%d %H:%i:%s') AS Fecha, l.resultado AS Resultado,
           b.folio AS Folio, TRIM(CONCAT_WS(' ', u.nombre, u.paterno, u.materno)) AS Alumno, g.grado AS Grado,
           TRIM(CONCAT_WS(' ', ul.nombre, ul.paterno)) AS Lector
      FROM boleto_lectura l
      LEFT JOIN boleto b   ON b.id_boleto = l.boleto_id
      LEFT JOIN cuenta c   ON c.id_cuenta = b.cuenta_id
      LEFT JOIN usuario u  ON u.id_usuario = c.usuario_id
      LEFT JOIN grupo g    ON g.id_grupo = c.grupo_id
      LEFT JOIN cuenta cl  ON cl.id_cuenta = l.cuenta_lector_id
      LEFT JOIN usuario ul ON ul.id_usuario = cl.usuario_id
     WHERE l.evento_acceso_id = pIdEvento
     ORDER BY l.id_lectura DESC
     LIMIT 200;
END $$

-- Boletos por familia (provisional: el administrador los manda por WhatsApp). Si el evento está abierto y no ha
-- pasado, emite el boleto que le falte a cada alumno al corriente (mismo folio consecutivo y token que el portal).
-- Regresa a todos los alumnos con su boleto; con adeudo o de baja salen sin folio ni token (como en el portal).
-- Los teléfonos de los tutores salen encriptados. Estado: listo · usado · adeudo · baja.
DROP PROCEDURE IF EXISTS sp_boleto_familias $$
CREATE PROCEDURE sp_boleto_familias(IN pIdEvento INT, IN pHoy DATE, IN pAhora DATETIME)
SQL SECURITY INVOKER
BEGIN
    DECLARE vAbierto TINYINT DEFAULT 0;
    DECLARE vMax INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (SELECT 1 FROM evento_acceso WHERE id_evento_acceso = pIdEvento) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró el evento.';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_boleto_familia;
    CREATE TEMPORARY TABLE tmp_boleto_familia (cuenta_id INT PRIMARY KEY, baja TINYINT NOT NULL, adeudo TINYINT NOT NULL);
    INSERT INTO tmp_boleto_familia (cuenta_id, baja, adeudo)
    SELECT c.id_cuenta,
           EXISTS (SELECT 1 FROM status st WHERE st.id_status = c.status_id AND st.ambito = 'alumno' AND st.clave = 'baja'),
           EXISTS (SELECT 1
                     FROM colegiatura col
                     LEFT JOIN status st ON st.id_status = col.status_id
                    WHERE col.cuenta_id = c.id_cuenta
                      AND col.tipo = 'colegiatura'                  -- solo colegiaturas: libros, inscripción y otros cargos no bloquean
                      AND COALESCE(st.clave, 'pendiente') <> 'pagado'
                      AND col.fecha_vencimiento < pHoy
                      AND COALESCE(col.monto, 0) - col.descuento
                          - (SELECT COALESCE(SUM(rr.monto), 0) FROM recibo rr WHERE rr.colegiatura_id = col.id_pago) > 0.009)
      FROM cuenta c
     WHERE c.permiso_id = 3;

    START TRANSACTION;
    -- Bloquea el evento: el portal de una familia no puede tomar el mismo folio al mismo tiempo.
    SELECT (activo = 1 AND fecha >= pHoy) INTO vAbierto FROM evento_acceso WHERE id_evento_acceso = pIdEvento FOR UPDATE;
    IF vAbierto = 1 THEN
        SELECT COALESCE(MAX(folio), 0) INTO vMax FROM boleto WHERE evento_acceso_id = pIdEvento;
        INSERT INTO boleto (evento_acceso_id, cuenta_id, folio, token, fecha_emision)
        SELECT pIdEvento, t.cuenta_id, vMax + ROW_NUMBER() OVER (ORDER BY t.cuenta_id), LOWER(HEX(RANDOM_BYTES(16))), pAhora
          FROM tmp_boleto_familia t
         WHERE t.baja = 0 AND t.adeudo = 0
           AND NOT EXISTS (SELECT 1 FROM boleto b WHERE b.evento_acceso_id = pIdEvento AND b.cuenta_id = t.cuenta_id);
    END IF;
    COMMIT;

    SELECT e.id_evento_acceso AS IdEvento, e.nombre AS Nombre, e.titulo AS Titulo,
           DATE_FORMAT(e.fecha, '%Y-%m-%d') AS Fecha, DATE_FORMAT(e.hora, '%H:%i') AS Hora,
           e.lugar AS Lugar, e.lugar_detalle AS LugarDetalle, (e.imagen IS NOT NULL) AS TieneImagen,
           c.id_cuenta AS IdCuenta, TRIM(CONCAT_WS(' ', u.nombre, u.paterno, u.materno)) AS Alumno,
           c.grupo_id AS IdGrupo, g.grado AS Grado,
           IF(t.baja = 1 OR t.adeudo = 1, NULL, b.folio) AS Folio,
           IF(t.baja = 1 OR t.adeudo = 1, NULL, b.token) AS Token,
           DATE_FORMAT(b.usado_en, '%Y-%m-%d %H:%i') AS UsadoEn,
           CASE WHEN t.baja = 1 THEN 'baja' WHEN t.adeudo = 1 THEN 'adeudo'
                WHEN b.usado_en IS NOT NULL THEN 'usado' ELSE 'listo' END AS Estado,
           c.telefono_tutor AS TelefonoTutor, c.telefono_tutor2 AS TelefonoTutor2
      FROM tmp_boleto_familia t
      JOIN cuenta c         ON c.id_cuenta = t.cuenta_id
      JOIN usuario u        ON u.id_usuario = c.usuario_id
      JOIN evento_acceso e  ON e.id_evento_acceso = pIdEvento
      LEFT JOIN grupo g     ON g.id_grupo = c.grupo_id
      LEFT JOIN boleto b    ON b.evento_acceso_id = pIdEvento AND b.cuenta_id = t.cuenta_id
     ORDER BY COALESCE(g.nivel, 99), g.grado, u.paterno, u.nombre;

    DROP TEMPORARY TABLE IF EXISTS tmp_boleto_familia;
END $$

-- El boleto de un alumno por su token, para la página pública /boleto/ver (el link que se manda por WhatsApp).
-- No emite nada. Con adeudo o de baja regresa la fila sin folio ni token (la página no muestra QR).
DROP PROCEDURE IF EXISTS sp_boleto_ver $$
CREATE PROCEDURE sp_boleto_ver(IN pToken VARCHAR(64), IN pHoy DATE)
SQL SECURITY INVOKER
BEGIN
    DECLARE vCuenta INT DEFAULT NULL;
    DECLARE vBaja TINYINT DEFAULT 0;
    DECLARE vAdeudo TINYINT DEFAULT 0;

    SELECT b.cuenta_id INTO vCuenta FROM boleto b WHERE b.token = pToken LIMIT 1;
    IF vCuenta IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:No se encontró el boleto.';
    END IF;

    SET vBaja = EXISTS (SELECT 1 FROM cuenta c JOIN status st ON st.id_status = c.status_id
                         WHERE c.id_cuenta = vCuenta AND st.ambito = 'alumno' AND st.clave = 'baja');
    SET vAdeudo = EXISTS (SELECT 1
                            FROM colegiatura col
                            LEFT JOIN status st ON st.id_status = col.status_id
                           WHERE col.cuenta_id = vCuenta
                             AND col.tipo = 'colegiatura'                  -- solo colegiaturas: libros, inscripción y otros cargos no bloquean
                             AND COALESCE(st.clave, 'pendiente') <> 'pagado'
                             AND col.fecha_vencimiento < pHoy
                             AND COALESCE(col.monto, 0) - col.descuento
                                 - (SELECT COALESCE(SUM(rr.monto), 0) FROM recibo rr WHERE rr.colegiatura_id = col.id_pago) > 0.009);

    SELECT e.id_evento_acceso AS IdEvento, e.nombre AS Nombre, e.titulo AS Titulo,
           DATE_FORMAT(e.fecha, '%Y-%m-%d') AS Fecha, DATE_FORMAT(e.hora, '%H:%i') AS Hora,
           e.lugar AS Lugar, e.lugar_detalle AS LugarDetalle, (e.imagen IS NOT NULL) AS TieneImagen,
           c.id_cuenta AS IdCuenta, TRIM(CONCAT_WS(' ', u.nombre, u.paterno, u.materno)) AS Alumno,
           c.grupo_id AS IdGrupo, g.grado AS Grado,
           IF(vBaja = 1 OR vAdeudo = 1, NULL, b.folio) AS Folio,
           IF(vBaja = 1 OR vAdeudo = 1, NULL, b.token) AS Token,
           DATE_FORMAT(b.usado_en, '%Y-%m-%d %H:%i') AS UsadoEn,
           CASE WHEN vBaja = 1 THEN 'baja' WHEN vAdeudo = 1 THEN 'adeudo'
                WHEN e.activo = 0 OR e.fecha < pHoy THEN 'cerrado'
                WHEN b.usado_en IS NOT NULL THEN 'usado' ELSE 'listo' END AS Estado
      FROM boleto b
      JOIN evento_acceso e ON e.id_evento_acceso = b.evento_acceso_id
      JOIN cuenta c        ON c.id_cuenta = b.cuenta_id
      JOIN usuario u       ON u.id_usuario = c.usuario_id
      LEFT JOIN grupo g    ON g.id_grupo = c.grupo_id
     WHERE b.token = pToken
     LIMIT 1;
END $$

DELIMITER ;
