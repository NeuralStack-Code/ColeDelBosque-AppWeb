<?php
/**
 * Lector del calendario escolar oficial de la SEP (educación básica): https://calendarioescolar.sep.gob.mx/
 *
 * La SEP no publica API ni archivo .ics: su página arma el calendario en HTML, un <span class="day …"> por día con
 * clases que dicen qué es ese día (vacaciones, suspension, cte-ordinario…). Aquí se lee esa cuadrícula y se convierte
 * en eventos para el calendario del colegio. Lo usa CalendarioController::vistaPrevia() y la carga inicial del paquete SQL.
 *
 * SEIEM (Estado de México) aplica el mismo calendario federal; su único ajuste para básica es el 2 de marzo como acto
 * cívico estatal SIN suspensión (va en ESTATALES).
 *
 * Si la SEP cambia su página, parse() deja de encontrar días y lanza la excepción: hay que ajustar CLASES o el XPath.
 */
final class CalendarioSep
{
    public const URL = 'https://calendarioescolar.sep.gob.mx/';

    /** Clase de la SEP → clave del tipo de día (tabla calendario_tipo). Las demás clases (start, end, inter…) solo pintan. */
    private const CLASES = [
        'inicio-clases'           => 'inicio_clases',
        'fin-clases'              => 'fin_clases',
        'vacaciones'              => 'vacaciones',
        'suspension'              => 'no_laboral',
        'cte-intensivo'           => 'cte',
        'cte-ordinario'           => 'cte',
        'evaluacion'              => 'evaluacion',
        'registro-calificaciones' => 'calificaciones',
        'preinscripciones'        => 'preinscripcion',
        'jornada-concientizacion' => 'conmemorativo',
        'negritas'                => 'conmemorativo',   // "Negrillas: días conmemorativos o de reflexión"
    ];

    /** Tipos que se juntan en un solo evento cuando los días se siguen (saltando fines de semana y días sin clases). */
    private const RANGOS = ['vacaciones', 'cte', 'evaluacion', 'preinscripcion'];

    /** Días con nombre fijo (MM-DD). Los de lunes recorrido (Constitución, Juárez, Revolución) se calculan en dayName(). */
    private const NOMBRES = [
        '01-01' => 'Año Nuevo',
        '01-06' => 'Día de Reyes',
        '02-05' => 'Aniversario de la Constitución',
        '02-24' => 'Día de la Bandera',
        '03-18' => 'Aniversario de la Expropiación Petrolera',
        '03-21' => 'Natalicio de Benito Juárez',
        '05-01' => 'Día del Trabajo',
        '05-05' => 'Batalla de Puebla',
        '05-10' => 'Día de las Madres',
        '05-15' => 'Día del Maestro',
        '09-07' => 'Jornada de concientización sobre el abuso sexual y el maltrato infantil',
        '09-15' => 'Ceremonia del Grito de Independencia',
        '09-16' => 'Día de la Independencia',
        '11-02' => 'Día de Muertos',
        '11-20' => 'Aniversario de la Revolución Mexicana',
        '12-25' => 'Navidad',
    ];

    /** Ajustes del Estado de México (SECTI / SEIEM) para educación básica. */
    private const ESTATALES = [
        '03-02' => ['conmemorativo', 'Aniversario de la fundación del Estado de México', 'Acto cívico estatal, sin suspensión de clases.'],
    ];

    private const MESES = ['enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
                           'agosto' => 8, 'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12];

    /**
     * Descarga la página del ciclo que empieza en $anio (2026 → 2026-2027). La portada trae el ciclo vigente; los
     * anteriores viven en /2025-2026. Regresa [html, url]. Lanza RuntimeException si la SEP no responde.
     */
    public static function download(int $anio): array
    {
        $ciclo = $anio . '-' . ($anio + 1);
        $html  = self::fetch(self::URL);
        if (self::cycleOf($html) === $ciclo) return [$html, self::URL];

        $url  = self::URL . $ciclo;
        $html = self::fetch($url);
        if (self::cycleOf($html) !== $ciclo) {
            throw new RuntimeException("La SEP todavía no publica el calendario $ciclo.");
        }
        return [$html, $url];
    }

    /** El ciclo que dice la página ('2026-2027'), o null. */
    public static function cycleOf(string $html): ?string
    {
        return preg_match('/Calendario\s+Escolar\s+(\d{4})\s*\S{1,3}\s*(\d{4})/iu', $html, $m) ? "$m[1]-$m[2]" : null;
    }

    /**
     * Lee la cuadrícula: ['2026-08-31' => ['inicio_clases'], '2026-12-21' => ['vacaciones'], …] (solo los días marcados).
     * Lanza RuntimeException si no encuentra el calendario (la SEP cambió su página).
     */
    public static function parse(string $html): array
    {
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);
        $token = fn(string $class) => "contains(concat(' ', normalize-space(@class), ' '), ' $class ')";
        $dias  = [];
        $meses = 0;
        foreach ($xpath->query("//div[{$token('month')}]") as $month) {
            $header = trim((string) $xpath->evaluate("string(.//div[{$token('month-header')}])", $month));
            if (!preg_match('/^(\p{L}+)\s+(\d{4})$/u', $header, $m) || !isset(self::MESES[mb_strtolower($m[1])])) continue;
            [$mes, $anio] = [self::MESES[mb_strtolower($m[1])], (int) $m[2]];
            $meses++;

            foreach ($xpath->query(".//div[{$token('days')}]/span[{$token('day')}]", $month) as $span) {
                $dia = (int) trim($span->textContent);
                if ($dia < 1 || !checkdate($mes, $dia, $anio)) continue;
                $tipos = [];
                foreach (preg_split('/\s+/', trim($span->getAttribute('class'))) as $class) {
                    if (isset(self::CLASES[$class])) $tipos[] = self::CLASES[$class];
                }
                if ($tipos) $dias[sprintf('%04d-%02d-%02d', $anio, $mes, $dia)] = array_values(array_unique($tipos));
            }
        }
        if ($meses < 10 || count($dias) < 20) {
            throw new RuntimeException('No se pudo leer el calendario de la SEP: su página cambió.');
        }
        ksort($dias);
        return $dias;
    }

    /**
     * Convierte los días en eventos: [['Clave', 'Titulo', 'Descripcion', 'FechaInicio', 'FechaFin'], …] ordenados.
     * Junta los rangos (vacaciones del 21 dic al 5 ene en un solo evento), quita los días no laborales que caen dentro
     * de unas vacaciones, y un conmemorativo que ya es día no laboral. $ciclo ('2026-2027') nombra las preinscripciones.
     */
    public static function events(array $dias, string $ciclo, bool $edomex = true): array
    {
        $porTipo = [];
        foreach ($dias as $fecha => $tipos) {
            foreach ($tipos as $tipo) $porTipo[$tipo][] = $fecha;
        }
        if ($edomex) {
            [$a, $b] = array_map('intval', explode('-', $ciclo));
            foreach (self::ESTATALES as $md => [$tipo]) {
                $fecha = ((int) substr($md, 0, 2) >= 8 ? $a : $b) . '-' . $md;
                $porTipo[$tipo][] = $fecha;
            }
        }
        $sinClases = array_fill_keys(array_merge($porTipo['vacaciones'] ?? [], $porTipo['no_laboral'] ?? []), true);

        $eventos = [];
        foreach ($porTipo as $tipo => $fechas) {
            sort($fechas);
            $fechas = array_values(array_unique($fechas));
            $rangos = in_array($tipo, self::RANGOS, true) ? self::ranges($fechas, $sinClases) : array_map(fn($f) => [$f, $f], $fechas);
            foreach ($rangos as [$inicio, $fin]) {
                $eventos[] = ['Clave' => $tipo, 'FechaInicio' => $inicio, 'FechaFin' => $fin] + self::title($tipo, $inicio, $fin, $ciclo);
            }
        }

        // Fuera: días no laborales dentro de unas vacaciones (25 dic, 1 ene) y conmemorativos que ya son día no laboral.
        $vacaciones = array_filter($eventos, fn($e) => $e['Clave'] === 'vacaciones');
        $noLaboral  = array_column(array_filter($eventos, fn($e) => $e['Clave'] === 'no_laboral'), 'FechaInicio');
        $eventos = array_values(array_filter($eventos, function ($e) use ($vacaciones, $noLaboral) {
            if ($e['Clave'] === 'conmemorativo' && in_array($e['FechaInicio'], $noLaboral, true)) return false;
            if ($e['Clave'] !== 'no_laboral') return true;
            foreach ($vacaciones as $v) if ($e['FechaInicio'] >= $v['FechaInicio'] && $e['FechaInicio'] <= $v['FechaFin']) return false;
            return true;
        }));

        $orden = array_flip(['inicio_clases', 'vacaciones', 'no_laboral', 'cte', 'calificaciones', 'evaluacion', 'preinscripcion', 'conmemorativo', 'fin_clases']);
        usort($eventos, fn($x, $y) => [$x['FechaInicio'], $orden[$x['Clave']] ?? 99] <=> [$y['FechaInicio'], $orden[$y['Clave']] ?? 99]);
        return $eventos;
    }

    /**
     * Los periodos de evaluación que salen del calendario: cada "registro de calificaciones" cierra uno. El primero
     * empieza con las clases y el último termina con ellas. [['Numero', 'Nombre', 'FechaInicio', 'FechaFin'], …]
     */
    public static function periods(array $eventos): array
    {
        $inicio = $fin = null;
        $cortes = [];
        foreach ($eventos as $e) {
            if ($e['Clave'] === 'inicio_clases')  $inicio = $e['FechaInicio'];
            if ($e['Clave'] === 'fin_clases')     $fin    = $e['FechaInicio'];
            if ($e['Clave'] === 'calificaciones') $cortes[] = $e['FechaInicio'];
        }
        sort($cortes);
        if ($inicio === null || !$cortes) return [];
        $fin ??= end($cortes);

        $nombres = count($cortes) === 3 ? ['Primer trimestre', 'Segundo trimestre', 'Tercer trimestre'] : [];
        $periodos = [];
        $desde = $inicio;
        foreach ($cortes as $i => $corte) {
            $hasta = $i === count($cortes) - 1 ? max($corte, $fin) : $corte;
            $periodos[] = ['Numero' => $i + 1, 'Nombre' => $nombres[$i] ?? 'Periodo ' . ($i + 1), 'FechaInicio' => $desde, 'FechaFin' => $hasta];
            $desde = (new DateTimeImmutable($corte))->modify('+1 day')->format('Y-m-d');
        }
        return $periodos;
    }

    /* ───────────────────────────────────────────────────────────────────────────── */

    private static function fetch(string $url): string
    {
        $agent = 'Mozilla/5.0 (compatible; ColegioDelBosque-Calendario/1.0)';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
                                    CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 15, CURLOPT_USERAGENT => $agent]);
            $html = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            if ($html === false || $code !== 200) {
                throw new RuntimeException('La página de la SEP no respondió' . ($error !== '' ? " ($error)." : " (HTTP $code)."));
            }
            return (string) $html;
        }
        $html = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 15, 'user_agent' => $agent]]));
        if ($html === false) throw new RuntimeException('La página de la SEP no respondió.');
        return $html;
    }

    /** Fechas ordenadas → rangos [inicio, fin]: sigue el rango si entre un día y otro solo hay fin de semana o días sin clases. */
    private static function ranges(array $fechas, array $sinClases): array
    {
        $rangos = [];
        foreach ($fechas as $fecha) {
            $n = count($rangos);
            if ($n > 0 && self::bridged($rangos[$n - 1][1], $fecha, $sinClases)) {
                $rangos[$n - 1][1] = $fecha;
            } else {
                $rangos[] = [$fecha, $fecha];
            }
        }
        return $rangos;
    }

    private static function bridged(string $desde, string $hasta, array $sinClases): bool
    {
        $d = (new DateTimeImmutable($desde))->modify('+1 day');
        $h = new DateTimeImmutable($hasta);
        for ($i = 0; $d < $h; $d = $d->modify('+1 day')) {
            if (++$i > 6) return false;                                                     // más de una semana: otro rango
            if ((int) $d->format('N') < 6 && !isset($sinClases[$d->format('Y-m-d')])) return false;
        }
        return true;
    }

    private static function title(string $tipo, string $inicio, string $fin, string $ciclo): array
    {
        [$a, $b] = array_map('intval', explode('-', $ciclo));
        $mes = (int) substr($inicio, 5, 2);
        $titulo = match ($tipo) {
            'inicio_clases'  => 'Inicio de clases',
            'fin_clases'     => 'Fin de clases',
            'vacaciones'     => in_array($mes, [12, 1], true) ? 'Vacaciones de invierno' : (in_array($mes, [3, 4], true) ? 'Vacaciones de Semana Santa' : 'Vacaciones'),
            'no_laboral'     => self::dayName($inicio) ?? 'Suspensión de labores docentes',
            'cte'            => $inicio !== $fin ? 'Consejo Técnico Escolar · fase intensiva' : 'Consejo Técnico Escolar',
            'evaluacion'     => 'Comunicación de resultados de la evaluación',
            'calificaciones' => 'Registro de calificaciones',
            'preinscripcion' => 'Preinscripciones ciclo ' . ($a + 1) . '-' . ($b + 1),
            'conmemorativo'  => self::dayName($inicio) ?? 'Día conmemorativo',
            default          => 'Calendario SEP',
        };
        $descripcion = match ($tipo) {
            'no_laboral'     => 'Suspensión de labores docentes (calendario SEP).',
            'cte'            => 'Sin clases para los alumnos: sesión del Consejo Técnico Escolar.',
            'preinscripcion' => 'Preescolar, primer grado de primaria y primer grado de secundaria.',
            'conmemorativo'  => 'Día conmemorativo o de reflexión (no se suspenden clases).',
            default          => null,
        };
        $estatal = self::ESTATALES[substr($inicio, 5)] ?? null;
        if ($estatal !== null && $estatal[0] === $tipo) [, $titulo, $descripcion] = $estatal;
        return ['Titulo' => $titulo, 'Descripcion' => $descripcion];
    }

    /** Nombre del día festivo: los fijos (NOMBRES) y los que la ley recorre a lunes. null si no se conoce. */
    private static function dayName(string $fecha): ?string
    {
        $d = new DateTimeImmutable($fecha);
        $lunes = (int) $d->format('N') === 1;
        $semana = intdiv((int) $d->format('j') - 1, 7) + 1;                 // 1 = primer lunes del mes, 3 = tercero
        $mes = (int) $d->format('n');
        if ($lunes && $mes === 2 && $semana === 1)  return 'Día de la Constitución';
        if ($lunes && $mes === 3 && $semana === 3)  return 'Natalicio de Benito Juárez';
        if ($lunes && $mes === 11 && $semana === 3) return 'Aniversario de la Revolución Mexicana';
        return self::NOMBRES[$d->format('m-d')] ?? null;
    }
}
