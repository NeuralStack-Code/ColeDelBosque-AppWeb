# Colegio del Bosque · Finanzas: por cobrar, desglose del mes y cobro de mensualidad (2026-12-16)

La pantalla de Finanzas abre con las tarjetas del mes (efectivo, transferencia, gastos, balance; con clic, su
desglose) y la tabla de quién debe, por grupo. "Ver movimientos" muestra la tabla de recibos, filtrada por tipo con
botones. En "Nuevo recibo" se elige el grupo para filtrar a los alumnos y, si es colegiatura o inscripción, la
mensualidad que paga (se cobra esa con `/colegiatura/pagar`). "Guardar e imprimir" abre el recibo de siempre.
El panel (dashboard) muestra lo mismo: por cobrar, las cifras del mes y lo que debe cada grupo.

Base: **la del colegio**. Lo usa `ReciboController::catalogos` (`libs/PersonaOpcion.php`), en `master`.

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_sp_recibo.sql` | `sp_recibo.sql` completo. **Cambia:** `sp_recibo_personas` regresa también `IdGrupo` y `Grupo` (solo alumnos) | No |

Aditivo: el código de ahora sigue funcionando con esto puesto (solo agrega columnas). Sin acciones nuevas: el catálogo
no cambia.

## Orden

1. `DeployBacklog` → Action en verde.
2. `master`: `views/admin/recibos.php`, `views/admin/home.php`, `wwwroot/JavaScript/finanzas.js` (nuevo),
   `wwwroot/JavaScript/dashboard.js`, `wwwroot/CSS/admin.css`, `wwwroot/CSS/dashboard.css`, `libs/PersonaOpcion.php`,
   `controllers/ReciboController.php` y `controllers/ColegiaturaController.php` (la hora del recibo en hora de México).

## Revisar después

- Finanzas: las tarjetas del mes cuadran con los recibos; "Por cobrar" coincide con el total del panel.
- Un cobro de mensualidad marca el mes (pagado o parcial) y abre el recibo con la hora de México.
