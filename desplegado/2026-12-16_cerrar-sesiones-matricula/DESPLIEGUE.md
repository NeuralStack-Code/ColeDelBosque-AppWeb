# Colegio del Bosque · al cambiar la matrícula se cierran las sesiones (2026-12-16)

Sigue a `2026-12-16_cerrar-sesiones`: si a una cuenta se le pone una matrícula distinta, quien estaba dentro con la
anterior, en cualquier dispositivo, vuelve a *Iniciar sesión* en su siguiente clic. Ya no hace falta dar además
*Cerrar sesiones*.

Base: **la del colegio**. Sin código nuevo: el que ya está en `master` (`webService/libs/SesionCuenta.php`) revisa
`cuenta.sesion_version` en cada petición; esta entrega solo hace que los procedures de edición la suban.

## Qué hace

| Archivo | Qué es | ¿Cambia datos? |
|---|---|---|
| `01_sp_cambio_matricula.sql` | **Cambian sin cambiar su firma:** `sp_cuenta_editar` (Desarrollador → Cuentas) y `sp_persona_editar` (Administrador → Alumnos y Maestros). Si la matrícula guardada es distinta de la que tenía la cuenta, suben `sesion_version` en la misma transacción | No (DROP + CREATE) |

Guardar sin cambiar la matrícula (nombre, grupo, correos, estatus) no saca a nadie. Si el guardado falla (por ejemplo,
matrícula repetida), tampoco: se deshace todo. La comparación es binaria porque la matrícula va cifrada en base64.

Sin catálogo ni permisos nuevos. Requiere `2026-12-16_cerrar-sesiones` (ya en producción). Sin `espera.txt`: el código
de `master` ya funciona con esto.

## Orden

1. Subir esta entrega a `DeployBacklog`. La Action la aplica.
2. Nada en `master` ni a mano en el servidor.

## Revisar después

- Cambiar la matrícula de una cuenta de prueba con una sesión abierta en otro navegador: en su siguiente clic cae en
  *Iniciar sesión*; la matrícula vieja ya no entra y la nueva sí.
- Cambiarle solo el nombre: la sesión sigue.
- Si quien edita se cambia su propia matrícula, también a él lo saca: vuelve a entrar con la nueva.
