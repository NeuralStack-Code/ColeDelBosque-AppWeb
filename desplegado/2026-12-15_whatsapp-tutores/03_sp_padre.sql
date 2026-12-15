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
           c.correo_tutor AS CorreoTutor, c.correo_tutor2 AS CorreoTutor2,
           c.telefono_tutor AS TelefonoTutor, c.telefono_tutor2 AS TelefonoTutor2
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

-- Los WhatsApp (ya encriptados; NULL = sin número) de los tutores del alumno en sesión: por ahí le mandamos su matrícula.
DROP PROCEDURE IF EXISTS sp_padre_guardar_telefonos $$
CREATE PROCEDURE sp_padre_guardar_telefonos(IN pIdUsuario INT, IN pTelefonoTutor VARCHAR(255), IN pTelefonoTutor2 VARCHAR(255))
SQL SECURITY INVOKER
BEGIN
    UPDATE cuenta SET telefono_tutor = pTelefonoTutor, telefono_tutor2 = pTelefonoTutor2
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
