-- ============================================================================================
-- Boletos por familia · permisos (2026-12-15): el perfil Administrador puede usar /boleto/familias.
-- Idempotente (INSERT IGNORE).
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO PerfilObjeto (IdPerfil, IdObjeto)
SELECT p.IdPerfil, o.IdObjeto
  FROM Perfiles p
  JOIN Componentes c ON c.Clave = 'boleto'
  JOIN Objetos o     ON o.IdComponente = c.IdComponente AND o.Activo = 1 AND o.Clave = 'familias'
 WHERE p.Nombre = 'Administrador';

INSERT INTO BitacoraPermisos (Accion, Detalle)
VALUES ('semilla.boletos_familias', JSON_OBJECT('perfiles', JSON_ARRAY('Administrador'), 'componente', 'boleto', 'objeto', 'familias'));
