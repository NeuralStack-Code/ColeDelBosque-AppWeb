<?php
/** Model compartido (libs: lo usan Recibos y Grupos, de módulos distintos): una persona (alumno o docente) como opción de una lista. */
class PersonaOpcion extends Model
{
    public ?int   $IdCuenta = null;
    public string $Nombre   = '';
    public ?int   $IdGrupo  = null;   // solo alumnos: para filtrar la lista por grupo
    public ?string $Grupo   = null;
}
