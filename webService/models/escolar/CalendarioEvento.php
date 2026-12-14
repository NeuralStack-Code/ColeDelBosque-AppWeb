<?php
/** Model de un evento del calendario del ciclo. Lo carga CalendarioEvento::fromTable() desde sp_calendario_listar y ::fromForm() desde su formulario. */
class CalendarioEvento extends Model
{
    public ?int    $IdEvento    = null;
    public ?int    $IdCiclo     = null;
    public ?int    $IdTipo      = null;
    public ?string $TipoClave   = null;
    public ?string $TipoNombre  = null;
    public ?string $Color       = null;
    public bool    $SinClases   = false;
    public string  $Titulo      = '';
    public ?string $Descripcion = null;
    public string  $FechaInicio = '';     // AAAA-MM-DD
    public string  $FechaFin    = '';     // el último día (inclusivo)
    public ?string $HoraInicio  = null;   // HH:MM; null = todo el día
    public ?string $HoraFin     = null;
    public bool    $Visible     = true;   // lo ven padres y maestros
    public string  $Origen      = 'colegio';
}
