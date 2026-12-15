<?php
/**
 * Boletos con QR para eventos y festivales (solo el administrador).
 *   /boleto/index           → pantalla de los eventos (alta, edición, cierre, bitácora)
 *   /boleto/escaner         → pantalla de la cámara que valida los boletos en la entrada
 *   /boleto/listar          → los eventos, con boletos emitidos y entradas
 *   /boleto/guardar         → alta o cambio de un evento (con su ilustración)
 *   /boleto/eliminar        → baja de un evento sin boletos
 *   /boleto/foto            → la ilustración del evento (también la ve la familia: acceso 'sesion')
 *   /boleto/validar         → valida un QR leído por la cámara y registra la lectura
 *   /boleto/listarLecturas  → la bitácora de lecturas de un evento
 *   /boleto/familias        → el boleto de cada familia (emite los que falten) para mandarlo por WhatsApp
 *   /boleto/ver?t=TOKEN     → página pública del boleto (el link del WhatsApp): sin sesión, solo con el token
 * Los boletos los emite el portal de la familia (/padre/boletos): uno por alumno y por evento.
 */
class BoletoController extends Controller
{
    public const MODULE = 'eventos';

    /** La ilustración: hasta 2 MB, JPG, PNG o WebP. Se guarda en la base (base64), no en el servidor. */
    private const IMAGE_MAX   = 2 * 1024 * 1024;
    private const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function index(): void
    {
        $this->view('admin/boletos');
    }

    public function escaner(): void
    {
        $this->view('admin/boletos_escaner');
    }

    public function listar(): void
    {
        $this->api->command('Eventos', 'Boleto', 'List');
        $result = $this->api->execute();

        if (!$result->status()) {
            $this->success('Eventos obtenidos.', ['items' => EventoAcceso::fromTable($result->table()), 'hoy' => HoraMexico::today()]);
        } else {
            $this->failure($result);
        }
    }

    /** Sin IdEvento es un alta; con él, un cambio. La ilustración llega como archivo (Imagen); sin archivo se queda la que tenía. */
    public function guardar(EventoAcceso $evento): void
    {
        $this->ensure($evento->Nombre !== '' && mb_strlen($evento->Nombre) <= 80, 'El nombre del evento es obligatorio (máximo 80 caracteres).');
        $this->ensure($evento->Titulo !== '' && mb_strlen($evento->Titulo) <= 120, 'El título es obligatorio (máximo 120 caracteres).');
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $evento->Fecha);
        $this->ensure($fecha !== false && $fecha->format('Y-m-d') === $evento->Fecha, 'Revisa la fecha del evento.');
        $this->ensure($evento->Hora === null || (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $evento->Hora), 'Revisa la hora (HH:MM).');
        $this->ensure(mb_strlen((string) $evento->Lugar) <= 80 && mb_strlen((string) $evento->LugarDetalle) <= 80, 'El lugar admite máximo 80 caracteres por línea.');

        [$imagen, $tipo] = $this->uploadedImage();

        if (!$evento->IdEvento) {
            $this->api->command('Eventos', 'Boleto', 'Insert');
        } else {
            $this->api->command('Eventos', 'Boleto', 'Update');
            $this->api->addParameter('IdEvento', 'I', $evento->IdEvento);
        }
        $this->api->addParameter('Nombre',       'S', $evento->Nombre);
        $this->api->addParameter('Titulo',       'S', $evento->Titulo);
        $this->api->addParameter('Fecha',        'D', $evento->Fecha);
        $this->api->addParameter('Hora',         'S', $evento->Hora);
        $this->api->addParameter('Lugar',        'S', $evento->Lugar);
        $this->api->addParameter('LugarDetalle', 'S', $evento->LugarDetalle);
        $this->api->addParameter('Imagen',       'S', $imagen);
        $this->api->addParameter('ImagenTipo',   'S', $tipo);
        $this->api->addParameter('Activo',       'B', $evento->Activo);
        $result = $this->api->execute();

        if (!$result->status()) {
            if (!$evento->IdEvento) $this->success('Evento creado.', ['IdEvento' => $result->id()], 201);
            $this->success('Evento actualizado.');
        } else {
            $this->failure($result);
        }
    }

    public function eliminar(int $IdEvento): void
    {
        $this->api->command('Eventos', 'Boleto', 'Delete');
        $this->api->addParameter('IdEvento', 'I', $IdEvento);
        $result = $this->api->execute();

        if (!$result->status()) {
            $this->ensure($result->affected() > 0, 'No se encontró el evento.', 404);
            $this->success('Evento eliminado.');
        } else {
            $this->failure($result);
        }
    }

    /** La ilustración del evento, como imagen (no JSON). La pintan el boleto de la familia y la pantalla de eventos. */
    public function foto(int $IdEvento): void
    {
        $this->api->command('Eventos', 'Boleto', 'Photo');
        $this->api->addParameter('IdEvento', 'I', $IdEvento);
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);

        $row = $result->row();
        $this->ensure($row !== null, 'El evento no tiene imagen.', 404);
        $bytes = base64_decode((string) $row['Imagen'], true);
        $this->ensure($bytes !== false && in_array($row['ImagenTipo'], self::IMAGE_TYPES, true), 'La imagen del evento no es válida.', 404);

        header('Content-Type: ' . $row['ImagenTipo']);
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, max-age=600');
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }

    /**
     * Lo que leyó la cámara. El QR solo lleva el token del boleto (32 caracteres hexadecimales); se toma el primero que
     * aparezca en el texto. Se registra siempre, pase o no. El resultado se pinta en verde (valido) o en rojo (lo demás).
     */
    public function validar(int $IdEvento, string $Codigo = ''): void
    {
        $Codigo = mb_substr($Codigo, 0, 255);
        $this->ensure($Codigo !== '', 'No se leyó ningún código.');
        $token = preg_match('/[0-9a-f]{32}/i', $Codigo, $m) ? strtolower($m[0]) : $Codigo;

        $this->api->command('Eventos', 'Boleto', 'Validate');
        $this->api->addParameter('IdEvento', 'I', $IdEvento);
        $this->api->addParameter('Codigo',   'S', $token);
        $this->api->addParameter('Hoy',      'D', HoraMexico::today());
        $this->api->addParameter('Ahora',    'S', HoraMexico::timestamp());
        $result = $this->api->execute();

        if (!$result->status()) {
            $lectura = LecturaBoleto::fromRow($result->row() ?? []);
            $this->success($lectura->Resultado === 'valido' ? 'Acceso permitido.' : 'Acceso denegado.', ['lectura' => $lectura]);
        } else {
            $this->failure($result);
        }
    }

    /**
     * Provisional, mientras no sabemos si las familias ven el correo: el administrador manda cada boleto por WhatsApp.
     * Emite el boleto de los alumnos al corriente que aún no lo tienen (mismo folio y QR que verían en su portal).
     */
    public function familias(int $IdEvento): void
    {
        $this->ensure($IdEvento > 0, 'Falta el evento.');
        $this->api->command('Eventos', 'Boleto', 'Families');
        $this->api->addParameter('IdEvento', 'I', $IdEvento);
        $this->api->addParameter('Hoy',      'D', HoraMexico::today());
        $this->api->addParameter('Ahora',    'S', HoraMexico::timestamp());
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);

        $boletos = BoletoFamilia::fromTable($result->table());
        foreach ($boletos as $boleto) {
            $boleto->TelefonoTutor  = Telefono::decrypt($boleto->TelefonoTutor);
            $boleto->TelefonoTutor2 = Telefono::decrypt($boleto->TelefonoTutor2);
        }
        $this->success('Boletos por familia.', ['items' => $boletos]);
    }

    /**
     * Página pública de un boleto: la abre el link que se manda por WhatsApp. No pide sesión ni matrícula; el token
     * (32 caracteres al azar) es la llave. Con adeudo, de baja o con un link que no existe, la página no muestra QR.
     */
    public function ver(string $t = ''): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: private, no-store');

        $boleto = null;
        $token = strtolower(trim($t));
        if (preg_match('/^[0-9a-f]{32}$/', $token)) {
            $this->api->command('Eventos', 'Boleto', 'Ticket');
            $this->api->addParameter('Token', 'S', $token);
            $this->api->addParameter('Hoy',   'D', HoraMexico::today());
            $result = $this->api->execute();
            if (!$result->status() && $result->row() !== null) $boleto = BoletoFamilia::fromRow($result->row());
        }
        $this->view('site/boleto', ['boleto' => $boleto]);
    }

    public function listarLecturas(int $IdEvento): void
    {
        $this->api->command('Eventos', 'Boleto', 'Readings');
        $this->api->addParameter('IdEvento', 'I', $IdEvento);
        $result = $this->api->execute();

        if (!$result->status()) {
            $this->success('Lecturas obtenidas.', ['items' => LecturaBoleto::fromTable($result->table())]);
        } else {
            $this->failure($result);
        }
    }

    /** [base64, tipo] de la imagen subida, o [null, null] si no se subió ninguna. Corta si no es una imagen válida. */
    private function uploadedImage(): array
    {
        $file = $_FILES['Imagen'] ?? null;
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];

        $this->ensure($file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']), 'No se pudo subir la imagen. Prueba con otra de máximo 2 MB.');
        $this->ensure($file['size'] > 0 && $file['size'] <= self::IMAGE_MAX, 'La imagen pesa más de 2 MB.');
        $info = @getimagesize($file['tmp_name']);
        $this->ensure($info !== false && in_array($info['mime'], self::IMAGE_TYPES, true), 'La imagen debe ser JPG, PNG o WebP.');

        return [base64_encode((string) file_get_contents($file['tmp_name'])), $info['mime']];
    }
}
