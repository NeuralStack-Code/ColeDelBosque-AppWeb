<?php
/** Model de cuántos alumnos tuvo un ciclo escolar (gráfica del panel). Lo carga CicloConteo::fromTable() desde sp_dashboard_alumnos_ciclo. */
class CicloConteo extends Model
{
    public int    $IdCiclo = 0;
    public string $Ciclo   = '';
    public bool   $Activo  = false;
    public int    $Alumnos = 0;
}
