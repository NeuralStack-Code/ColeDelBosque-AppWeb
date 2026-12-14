<?php
/** Entidad Periodo: los periodos de evaluación (trimestres) de un ciclo. Procedures: webService/sql/sp/sp_periodo.sql. */
class PeriodoBusiness extends Entity
{
    public ?int   $IdPeriodo   = null;
    public ?int   $IdCiclo     = null;
    public int    $Numero      = 0;
    public string $Nombre      = '';
    public string $FechaInicio = '';   // AAAA-MM-DD
    public string $FechaFin    = '';

    public function list(): array
    {
        $this->db->command('sp_periodo_listar');
        $this->db->addParameter('IdCiclo', $this->IdCiclo);
        return $this->db->execute();
    }

    /** Regresa el Id nuevo. 'invalido' si no cabe en el ciclo o se encima; 'dup' si el número ya existe. */
    public function insert(): array
    {
        $this->db->command('sp_periodo_crear');
        $this->db->addParameter('IdCiclo', $this->IdCiclo);
        $this->fields();
        return $this->db->execute();
    }

    /** 'notfound' si no existe; 'invalido' / 'dup' como el alta. */
    public function update(): array
    {
        $this->db->command('sp_periodo_editar');
        $this->db->addParameter('IdPeriodo', $this->IdPeriodo);
        $this->fields();
        return $this->db->execute();
    }

    /** Regresa las filas afectadas (0 = no existía). */
    public function delete(): array
    {
        $this->db->command('sp_periodo_eliminar');
        $this->db->addParameter('IdPeriodo', $this->IdPeriodo);
        return $this->db->execute();
    }

    private function fields(): void
    {
        $this->db->addParameter('Numero',      $this->Numero);
        $this->db->addParameter('Nombre',      $this->Nombre);
        $this->db->addParameter('FechaInicio', $this->FechaInicio);
        $this->db->addParameter('FechaFin',    $this->FechaFin);
    }
}
