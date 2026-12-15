# Colegio del Bosque · boletos por familia para mandar por WhatsApp (2026-12-15)

Provisional, mientras no sabemos si las familias ven el correo: el administrador manda cada boleto por WhatsApp.

Base: **la del colegio**. Lo usa `BoletoController::familias` (`views/admin/boletos.php`), en `master`.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_sp_boleto.sql` | `sp_boleto.sql` completo. **Nuevo:** `sp_boleto_familias`: si el evento está abierto y no ha pasado, emite el boleto que le falte a cada alumno al corriente (mismo folio consecutivo y token que el portal) y regresa a todos los alumnos con su boleto. Con adeudo o de baja salen sin QR, como en el portal | Solo emite boletos al abrir la lista (los mismos que emitiría el portal) |
| `02_catalogo_semilla.sql` | Semilla del catálogo regenerada: registra `boleto/familias` (POST, perfil) | Catálogo |
| `03_permisos_familias.sql` | El perfil Administrador puede usar `boleto/familias` | Permisos |

Aditivo: el código de ahora sigue funcionando con esto puesto (por eso no lleva `espera.txt`).

## Orden

1. Subir esta entrega a `DeployBacklog` y esperar la Action en verde.
2. Después, subir a `master`:
   - `webService/controllers/BoletoController.php`
   - `webService/business/eventos/BoletoBusiness.php`
   - `webService/models/eventos/BoletoFamilia.php` (nuevo)
   - `webService/views/admin/boletos.php`
   - `webService/wwwroot/JavaScript/boleto.js` (expone `Boleto.imagen()` y `Boleto.archivo()`)

## Revisar después

- *Eventos y boletos*: cada evento tiene el ícono **Boletos por familia**. Abre la lista de alumnos con su folio,
  su WhatsApp y un filtro por grupo.
- **Computadora**: *WhatsApp* abre el chat de la familia con el mensaje escrito y copia la imagen del boleto
  (se pega con Ctrl+V); si no se puede copiar, la descarga.
- **Celular**: *Compartir* manda la imagen del boleto con su mensaje; se elige WhatsApp y el chat.
- Los alumnos con adeudo salen marcados *Con adeudo: sin boleto*.
