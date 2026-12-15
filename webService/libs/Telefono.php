<?php
/**
 * WhatsApp de los tutores: se guarda como 10 dígitos de México (sin lada de país) y encriptado.
 * Acepta lo que la gente escribe: espacios, guiones, paréntesis, +52 o 52 al inicio (y el viejo 521 de celular).
 * No toca la base.
 */
final class Telefono
{
    /** '' si viene vacío; los 10 dígitos si es válido; null si no se puede leer como un número de México. */
    public static function normalize(string $telefono): ?string
    {
        $digitos = preg_replace('/\D+/', '', $telefono) ?? '';
        if ($digitos === '') return '';
        if (strlen($digitos) === 13 && str_starts_with($digitos, '521')) $digitos = substr($digitos, 3);
        if (strlen($digitos) === 12 && str_starts_with($digitos, '52'))  $digitos = substr($digitos, 2);
        return preg_match('/^[1-9]\d{9}$/', $digitos) ? $digitos : null;
    }

    /** Encriptado para la base (null = sin número). */
    public static function encrypt(string $telefono): ?string
    {
        return $telefono === '' ? null : Cifrado::encrypt($telefono);
    }

    /** De la base a 10 dígitos ('' = sin número). */
    public static function decrypt(?string $telefono): string
    {
        return $telefono === null ? '' : (string) Cifrado::decrypt($telefono);
    }
}
