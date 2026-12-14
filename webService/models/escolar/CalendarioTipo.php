<?php
/** Model de un tipo de día del calendario (vacaciones, día no laboral, CTE…). Lo carga CalendarioTipo::fromTable() desde sp_calendario_tipos. */
class CalendarioTipo extends Model
{
    public ?int   $IdTipo    = null;
    public string $Clave     = '';
    public string $Nombre    = '';
    public string $Color     = '#5b3ee0';
    public bool   $SinClases = false;   // ese día no hay clases
}
