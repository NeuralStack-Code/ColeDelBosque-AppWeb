<?php
/**
 * Entidad Boleto: los eventos con boletos (festivales) y la validación del QR en la entrada.
 * Procedures: webService/sql/sp/sp_boleto.sql. Los boletos los emite el portal de la familia (PadreBusiness::tickets()).
 */
class BoletoBusiness extends Entity
{
    public ?int    $IdEvento     = null;
    public string  $Nombre       = '';
    public string  $Titulo       = '';
    public ?string $Fecha        = null;   // AAAA-MM-DD
    public ?string $Hora         = null;   // HH:MM
    public ?string $Lugar        = null;
    public ?string $LugarDetalle = null;
    public ?string $Imagen       = null;   // base64; null = sin cambio (al editar)
    public ?string $ImagenTipo   = null;
    public int     $Activo       = 1;
    public string  $Codigo       = '';     // lo que leyó la cámara
    public string  $Token        = '';     // el boleto de la página pública /boleto/ver
    public ?string $Hoy          = null;   // hora de México (la base puede estar en UTC)
    public ?string $Ahora        = null;

    public function list(): array
    {
        $this->db->command('sp_boleto_evento_listar');
        return $this->db->execute();
    }

    public function insert(): array
    {
        $this->db->command('sp_boleto_evento_crear');
        $this->event();
        return $this->db->execute();
    }

    /** 'notfound' si no existe. */
    public function update(): array
    {
        $this->db->command('sp_boleto_evento_editar');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        $this->event();
        return $this->db->execute();
    }

    /** Regresa las filas afectadas; 'en_uso' si ya tiene boletos. */
    public function delete(): array
    {
        $this->db->command('sp_boleto_evento_eliminar');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        return $this->db->execute();
    }

    /** La ilustración del evento (tabla vacía si no tiene). */
    public function photo(): array
    {
        $this->db->command('sp_boleto_evento_foto');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        return $this->db->execute();
    }

    /** Valida el código en la entrada y registra la lectura: una fila con el Resultado. 'notfound' si el evento no existe. */
    public function validate(): array
    {
        $this->db->command('sp_boleto_validar');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        $this->db->addParameter('Codigo',   $this->Codigo);
        $this->db->addParameter('Hoy',      $this->Hoy);
        $this->db->addParameter('Ahora',    $this->Ahora);
        return $this->db->execute();
    }

    /** Las últimas lecturas del evento. */
    /** Emite los boletos que falten (alumnos al corriente) y regresa los de todas las familias del evento. */
    public function families(): array
    {
        $this->db->command('sp_boleto_familias');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        $this->db->addParameter('Hoy',      $this->Hoy);
        $this->db->addParameter('Ahora',    $this->Ahora);
        return $this->db->execute();
    }

    /** El boleto por su token (la página pública del link de WhatsApp). No emite nada. */
    public function ticket(): array
    {
        $this->db->command('sp_boleto_ver');
        $this->db->addParameter('Token', $this->Token);
        $this->db->addParameter('Hoy',   $this->Hoy);
        return $this->db->execute();
    }

    public function readings(): array
    {
        $this->db->command('sp_boleto_lecturas');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        return $this->db->execute();
    }

    private function event(): void
    {
        $this->db->addParameter('Nombre',       $this->Nombre);
        $this->db->addParameter('Titulo',       $this->Titulo);
        $this->db->addParameter('Fecha',        $this->Fecha);
        $this->db->addParameter('Hora',         $this->Hora);
        $this->db->addParameter('Lugar',        $this->Lugar);
        $this->db->addParameter('LugarDetalle', $this->LugarDetalle);
        $this->db->addParameter('Imagen',       $this->Imagen);
        $this->db->addParameter('ImagenTipo',   $this->ImagenTipo);
        $this->db->addParameter('Activo',       $this->Activo);
    }
}
