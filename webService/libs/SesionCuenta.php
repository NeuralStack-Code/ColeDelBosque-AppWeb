<?php
/**
 * Cerrar las sesiones de una cuenta en todos sus dispositivos. Las sesiones son de PHP (archivos en el servidor), así
 * que no se pueden borrar desde la base: cada cuenta lleva un número, cuenta.sesion_version, y cada sesión guarda el
 * que tenía su cuenta al entrar ($_SESSION['sesion_version']). /cuenta/cerrarSesiones sube el de la cuenta, y en su
 * siguiente petición cada sesión vieja ya no coincide y se cierra sola.
 *
 *     SesionCuenta::version($db, $idCuenta);   // al entrar (AuthController::entrar)
 *     SesionCuenta::revisar($db);              // en cada petición con sesión (apiService/index.php, antes del catálogo)
 *
 * Una sesión anterior a esto no trae el número: cuenta como 0, el valor con el que empiezan todas las cuentas.
 * Si la consulta falla (por ejemplo, la base todavía sin el procedure), nadie se queda fuera: la sesión sigue.
 */
final class SesionCuenta
{
    /** La versión de sesión de la cuenta; null si la cuenta ya no existe o no se pudo leer. */
    public static function version(?mysqli $db, int $idCuenta): ?int
    {
        return self::leer($db, $idCuenta)['version'];
    }

    /** Si la cuenta en sesión ya no existe o le cerraron las sesiones, cierra esta sesión (queda como visitante). */
    public static function revisar(?mysqli $db): void
    {
        $idCuenta = Catalog::account();
        if ($idCuenta === 0) return;

        $leido = self::leer($db, $idCuenta);
        if (!$leido['ok']) return;   // no se pudo saber: no se saca a nadie por un error

        if ($leido['version'] === null || $leido['version'] !== (int) ($_SESSION['sesion_version'] ?? 0)) {
            $_SESSION = [];
            session_regenerate_id(true);   // el id viejo deja de servir
        }
    }

    /** @return array{ok:bool, version:?int} ok = la consulta respondió; version null = la cuenta ya no existe */
    private static function leer(?mysqli $db, int $idCuenta): array
    {
        if ($db === null || $idCuenta <= 0) return ['ok' => false, 'version' => null];
        try {
            Loader::activate('sitio');   // AuthBusiness
            $api = new ServerApi($db);
            $api->command('Sitio', 'Auth', 'SessionVersion');
            $api->addParameter('IdCuenta', 'I', $idCuenta);
            $result = $api->execute();
        } catch (Throwable $ex) {
            error_log('[SesionCuenta] ' . $ex->getMessage());
            return ['ok' => false, 'version' => null];
        }
        if ($result->status()) {
            error_log('[SesionCuenta] ' . $result->message());
            return ['ok' => false, 'version' => null];
        }
        $row = $result->row();
        return ['ok' => true, 'version' => $row === null ? null : (int) ($row['Version'] ?? 0)];
    }
}
