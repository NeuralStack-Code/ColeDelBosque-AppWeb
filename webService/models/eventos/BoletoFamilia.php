<?php
/**
 * Model del boleto de una familia para un evento: una fila de sp_boleto_familias. Lleva los datos del evento para
 * que boleto.js lo dibuje igual que en el portal. Sin folio ni token si tiene adeudo o está de baja.
 * Estado: listo · usado · adeudo · baja. Los teléfonos llegan encriptados: el controller los descifra.
 */
class BoletoFamilia extends Model
{
    public ?int    $IdEvento       = null;
    public string  $Nombre         = '';     // del evento (así lo llama boleto.js)
    public string  $Titulo         = '';
    public ?string $Fecha          = null;
    public ?string $Hora           = null;
    public ?string $Lugar          = null;
    public ?string $LugarDetalle   = null;
    public int     $TieneImagen    = 0;
    public ?int    $IdCuenta       = null;
    public string  $Alumno         = '';
    public ?int    $IdGrupo        = null;
    public ?string $Grado          = null;
    public ?int    $Folio          = null;
    public ?string $Token          = null;
    public ?string $UsadoEn        = null;
    public string  $Estado         = '';
    public ?string $TelefonoTutor  = null;
    public ?string $TelefonoTutor2 = null;
}
