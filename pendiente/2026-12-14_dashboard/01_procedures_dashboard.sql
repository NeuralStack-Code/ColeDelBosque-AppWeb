-- ============================================================================================
-- Panel del administrador rediseñado · procedures (2026-12-14). Generado desde webService/sql/sp/sp_dashboard.sql
-- (copia en SqlNSC/ColegioDelBosque/sql/sp). Idempotente: DROP PROCEDURE IF EXISTS + CREATE.
-- Nuevos: sp_dashboard_colegiaturas_mes y sp_dashboard_alumnos_ciclo. Cambian sin cambiar su firma:
-- sp_dashboard_resumen (agrega IdCiclo y Ciclo) y sp_dashboard_alumnos_por_grupo (solo el ciclo activo, por nivel).
-- El código de ahora sigue funcionando con esto puesto. Requiere MariaDB 10.2+ (WITH RECURSIVE); producción es 11.8.
-- ============================================================================================

-- ============================================================
-- Colegio del Bosque · Procedures del panel del administrador (webService/controllers/DashboardController.php)
-- y del visor de tablas del desarrollador (webService/controllers/TablasController.php).
-- Idempotente (DROP + CREATE). Antes: sp_sistema.sql
-- ============================================================

DELIMITER $$

-- Los números del panel, en una fila (model DashboardResumen), con el ciclo activo (IdCiclo y Ciclo; 0 y '' si no hay).
-- PagosPendientes y PagosPagados se quedan para el código anterior; el panel nuevo usa sp_dashboard_colegiaturas_mes.
DROP PROCEDURE IF EXISTS sp_dashboard_resumen $$
CREATE PROCEDURE sp_dashboard_resumen()
SQL SECURITY INVOKER
BEGIN
    DECLARE vPagado INT DEFAULT (SELECT id_status FROM status WHERE ambito = 'pago' AND clave = 'pagado');
    DECLARE vActivo INT DEFAULT (SELECT id_status FROM status WHERE ambito = 'ciclo' AND clave = 'activo');

    SELECT
        (SELECT COUNT(*) FROM cuenta WHERE permiso_id = 3) AS Alumnos,
        (SELECT COUNT(*) FROM cuenta WHERE permiso_id = 2) AS Maestros,
        (SELECT COUNT(*) FROM grupo) AS Grupos,
        (SELECT COALESCE(SUM(CASE WHEN naturaleza = 'ingreso' THEN monto ELSE -monto END), 0) FROM recibo) AS Saldo,
        (SELECT COUNT(*) FROM colegiatura WHERE status_id <> vPagado) AS PagosPendientes,
        (SELECT COUNT(*) FROM colegiatura WHERE status_id =  vPagado) AS PagosPagados,
        COALESCE((SELECT id_ciclo FROM ciclo WHERE status_id = vActivo LIMIT 1), 0) AS IdCiclo,
        COALESCE((SELECT nombre   FROM ciclo WHERE status_id = vActivo LIMIT 1), '') AS Ciclo;
END $$

-- Cuántos alumnos tiene cada grupo del ciclo activo (model GrupoConteo), del primer grado al último (nivel).
-- Los grupos sin ciclo también salen: así el panel no se queda vacío si a un grupo no se le asignó ciclo.
DROP PROCEDURE IF EXISTS sp_dashboard_alumnos_por_grupo $$
CREATE PROCEDURE sp_dashboard_alumnos_por_grupo()
SQL SECURITY INVOKER
BEGIN
    DECLARE vIdCiclo INT DEFAULT (SELECT id_ciclo FROM ciclo
                                   WHERE status_id = (SELECT id_status FROM status WHERE ambito = 'ciclo' AND clave = 'activo')
                                   LIMIT 1);

    SELECT g.grado AS Grado, COUNT(c.id_cuenta) AS Total
      FROM grupo g
      LEFT JOIN cuenta c ON c.grupo_id = g.id_grupo AND c.permiso_id = 3
     WHERE vIdCiclo IS NULL OR g.ciclo_id = vIdCiclo OR g.ciclo_id IS NULL
     GROUP BY g.id_grupo, g.grado, g.nivel
     ORDER BY COALESCE(g.nivel, 99), g.grado;
END $$

-- Las colegiaturas de un ciclo, mes por mes (model ColegiaturaMes). pIdCiclo = 0 → el ciclo activo.
-- Cada mes va del primer vencimiento al último del ciclo (octubre a julio), aunque un mes no tenga cobros.
-- Solo cuentan las de tipo 'colegiatura' (la inscripción no). Una colegiatura es:
--   pagada    → estatus 'pagado'
--   vencida   → no pagada y su vencimiento ya pasó (antes de pHoy)
--   pendiente → no pagada y todavía no vence (las de pago parcial también)
-- Importes: Cobrado = lo abonado en recibos; PorCobrar = monto − descuento − abonado de las no pagadas; Vencido es
-- la parte de PorCobrar que ya venció. pHoy llega de PHP en hora de México (la base puede estar en UTC).
DROP PROCEDURE IF EXISTS sp_dashboard_colegiaturas_mes $$
CREATE PROCEDURE sp_dashboard_colegiaturas_mes(IN pIdCiclo INT, IN pHoy DATE)
SQL SECURITY INVOKER
BEGIN
    DECLARE vIdCiclo INT DEFAULT NULLIF(pIdCiclo, 0);

    IF vIdCiclo IS NULL THEN
        SELECT id_ciclo INTO vIdCiclo FROM ciclo
         WHERE status_id = (SELECT id_status FROM status WHERE ambito = 'ciclo' AND clave = 'activo')
         LIMIT 1;
    END IF;

    WITH RECURSIVE meses AS (
        SELECT CAST(DATE_FORMAT(MIN(fecha_vencimiento), '%Y-%m-01') AS DATE) AS mes,
               CAST(DATE_FORMAT(MAX(fecha_vencimiento), '%Y-%m-01') AS DATE) AS ultimo
          FROM colegiatura
         WHERE ciclo_id = vIdCiclo AND tipo = 'colegiatura' AND fecha_vencimiento IS NOT NULL
        UNION ALL
        SELECT mes + INTERVAL 1 MONTH, ultimo FROM meses WHERE mes < ultimo
    ),
    cargos AS (
        SELECT CAST(DATE_FORMAT(col.fecha_vencimiento, '%Y-%m-01') AS DATE) AS mes,
               COALESCE(st.clave = 'pagado', 0) AS pagada,
               col.fecha_vencimiento < pHoy AS vencio,
               GREATEST(COALESCE(col.monto, 0) - col.descuento, 0) AS importe,
               (SELECT COALESCE(SUM(r.monto), 0) FROM recibo r WHERE r.colegiatura_id = col.id_pago) AS abonado
          FROM colegiatura col
          LEFT JOIN status st ON st.id_status = col.status_id
         WHERE col.ciclo_id = vIdCiclo AND col.tipo = 'colegiatura' AND col.fecha_vencimiento IS NOT NULL
    )
    SELECT YEAR(m.mes) AS Anio, MONTH(m.mes) AS Mes,
           COALESCE(SUM(c.pagada = 1), 0)                  AS Pagadas,
           COALESCE(SUM(c.pagada = 0 AND c.vencio = 0), 0) AS Pendientes,
           COALESCE(SUM(c.pagada = 0 AND c.vencio = 1), 0) AS Vencidas,
           ROUND(COALESCE(SUM(c.abonado), 0), 2) AS Cobrado,
           ROUND(COALESCE(SUM(CASE WHEN c.pagada = 0 THEN GREATEST(c.importe - c.abonado, 0) END), 0), 2) AS PorCobrar,
           ROUND(COALESCE(SUM(CASE WHEN c.pagada = 0 AND c.vencio = 1 THEN GREATEST(c.importe - c.abonado, 0) END), 0), 2) AS Vencido
      FROM meses m
      LEFT JOIN cargos c ON c.mes = m.mes
     WHERE m.mes IS NOT NULL
     GROUP BY m.mes
     ORDER BY m.mes;
END $$

-- Cuántos alumnos tuvo cada ciclo escolar, del más antiguo al más reciente (model CicloConteo).
-- Un alumno cuenta en un ciclo si tiene algún cobro de ese ciclo (colegiatura o inscripción) o si está en un grupo
-- de ese ciclo. Así salen también los ciclos pasados, aunque el alumno ya haya cambiado de grupo.
DROP PROCEDURE IF EXISTS sp_dashboard_alumnos_ciclo $$
CREATE PROCEDURE sp_dashboard_alumnos_ciclo()
SQL SECURITY INVOKER
BEGIN
    SELECT ci.id_ciclo AS IdCiclo, ci.nombre AS Ciclo, COALESCE(s.clave = 'activo', 0) AS Activo,
           COUNT(DISTINCT a.cuenta_id) AS Alumnos
      FROM ciclo ci
      LEFT JOIN status s ON s.id_status = ci.status_id
      LEFT JOIN (
            SELECT col.ciclo_id, col.cuenta_id
              FROM colegiatura col
              JOIN cuenta c ON c.id_cuenta = col.cuenta_id AND c.permiso_id = 3
            UNION
            SELECT g.ciclo_id, c.id_cuenta
              FROM cuenta c
              JOIN grupo g ON g.id_grupo = c.grupo_id
             WHERE c.permiso_id = 3
      ) a ON a.ciclo_id = ci.id_ciclo
     GROUP BY ci.id_ciclo, ci.nombre, s.clave, ci.fecha_inicio
     ORDER BY ci.fecha_inicio;
END $$

-- ─────────────── Visor de tablas (solo lectura, solo el desarrollador) ───────────────
-- El nombre de la tabla nunca se arma con lo que llega de fuera: siempre se toma de information_schema.

-- Cada tabla de la base con su número exacto de filas (model TablaResumen).
DROP PROCEDURE IF EXISTS sp_tablas_listar $$
CREATE PROCEDURE sp_tablas_listar()
SQL SECURITY INVOKER
BEGIN
    DECLARE vTabla VARCHAR(64);
    DECLARE vFin   INT DEFAULT 0;
    DECLARE cur CURSOR FOR
        SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET vFin = 1;

    DROP TEMPORARY TABLE IF EXISTS tmp_tablas;
    CREATE TEMPORARY TABLE tmp_tablas (Tabla VARCHAR(64), Filas INT);

    OPEN cur;
    recorrer: LOOP
        FETCH cur INTO vTabla;
        IF vFin = 1 THEN LEAVE recorrer; END IF;
        SET @sql = CONCAT('INSERT INTO tmp_tablas SELECT ''', vTabla, ''', COUNT(*) FROM `', vTabla, '`');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END LOOP;
    CLOSE cur;

    SELECT Tabla, Filas FROM tmp_tablas ORDER BY Tabla;
    DROP TEMPORARY TABLE tmp_tablas;
END $$

-- Los nombres de las columnas de una tabla, en su orden. Sin filas = la tabla no existe.
DROP PROCEDURE IF EXISTS sp_tablas_columnas $$
CREATE PROCEDURE sp_tablas_columnas(IN pTabla VARCHAR(64))
SQL SECURITY INVOKER
BEGIN
    SELECT COLUMN_NAME AS Columna
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND CONVERT(TABLE_NAME USING utf8mb4) COLLATE utf8mb4_unicode_ci = pTabla COLLATE utf8mb4_unicode_ci
     ORDER BY ORDINAL_POSITION;
END $$

-- Las primeras pLimite filas de una tabla. 'notfound' si la tabla no existe.
DROP PROCEDURE IF EXISTS sp_tablas_ver $$
CREATE PROCEDURE sp_tablas_ver(IN pTabla VARCHAR(64), IN pLimite INT)
SQL SECURITY INVOKER
BEGIN
    DECLARE vTabla VARCHAR(64) DEFAULT NULL;

    SELECT TABLE_NAME INTO vTabla
      FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
       AND CONVERT(TABLE_NAME USING utf8mb4) COLLATE utf8mb4_unicode_ci = pTabla COLLATE utf8mb4_unicode_ci
     LIMIT 1;

    IF vTabla IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'notfound:Tabla no válida.';
    END IF;

    SET @sql = CONCAT('SELECT * FROM `', vTabla, '` LIMIT ', GREATEST(1, LEAST(500, pLimite)));
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END $$

DELIMITER ;
