-- ============================================================================================
-- Boletos con QR · permisos (2026-12-14). Va DESPUÉS de 03_catalogo_semilla.sql (que registra boleto/* y padre/boletos).
--
--   Administrador  Eventos y boletos (boleto/index) y la cámara (boleto/escaner), con todo lo que cuelga de ellas
--   Padre          padre/boletos ya entra solo: cuelga de padre/index, que el perfil ya concede. Se concede aquí
--                  también por si el perfil se armó a mano.
--
-- Se puede correr dos veces (INSERT IGNORE). No quita nada que alguien haya concedido a mano.
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO PerfilObjeto (IdPerfil, IdObjeto)
SELECT p.IdPerfil, o.IdObjeto
  FROM Perfiles p
  JOIN Componentes c ON c.Clave = 'boleto'
  JOIN Objetos o     ON o.IdComponente = c.IdComponente AND o.Activo = 1 AND o.IdTipoObjeto IN (2, 3)
                    AND o.Acceso = 'perfil'
 WHERE p.Nombre = 'Administrador';

INSERT IGNORE INTO PerfilObjeto (IdPerfil, IdObjeto)
SELECT p.IdPerfil, o.IdObjeto
  FROM Perfiles p
  JOIN Componentes c ON c.Clave = 'padre'
  JOIN Objetos o     ON o.IdComponente = c.IdComponente AND o.Activo = 1 AND o.Clave = 'boletos'
 WHERE p.Nombre = 'Padre'
   AND EXISTS (SELECT 1 FROM PerfilObjeto po JOIN Objetos v ON v.IdObjeto = po.IdObjeto
                WHERE po.IdPerfil = p.IdPerfil AND v.IdComponente = c.IdComponente AND v.Clave = 'index');

-- Un renglón en la bitácora: cambia la revisión y cada sesión vuelve a pedir su menú.
INSERT INTO BitacoraPermisos (Accion, Detalle)
VALUES ('semilla.boletos', JSON_OBJECT('perfiles', JSON_ARRAY('Administrador', 'Padre'), 'componente', 'boleto'));
