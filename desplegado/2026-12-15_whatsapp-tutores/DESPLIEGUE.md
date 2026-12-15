# Colegio del Bosque · WhatsApp de los tutores (2026-12-15)

Base: **la del colegio**. Lo usan `AlumnoController::guardar`/`listar` y `PadreController::resumen`/`guardarCorreos`,
en `master` del repo del colegio.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_columnas_telefono.sql` | Agrega `cuenta.telefono_tutor` y `cuenta.telefono_tutor2` (VARCHAR 255, NULL): el WhatsApp de los tutores, 10 dígitos de México y **encriptado** como los correos | Solo agrega columnas vacías |
| `02_sp_persona.sql` | `sp_persona.sql` completo. **Nuevo:** `sp_persona_guardar_telefonos`. **Cambia sin cambiar su firma:** `sp_persona_listar` (agrega `TelefonoTutor` y `TelefonoTutor2`) | No (DROP + CREATE) |
| `03_sp_padre.sql` | `sp_padre.sql` completo. **Nuevo:** `sp_padre_guardar_telefonos`. **Cambia sin cambiar su firma:** `sp_padre_cuenta` (agrega los dos teléfonos) | No (DROP + CREATE) |

Sin catálogo ni permisos nuevos: se usan las mismas acciones (`/alumno/guardar`, `/padre/guardarCorreos`).
Se puede correr dos veces, y el código de ahora sigue funcionando con esto puesto (por eso no lleva `espera.txt`).

## Orden

1. Subir esta entrega a `DeployBacklog` y esperar la Action en verde.
2. Después, subir a `master`:
   - `webService/libs/Telefono.php` (nuevo) y `webService/libs/CuentasPersona.php`
   - `webService/models/escolar/Persona.php` y `webService/models/padre/CuentaAlumno.php`
   - `webService/business/escolar/PersonaBusiness.php` y `webService/business/padre/PadreBusiness.php`
   - `webService/controllers/AlumnoController.php` y `webService/controllers/PadreController.php`
   - `webService/views/admin/alumnos.php`, `webService/views/padre/home.php` y `webService/wwwroot/CSS/admin.css`
   - `webService/views/partials/header.php` (el botón del encabezado dice "Portal de alumnos")
3. Nada manual en el servidor.

## Revisar después

- **Portal de papás:** la sección *Datos de contacto del tutor* pide dos WhatsApp (opcionales) junto a los correos.
- **Alumnos (admin):** la ficha tiene *WhatsApp del tutor* y *Segundo WhatsApp*; cada fila, un ícono de WhatsApp.
- **Enviar por WhatsApp:** abre el chat de cada familia de la lista (con el filtro de grupo), una por una, con su
  matrícula ya escrita; se da *Enviar* en WhatsApp y *Siguiente familia* aquí. Un renglón por número.
- Acepta `55 1234 5678`, `(722) 555-0101`, `+52 1 722…`; rechaza lo que no sean 10 dígitos.
