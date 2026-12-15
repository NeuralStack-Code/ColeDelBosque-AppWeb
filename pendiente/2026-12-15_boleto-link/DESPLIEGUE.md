# Colegio del Bosque · link público del boleto (2026-12-15)

El mensaje de WhatsApp lleva un link único al boleto (`/boleto/ver?t=TOKEN`). La familia lo abre sin sesión ni
matrícula y ve su QR, con botón para descargarlo. También sigue el camino del Portal de alumnos con la matrícula.

Base: **la del colegio**. Lo usan `BoletoController::ver` y `views/site/boleto.php`, en `master`.

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_sp_boleto.sql` | `sp_boleto.sql` completo. **Nuevo:** `sp_boleto_ver` (el boleto por su token; no emite nada; con adeudo o de baja, sin QR) | No |
| `02_catalogo_semilla.sql` | Semilla regenerada: `boleto/ver` público y `boleto/foto` pasa de `sesion` a `publico` (la ilustración del festival la pinta el boleto del link) | Catálogo |

Aditivo: el código de ahora sigue funcionando con esto puesto.

## Orden

1. `DeployBacklog` → Action en verde.
2. `master`: `BoletoController.php`, `BoletoBusiness.php`, `libs/CatalogoCodigo.php`, `views/site/boleto.php` (nuevo), `views/admin/boletos.php`.

## Revisar después

- Un link `/boleto/ver?t=…` sin sesión muestra el QR, el folio y el botón Descargar; uno inventado dice "No encontramos este boleto".
