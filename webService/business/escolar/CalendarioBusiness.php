<?php
/** Entidad Calendario: los eventos del calendario de un ciclo y sus tipos de día. Procedures: webService/sql/sp/sp_calendario.sql. */
class CalendarioBusiness extends Entity
{
    public ?int    $IdEvento     = null;
    public ?int    $IdCiclo      = null;
    public ?int    $IdTipo       = null;
    public string  $Titulo       = '';
    public ?string $Descripcion  = null;
    public string  $FechaInicio  = '';     // AAAA-MM-DD
    public string  $FechaFin     = '';     // el último día (inclusivo)
    public ?string $HoraInicio   = null;   // HH:MM; null = todo el día
    public ?string $HoraFin      = null;
    public int     $Visible      = 1;      // 1 = lo ven padres y maestros
    public string  $Origen       = 'colegio';
    public int     $SoloVisibles = 0;

    public function types(): array
    {
        $this->db->command('sp_calendario_tipos');
        return $this->db->execute();
    }

    public function list(): array
    {
        $this->db->command('sp_calendario_listar');
        $this->db->addParameter('IdCiclo',      $this->IdCiclo);
        $this->db->addParameter('SoloVisibles', $this->SoloVisibles);
        return $this->db->execute();
    }

    /** Regresa el Id nuevo. 'notfound' si el ciclo no existe; 'invalido' si el tipo no existe. */
    public function insert(): array
    {
        $this->db->command('sp_calendario_crear');
        $this->db->addParameter('IdCiclo', $this->IdCiclo);
        $this->db->addParameter('Origen',  $this->Origen);
        $this->fields();
        return $this->db->execute();
    }

    /** 'notfound' si no existe. */
    public function update(): array
    {
        $this->db->command('sp_calendario_editar');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        $this->fields();
        return $this->db->execute();
    }

    /** Solo fechas y horas (arrastrar o estirar en el calendario). 'notfound' si no existe. */
    public function move(): array
    {
        $this->db->command('sp_calendario_mover');
        $this->db->addParameter('IdEvento',    $this->IdEvento);
        $this->db->addParameter('FechaInicio', $this->FechaInicio);
        $this->db->addParameter('FechaFin',    $this->FechaFin);
        $this->db->addParameter('HoraInicio',  $this->HoraInicio);
        $this->db->addParameter('HoraFin',     $this->HoraFin);
        return $this->db->execute();
    }

    /** Regresa las filas afectadas (0 = no existía). */
    public function delete(): array
    {
        $this->db->command('sp_calendario_eliminar');
        $this->db->addParameter('IdEvento', $this->IdEvento);
        return $this->db->execute();
    }

    private function fields(): void
    {
        $this->db->addParameter('IdTipo',      $this->IdTipo);
        $this->db->addParameter('Titulo',      $this->Titulo);
        $this->db->addParameter('Descripcion', $this->Descripcion);
        $this->db->addParameter('FechaInicio', $this->FechaInicio);
        $this->db->addParameter('FechaFin',    $this->FechaFin);
        $this->db->addParameter('HoraInicio',  $this->HoraInicio);
        $this->db->addParameter('HoraFin',     $this->HoraFin);
        $this->db->addParameter('Visible',     $this->Visible);
    }
}
