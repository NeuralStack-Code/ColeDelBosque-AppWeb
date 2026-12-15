# Colegio del Bosque · panel del administrador rediseñado (2026-12-14)

Base: **la del colegio**. El código que lo usa: `DashboardController::resumen`, `views/admin/home.php`,
`wwwroot/CSS/dashboard.css` y `wwwroot/JavaScript/dashboard.js`, en `master` del repo del colegio.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_procedures_dashboard.sql` | `sp_dashboard.sql` completo. **Nuevos:** `sp_dashboard_colegiaturas_mes` (pagadas, pendientes y vencidas de cada mes del ciclo) y `sp_dashboard_alumnos_ciclo` (alumnos de cada ciclo escolar). **Cambian sin cambiar su firma:** `sp_dashboard_resumen` (agrega `IdCiclo` y `Ciclo` del ciclo activo) y `sp_dashboard_alumnos_por_grupo` (solo los grupos del ciclo activo, ordenados por nivel) | No (DROP + CREATE de procedures) |

No hay tablas nuevas, ni catálogo, ni permisos: el panel sigue usando la misma acción `/dashboard/resumen`.
Se puede correr dos veces, y el código de ahora sigue funcionando con esto puesto (por eso no lleva `espera.txt`).

## Orden

1. Subir esta entrega a `DeployBacklog` y esperar la Action en verde (ensayo en MariaDB 11.8 → aplica `01`).
2. Después, subir el código a `master`:
   - `webService/controllers/DashboardController.php`
   - `webService/business/escolar/DashboardBusiness.php`
   - `webService/models/escolar/DashboardResumen.php`, `ColegiaturaMes.php` (nuevo) y `CicloConteo.php` (nuevo)
   - `webService/views/admin/home.php`
   - `webService/wwwroot/CSS/dashboard.css` (nuevo) y `webService/wwwroot/JavaScript/dashboard.js` (nuevo)
3. Nada manual en el servidor.

## Reglas de los números

- **Colegiaturas por mes**: solo las de tipo `colegiatura` del ciclo activo (la inscripción no). Van del primer
  vencimiento al último del ciclo (octubre a julio), aunque un mes no tenga cobros.
  - *Pagada*: estatus `pagado`.
  - *Vencida*: no pagada y su vencimiento ya pasó.
  - *Pendiente*: no pagada y todavía no vence (las de pago parcial también).
  - *Cobrado* = lo abonado en recibos; *Por cobrar* = monto − descuento − abonado de las no pagadas.
  - "Hoy" llega de PHP en hora de la Ciudad de México (`HoraMexico`), no de `CURDATE()` (la base puede estar en UTC).
- **Alumnos por ciclo**: un alumno cuenta en un ciclo si tiene algún cobro de ese ciclo (colegiatura o inscripción)
  o si está en un grupo de ese ciclo. Así salen también los ciclos pasados.
- **Alumnos por grupo**: los grupos del ciclo activo y los que no tienen ciclo, del nivel más bajo al más alto.

## Revisar después

- Panel del administrador: arriba, 4 tarjetas (alumnos del ciclo, maestros, grupos y saldo).
- *Colegiaturas por mes*: totales del ciclo (pagadas, pendientes y vencidas con lo que falta cobrar) y una columna
  por mes de octubre a julio. Al pasar el mouse (o tocar) una columna salen sus números; el botón *Tabla* muestra
  lo mismo en tabla. El mes en curso dice *Hoy*.
- *Alumnos por ciclo escolar*: una columna por ciclo (los últimos 5), el activo en morado, y la diferencia contra
  el ciclo anterior.
- *Alumnos por grupo*: de Kinder a Sexto, en orden de nivel.
