-- ============================================================================================
-- Boletos con QR · procedures (2026-12-14). Generado desde webService/sql/sp/sp_boleto.sql y sp_padre.sql
-- (copia en SqlNSC/ColegioDelBosque/sql/sp). Idempotente: DROP PROCEDURE IF EXISTS + CREATE.
-- Requiere 01_tablas_boletos.sql. sp_padre.sql va completo: solo agrega sp_padre_boletos; los demás no cambian.
-- ============================================================================================

-- ──────────────────────────── sp_boleto.sql ────────────────────────────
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

DELIMITER ;

-- ──────────────────────────── sp_padre.sql ────────────────────────────
-- ============================================================
-- Colegio del Bosque · Procedures del portal del alumno/padre (webService/controllers/PadreController.php)
-- Idempotente (DROP + CREATE). Antes: sp_sistema.sql
--
-- Todo se busca por el usuario en sesión (cuenta con permiso 3): nadie ve la información de otro alumno.
-- Sus pagos salen de sp_colegiatura_listar (sp_colegiatura.sql), los mismos que ve el administrador.
-- ============================================================

DELIMITER $$

-- La cuenta del alumno en sesión, con su grupo y los correos de sus tutores (encriptados). Ninguna fila si no tiene.
DROP PROCEDURE IF EXISTS sp_padre_cuenta $$
CREATE PROCEDURE sp_padre_cuenta(IN pIdUsuario INT)
SQL SECURITY INVOKER
BEGIN
    SELECT c.id_cuenta AS IdCuenta, c.grupo_id AS IdGrupo, g.grado AS Grado,
           c.correo_tutor AS CorreoTutor, c.correo_tutor2 AS CorreoTutor2
      FROM cuenta c
      LEFT JOIN grupo g ON g.id_grupo = c.grupo_id
     WHERE c.usuario_id = pIdUsuario AND c.permiso_id = 3
     LIMIT 1;
END $$

-- Las calificaciones del alumno en cada materia de su grupo, del ciclo indicado (las que no tiene salen vacías).
DROP PROCEDURE IF EXISTS sp_padre_calificaciones $$
CREATE PROCEDURE sp_padre_calificaciones(IN pIdCuenta INT, IN pIdGrupo INT, IN pIdCiclo INT)
SQL SECURITY INVOKER
BEGIN
    SELECT m.nombre AS Materia, cal.p1 AS P1, cal.p2 AS P2, cal.p3 AS P3, cal.calif_final AS CalifFinal, cal.reporte AS Reporte
      FROM grupo_materia gm
      JOIN materia m ON m.id_materia = gm.id_materia
      LEFT JOIN calificacion cal ON cal.materia_id = m.id_materia AND cal.cuenta_id = pIdCuenta AND cal.ciclo_id = pIdCiclo
     WHERE gm.id_grupo = pIdGrupo
     ORDER BY m.nombre;
END $$

-- Los correos (ya encriptados; NULL = sin correo) a donde llega el reporte semanal del alumno en sesión.
DROP PROCEDURE IF EXISTS sp_padre_guardar_correos $$
CREATE PROCEDURE sp_padre_guardar_correos(IN pIdUsuario INT, IN pCorreoTutor VARCHAR(255), IN pCorreoTutor2 VARCHAR(255))
SQL SECURITY INVOKER
BEGIN
    UPDATE cuenta SET correo_tutor = pCorreoTutor, correo_tutor2 = pCorreoTutor2
     WHERE usuario_id = pIdUsuario AND permiso_id = 3;

    SELECT ROW_COUNT() AS Afectadas;
END $$

-- Los boletos del alumno para los eventos abiertos que no han pasado (pHoy y pAhora en hora de México).
-- Si no tiene adeudo ni está de baja, le emite el que le falte: folio consecutivo del evento y token aleatorio.
-- Con adeudo o de baja no se emite nada y el token sale NULL (la familia no ve su QR). Estado: listo · usado · adeudo · baja.
-- Adeudo: la misma regla de sp_boleto_validar (sp_boleto.sql): solo colegiaturas vencidas; libros e inscripción no bloquean.
DROP PROCEDURE IF EXISTS sp_padre_boletos $$
CREATE PROCEDURE sp_padre_boletos(IN pIdCuenta INT, IN pHoy DATE, IN pAhora DATETIME)
SQL SECURITY INVOKER
BEGIN
    DECLARE vAdeudo TINYINT DEFAULT 0;
    DECLARE vBaja TINYINT DEFAULT 0;
    DECLARE vEventos INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET vBaja = EXISTS (SELECT 1 FROM cuenta c JOIN status st ON st.id_status = c.status_id
                         WHERE c.id_cuenta = pIdCuenta AND st.ambito = 'alumno' AND st.clave = 'baja');
    SET vAdeudo = EXISTS (SELECT 1
                            FROM colegiatura col
                            LEFT JOIN status st ON st.id_status = col.status_id
                           WHERE col.cuenta_id = pIdCuenta
                             AND col.tipo = 'colegiatura'                  -- solo colegiaturas: libros, inscripción y otros cargos no bloquean
                             AND COALESCE(st.clave, 'pendiente') <> 'pagado'
                             AND col.fecha_vencimiento < pHoy
                             AND COALESCE(col.monto, 0) - col.descuento
                                 - (SELECT COALESCE(SUM(rr.monto), 0) FROM recibo rr WHERE rr.colegiatura_id = col.id_pago) > 0.009);

    IF vBaja = 0 AND vAdeudo = 0 THEN
        START TRANSACTION;
        -- Bloquea los eventos abiertos: dos familias a la vez no pueden tomar el mismo folio.
        SELECT COUNT(*) INTO vEventos FROM evento_acceso WHERE activo = 1 AND fecha >= pHoy FOR UPDATE;

        INSERT INTO boleto (evento_acceso_id, cuenta_id, folio, token, fecha_emision)
        SELECT e.id_evento_acceso, pIdCuenta,
               COALESCE((SELECT MAX(b2.folio) FROM boleto b2 WHERE b2.evento_acceso_id = e.id_evento_acceso), 0) + 1,
               LOWER(HEX(RANDOM_BYTES(16))), pAhora
          FROM evento_acceso e
         WHERE e.activo = 1 AND e.fecha >= pHoy
           AND NOT EXISTS (SELECT 1 FROM boleto b WHERE b.evento_acceso_id = e.id_evento_acceso AND b.cuenta_id = pIdCuenta);
        COMMIT;
    END IF;

    SELECT e.id_evento_acceso AS IdEvento, e.nombre AS Nombre, e.titulo AS Titulo,
           DATE_FORMAT(e.fecha, '%Y-%m-%d') AS Fecha, DATE_FORMAT(e.hora, '%H:%i') AS Hora,
           e.lugar AS Lugar, e.lugar_detalle AS LugarDetalle, (e.imagen IS NOT NULL) AS TieneImagen,
           TRIM(CONCAT_WS(' ', u.nombre, u.paterno, u.materno)) AS Alumno, g.grado AS Grado,
           IF(vBaja = 1 OR vAdeudo = 1, NULL, b.folio) AS Folio,
           IF(vBaja = 1 OR vAdeudo = 1, NULL, b.token) AS Token,
           DATE_FORMAT(b.usado_en, '%Y-%m-%d %H:%i') AS UsadoEn,
           CASE WHEN vBaja = 1 THEN 'baja' WHEN vAdeudo = 1 THEN 'adeudo'
                WHEN b.usado_en IS NOT NULL THEN 'usado' ELSE 'listo' END AS Estado
      FROM evento_acceso e
      JOIN cuenta c       ON c.id_cuenta = pIdCuenta
      JOIN usuario u      ON u.id_usuario = c.usuario_id
      LEFT JOIN grupo g   ON g.id_grupo = c.grupo_id
      LEFT JOIN boleto b  ON b.evento_acceso_id = e.id_evento_acceso AND b.cuenta_id = pIdCuenta
     WHERE e.activo = 1 AND e.fecha >= pHoy
     ORDER BY e.fecha, e.id_evento_acceso;
END $$

DELIMITER ;
