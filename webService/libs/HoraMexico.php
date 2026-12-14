<?php
/**
 * La fecha y la hora del colegio (Ciudad de México), sin depender de la zona del servidor ni de la base (que puede
 * estar en UTC: después de las 6 de la tarde CURDATE() ya sería "mañana"). La usan los boletos (BoletoController y
 * PadreController): qué eventos siguen vigentes, qué colegiaturas ya vencieron y a qué hora entró cada familia.
 */
final class HoraMexico
{
    private const ZONE = 'America/Mexico_City';

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(self::ZONE));
    }

    /** AAAA-MM-DD */
    public static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    /** AAAA-MM-DD HH:MM:SS */
    public static function timestamp(): string
    {
        return self::now()->format('Y-m-d H:i:s');
    }
}
