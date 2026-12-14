<?php
/** Model de un periodo de evaluación (trimestre) del ciclo. Lo carga Periodo::fromTable() desde sp_periodo_listar y ::fromForm() desde su formulario. */
class Periodo extends Model
{
    public ?int   $IdPeriodo   = null;
    public ?int   $IdCiclo     = null;
    public int    $Numero      = 0;
    public string $Nombre      = '';
    public string $FechaInicio = '';   // AAAA-MM-DD
    public string $FechaFin    = '';
}
