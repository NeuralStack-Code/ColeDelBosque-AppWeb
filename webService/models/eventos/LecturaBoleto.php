<?php
/**
 * Model de una lectura de la cámara: el resultado de sp_boleto_validar (una) o la bitácora de sp_boleto_lecturas (varias).
 * Resultado: valido · usado · adeudo · baja · otro_evento · cerrado · invalido.
 */
class LecturaBoleto extends Model
{
    public const RESULTS = ['valido', 'usado', 'adeudo', 'baja', 'otro_evento', 'cerrado', 'invalido'];

    public ?int    $IdLectura    = null;
    public string  $Resultado    = '';
    public ?string $Fecha        = null;
    public ?int    $Folio        = null;
    public ?string $Alumno       = null;
    public ?string $Grado        = null;
    public ?string $Lector       = null;
    public ?string $UsadoEn      = null;   // la entrada válida (la primera)
    public ?string $EventoBoleto = null;   // otro_evento: de qué evento es el boleto
    public int     $Entradas     = 0;      // entradas del evento hasta ahora
}
