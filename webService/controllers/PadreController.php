<?php

/**
 * Portal del alumno y su familia (solo el rol padre/alumno): solo lectura, salvo los correos y WhatsApp de sus tutores.
 *   /padre/index           → pantalla
 *   /padre/resumen         → su grupo, calificaciones del ciclo activo, pagos y correos de tutor
 *   /padre/guardarCorreos  → a qué correos llega el reporte semanal y a qué WhatsApp su matrícula
 *   /padre/boletos         → sus boletos (QR) para los eventos que vienen; los emite si le faltan y está al corriente
 * La URL anterior /padre redirige a /padre/index (tabla Rutas).
 */
class PadreController extends Controller
{
    public const MODULE = 'padre';

    public function index(): void
    {
        $this->view('padre/home', ['nombre' => $this->user()]);
    }

    public function resumen(): void
    {
        $cuenta = $this->cuenta();

        $this->api->command('Padre', 'Padre', 'ActiveCycle');
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $idCiclo = (int) ($result->row()['IdCiclo'] ?? 0);

        $this->api->command('Padre', 'Padre', 'Grades');
        $this->api->addParameter('IdCuenta', 'I', $cuenta->IdCuenta);
        $this->api->addParameter('IdGrupo',  'I', $cuenta->IdGrupo);
        $this->api->addParameter('IdCiclo',  'I', $idCiclo);
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $calificaciones = CalificacionMateria::fromTable($result->table());

        $this->api->command('Padre', 'Padre', 'Payments');
        $this->api->addParameter('IdCuenta', 'I', $cuenta->IdCuenta);
        $result = $this->api->execute();

        if (!$result->status()) {
            $pagos = Colegiatura::fromTable($result->table());
            foreach ($pagos as $pago) Recargo::completar($pago);   // las mismas cantidades que ve el administrador
            $this->success('Resumen obtenido.', [
                'grado'          => (string) $cuenta->Grado,
                'calificaciones' => $calificaciones,
                'pagos'          => $pagos,
                'correoTutor'    => $cuenta->CorreoTutor  === null ? '' : (string) Cifrado::decrypt($cuenta->CorreoTutor),
                'correoTutor2'   => $cuenta->CorreoTutor2 === null ? '' : (string) Cifrado::decrypt($cuenta->CorreoTutor2),
                'telefonoTutor'  => Telefono::decrypt($cuenta->TelefonoTutor),
                'telefonoTutor2' => Telefono::decrypt($cuenta->TelefonoTutor2),
            ]);
        } else {
            $this->failure($result);
        }
    }

    /** Los correos son opcionales: vacío o un correo válido. Se guardan encriptados. */
    public function guardarCorreos(string $CorreoTutor = '', string $CorreoTutor2 = '',
                                   string $TelefonoTutor = '', string $TelefonoTutor2 = ''): void
    {
        $correo1 = $this->correoTutor($CorreoTutor);
        $correo2 = $this->correoTutor($CorreoTutor2);
        $tel1    = $this->telefonoTutor($TelefonoTutor);
        $tel2    = $this->telefonoTutor($TelefonoTutor2);

        $this->api->command('Padre', 'Padre', 'SaveEmails');
        $this->api->addParameter('IdUsuario',    'I', $this->userId());
        $this->api->addParameter('CorreoTutor',  'S', $correo1 === '' ? null : Cifrado::encrypt($correo1));
        $this->api->addParameter('CorreoTutor2', 'S', $correo2 === '' ? null : Cifrado::encrypt($correo2));
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);

        $this->api->command('Padre', 'Padre', 'SavePhones');
        $this->api->addParameter('IdUsuario',      'I', $this->userId());
        $this->api->addParameter('TelefonoTutor',  'S', Telefono::encrypt($tel1));
        $this->api->addParameter('TelefonoTutor2', 'S', Telefono::encrypt($tel2));
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);

        $this->success('Datos de contacto guardados.');
    }

    /**
     * Un boleto por evento abierto que no ha pasado. Con colegiaturas vencidas (o de baja) el boleto llega sin QR:
     * la pantalla le pide ponerse al corriente. Las fechas van en hora de México (HoraMexico).
     */
    public function boletos(): void
    {
        $cuenta = $this->cuenta();

        $this->api->command('Padre', 'Padre', 'Tickets');
        $this->api->addParameter('IdCuenta', 'I', $cuenta->IdCuenta);
        $this->api->addParameter('Hoy',      'D', HoraMexico::today());
        $this->api->addParameter('Ahora',    'S', HoraMexico::timestamp());
        $result = $this->api->execute();

        if (!$result->status()) {
            $this->success('Boletos obtenidos.', ['items' => BoletoFamilia::fromTable($result->table())]);
        } else {
            $this->failure($result);
        }
    }

    /** La cuenta del alumno en sesión; corta con 404 si no tiene. */
    private function cuenta(): CuentaAlumno
    {
        $this->api->command('Padre', 'Padre', 'Account');
        $this->api->addParameter('IdUsuario', 'I', $this->userId());
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $this->ensure($result->row() !== null, 'No se encontró tu cuenta.', 404);
        return CuentaAlumno::fromRow($result->row());
    }

    /** '' o el correo en minúsculas; corta si no es válido. */
    /** WhatsApp opcional: vacío o 10 dígitos de México. Se guarda encriptado. */
    private function telefonoTutor(string $telefono): string
    {
        $numero = Telefono::normalize($telefono);
        $this->ensure($numero !== null, 'Revisa el WhatsApp: deben ser 10 dígitos.');
        return (string) $numero;
    }

    private function correoTutor(string $correo): string
    {
        if ($correo === '') return '';
        $this->ensure(strlen($correo) <= 100 && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false, 'Revisa el correo: no parece válido.');
        return strtolower($correo);
    }
}
