# Colegio del Bosque · cerrar las sesiones de una cuenta (2026-12-16)

Para sacar a quien esté dentro con una cuenta (por ejemplo, después de cambiarle la matrícula), en todos sus
dispositivos. Las sesiones son de PHP y viven en archivos del servidor: no se pueden borrar desde la base. Por eso cada
cuenta lleva un número (`cuenta.sesion_version`) y cada sesión guarda el que tenía su cuenta al entrar. Al cerrar las
sesiones se sube el número, y en su siguiente clic cada sesión vieja vuelve a `/auth/entrar`.

Base: **la del colegio**. Lo usan `webService/libs/SesionCuenta.php` (lo llama el router en cada petición con sesión),
`AuthController::entrar` y `CuentaController::cerrarSesiones`, en `master` del repo del colegio.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_columna_sesion_version.sql` | Agrega `cuenta.sesion_version` (INT NOT NULL DEFAULT 0) | Solo agrega una columna en 0 |
| `02_sp_sesiones.sql` | **Nuevos:** `sp_auth_sesion_version` (la versión de una cuenta) y `sp_cuenta_cerrar_sesiones` (la sube; `notfound`) | No (DROP + CREATE) |
| `03_catalogo_semilla.sql` | Semilla del catálogo regenerada: registra `cuenta/cerrarSesiones` (POST, perfil, sensible) | Catálogo |

Sin permisos aparte: el perfil Desarrollador es EsAdmin y concede todo. Ningún otro perfil lo tiene.
Aditivo: el código de ahora sigue funcionando con esto puesto (por eso no lleva `espera.txt`). Al aplicarla **no se
saca a nadie**: todas las cuentas empiezan en 0, igual que las sesiones que ya estaban abiertas.

## Orden

1. Subir esta entrega a `DeployBacklog` y esperar la Action en verde.
2. Después, subir a `master` (rama `claude/cerrar-sesiones-cuenta`):
   - `webService/libs/SesionCuenta.php` (nuevo)
   - `apiService/index.php` (revisa la sesión antes del catálogo)
   - `webService/controllers/AuthController.php` y `webService/business/sitio/AuthBusiness.php`
   - `webService/controllers/CuentaController.php` y `webService/business/sistema/CuentaBusiness.php`
   - `webService/libs/CatalogoCodigo.php` (`cuenta/cerrarSesiones` es sensible)
   - `webService/views/dev/cuentas.php` (el botón)
3. Nada manual en el servidor.

## Revisar después

- Panel del desarrollador → **Cuentas**: cada fila tiene el ícono **Cerrar sesiones** (flecha saliendo de una puerta).
  Pide confirmación y responde *Sesiones cerradas*.
- Quien estaba dentro con esa cuenta, en su siguiente clic, cae en *Iniciar sesión*; vuelve a entrar con su matrícula.
- Las demás cuentas, incluida la de quien lo pidió, siguen dentro (salvo que cierre las de su propia cuenta).
- Si el procedure faltara o la base fallara, no se saca a nadie: la sesión sigue y queda el aviso en el `error_log`.
