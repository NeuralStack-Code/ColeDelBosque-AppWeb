# Colegio del Bosque · los maestros validan boletos y los paneles salen de los permisos (2026-12-17)

Los paneles del administrador y del maestro ya no tienen los accesos escritos a mano: muestran TODA pantalla que el
perfil de la cuenta concede (catálogo de permisos, `libs/Accesos.php`). Concederle una pantalla a un perfil en
"Perfiles y permisos" basta para que salga en su panel; al marcarla se marcan también sus acciones.

Base: **la del colegio**.

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_permisos_maestro_boletos.sql` | El perfil Maestro recibe la cámara (`boleto/escaner`) y `boleto/validar`. No recibe Eventos y boletos | Permisos |

Va antes que el código, pero el código de ahora no lo necesita para funcionar.

## Orden

1. `DeployBacklog` → Action en verde.
2. `master`: `libs/Accesos.php` (nuevo), `controllers/DashboardController.php`, `controllers/MaestroController.php`,
   `views/admin/home.php`, `views/maestro/home.php`, `views/admin/boletos_escaner.php`, `wwwroot/CSS/admin.css`,
   `wwwroot/CSS/dashboard.css`, `wwwroot/CSS/maestro.css`.

## Revisar después

- Un maestro ve "Validar boletos" en su panel; la cámara abre y "Volver al panel" regresa a `/maestro`.
- El panel del administrador muestra sus accesos de siempre y además Esquemas de pago, Tipos de recibo y Tipos de
  descuento, que ya tenía concedidos.
