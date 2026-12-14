# Colegio del Bosque · boletos con QR para eventos (2026-12-14)

Base: **la del colegio**. El código que lo usa: `BoletoController` (eventos y cámara), `PadreController::boletos`
(el boleto de cada familia) y sus vistas, en `master` del repo del colegio.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_tablas_boletos.sql` | Tablas nuevas: `evento_acceso` (el evento con su ilustración), `boleto` (uno por alumno y evento: folio y token del QR) y `boleto_lectura` (cada lectura de la cámara) | Solo crea (IF NOT EXISTS) |
| `02_procedures_boletos.sql` | `sp_boleto_*` (eventos, foto, validar, lecturas) y `sp_padre.sql` completo con el nuevo `sp_padre_boletos` | No (DROP + CREATE de procedures) |
| `03_catalogo_semilla.sql` | El catálogo regenerado: componente `boleto` (Eventos y boletos, Validar boletos) y `padre/boletos`. **Generado** por `apiService/tools/catalogo/generar_semilla.php` | Llena el catálogo |
| `04_permisos_boletos.sql` | Al perfil **Administrador**, todo `boleto`; al perfil **Padre**, `padre/boletos` | Agrega permisos (INSERT IGNORE) |

Todo es **aditivo** y se puede correr dos veces. No toca ninguna tabla existente; la tabla `evento` del calendario
no se usa ni se cambia. El código de ahora sigue funcionando con esto puesto.

## Orden

1. Subir esta entrega a `DeployBacklog` y esperar la Action en verde (ensayo en MariaDB 11.8 → aplica `01` → `04`).
2. Después, subir el código a `master`. Además de lo de `webService/`, lleva dos cambios de cabeceras:
   `.htaccess` y `apiService/core/security.php` pasan de `camera=()` a `camera=(self)`. **Sin esos dos cambios la
   cámara no abre**: el navegador la bloquea.
3. Nada manual en el servidor.

## Requisitos

- MariaDB 10.10 o mayor (`RANDOM_BYTES` para los tokens). Producción es 11.8.
- La cámara solo funciona con **https**. Producción ya lo tiene.

## Revisar después

- Panel del administrador → **Eventos y boletos** → *+ Nuevo evento*: nombre, título, fecha, hora, lugar e
  ilustración (JPG/PNG/WebP de máximo 2 MB; se guarda en la base, no en el servidor).
- Entrar con una cuenta de alumno: arriba de *Mis calificaciones* aparece **Mis boletos**, sin el QR. El botón
  *Abrir QR* lo muestra en pantalla completa y desde ahí se descarga el boleto (PNG, con el QR).
- Con colegiaturas vencidas sin pagar, el alumno no ve su QR y la cámara lo rechaza ("Colegiaturas pendientes"). Solo cuentan
  las de tipo `colegiatura`: los cobros de libros, la inscripción y los demás cargos **no** bloquean el boleto.
- Panel del administrador → **Validar boletos**: la primera lectura dice *Adelante*; la segunda, *Ya entró* con la
  hora. Todas las lecturas quedan en la bitácora (botón de lista en *Eventos y boletos*).

## Notas

- El QR solo lleva un token aleatorio de 32 caracteres (128 bits). Nunca lleva el Id del alumno ni el folio.
- El folio es consecutivo por evento y se asigna la primera vez que la familia abre su portal (al corriente).
- Las fechas y horas se calculan en hora de la Ciudad de México en PHP (`HoraMexico`), no con `NOW()` de la base.
