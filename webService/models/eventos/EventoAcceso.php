<?php
/** Model del evento con boletos. Lo carga EventoAcceso::fromTable() desde sp_boleto_evento_listar y fromForm() desde su formulario. */
class EventoAcceso extends Model
{
    public ?int    $IdEvento     = null;
    public string  $Nombre       = '';     // Festival Navideño 2026
    public string  $Titulo       = '';     // Una luz para el mundo
    public string  $Fecha        = '';     // AAAA-MM-DD
    public ?string $Hora         = null;   // HH:MM
    public ?string $Lugar        = null;
    public ?string $LugarDetalle = null;
    public bool    $Activo       = true;
    public bool    $TieneImagen  = false;
    public int     $Emitidos     = 0;
    public int     $Entradas     = 0;
}
