-- ============================================================================================
-- Los maestros también validan boletos (2026-12-17).
--
--   Maestro   la cámara (boleto/escaner) y lo que cuelga de ella (boleto/validar). Lo que la pantalla usa para
--             listar eventos y lecturas ya entra solo por ObjetoUsos. NO se le da Eventos y boletos (boleto/index).
--
-- Desde este cambio los paneles arman sus accesos con lo que el perfil concede, así que el maestro ve "Validar
-- boletos" en su panel sin tocar código. Se puede correr dos veces (INSERT IGNORE).
-- ============================================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO PerfilObjeto (IdPerfil, IdObjeto)
SELECT p.IdPerfil, o.IdObjeto
  FROM Perfiles p
  JOIN Componentes c ON c.Clave = 'boleto'
  JOIN Objetos v     ON v.IdComponente = c.IdComponente AND v.Clave = 'escaner' AND v.IdTipoObjeto = 2
  JOIN Objetos o     ON o.Activo = 1 AND o.Acceso = 'perfil' AND (o.IdObjeto = v.IdObjeto OR o.IdPadre = v.IdObjeto)
 WHERE p.Nombre = 'Maestro';

-- Un renglón en la bitácora: cambia la revisión y cada sesión vuelve a pedir su menú.
INSERT INTO BitacoraPermisos (Accion, Detalle)
VALUES ('semilla.maestro_boletos', JSON_OBJECT('perfiles', JSON_ARRAY('Maestro'), 'pantalla', 'boleto/escaner'));
