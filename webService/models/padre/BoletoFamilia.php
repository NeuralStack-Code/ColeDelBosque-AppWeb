<?php
/**
 * Model del boleto de la familia para un evento. Lo carga BoletoFamilia::fromTable() desde sp_padre_boletos.
 * Estado: listo · usado · adeudo · baja. Con adeudo o baja no llegan Folio ni Token (la familia no ve su QR).
 */
class BoletoFamilia extends Model
{
    public int     $IdEvento     = 0;
    public string  $Nombre       = '';
    public string  $Titulo       = '';
    public string  $Fecha        = '';
    public ?string $Hora         = null;
    public ?string $Lugar        = null;
    public ?string $LugarDetalle = null;
    public bool    $TieneImagen  = false;
    public string  $Alumno       = '';
    public ?string $Grado        = null;
    public ?int    $Folio        = null;
    public ?string $Token        = null;   // lo único que lleva el QR
    public ?string $UsadoEn      = null;
    public string  $Estado       = 'listo';
}
