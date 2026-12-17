<?php
/**
 * Los accesos de cada panel (administrador, maestro) salen del catálogo de permisos: el panel muestra TODA pantalla
 * que el perfil de la cuenta concede (Catalog::menu), sin escribirla a mano en la vista. Concederle a un perfil una
 * pantalla en "Perfiles y permisos" basta para que aparezca en su panel, con lo que cuelga de ella.
 *
 * Aquí solo vive cómo se ve cada pantalla conocida (título, descripción, ícono y orden). Una pantalla nueva que no
 * esté aquí sale igual, con el nombre que tiene en el catálogo y un ícono genérico.
 *
 *     $this->view('maestro/home', ['accesos' => Accesos::panel(Catalog::menu($this->db), 'maestro')]);
 */
final class Accesos
{
    /** Pantallas que son el inicio de un perfil: no salen como acceso de un panel. */
    private const PANELES = ['/dashboard/index', '/maestro/index', '/padre/index', '/desarrollador/index'];

    /** Ruta => [título, descripción, ícono (lo de adentro del svg)]. En el orden en que salen en el panel. */
    private const CONOCIDAS = [
        '/alumno/index'         => ['Alumnos', 'Altas, edición y bajas', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/>'],
        '/docente/index'        => ['Maestros', 'Altas, edición y bajas', '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/>'],
        '/grupo/index'          => ['Grupos', 'Grupos, materias y maestra', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
        '/materia/index'        => ['Materias', 'Catálogo de materias', '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>'],
        '/recibo/index'         => ['Finanzas', 'Por cobrar, ingresos y gastos', '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>'],
        '/colegiatura/index'    => ['Colegiaturas', 'Registro y estatus de pagos', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>'],
        '/esquemapago/index'    => ['Esquemas de pago', 'Planes de pago y montos por ciclo', '<path d="M3 3h18v4H3z"/><path d="M5 7v13h14V7"/><path d="M9 12h6M9 16h6"/>'],
        '/tiporecibo/index'     => ['Tipos de recibo', 'Conceptos de ingresos y gastos', '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
        '/tipodescuento/index'  => ['Tipos de descuento', 'Becas y descuentos de colegiatura', '<path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>'],
        '/boleto/index'         => ['Eventos y boletos', 'Festivales con boleto QR por familia', '<path d="M2 9a3 3 0 0 0 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 0 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>'],
        '/boleto/escaner'       => ['Validar boletos', 'Cámara para la entrada del evento', '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>'],
        '/ciclo/index'          => ['Ciclo escolar', 'Ciclos y periodos', '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
        '/calificacion/index'   => ['Calificaciones', 'Calificaciones y reportes de los alumnos', '<path d="M3 3v18h18"/><rect x="7" y="12" width="3" height="6"/><rect x="12" y="8" width="3" height="10"/><rect x="17" y="5" width="3" height="13"/>'],
        '/reportecolumna/index' => ['Reporte semanal', 'Columnas que capturan las maestras', '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>'],
        '/reporte/index'        => ['Crear reportes', 'Capturar y enviar el reporte de cualquier grupo', '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>'],
    ];

    /** Cómo se llama una pantalla en el panel del maestro, cuando ahí se dice distinto. En el orden en que salen ahí. */
    private const MAESTRO = [
        '/calificacion/index' => ['Reportes y calificaciones', 'Registra calificaciones y reportes de tus alumnos.', null],
        '/reporte/index'      => ['Reporte semanal', 'Captura cada clase y envía el reporte a los papás.', '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>'],
        '/boleto/escaner'     => ['Validar boletos', 'Escanea el QR de cada familia en la entrada del evento.', null],
    ];

    private const ICONO_GENERICO = '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 12h8M12 8v8"/>';

    /**
     * Los accesos de un panel: cada pantalla del menú de la cuenta (salvo los paneles), en el orden de CONOCIDAS y
     * las nuevas al final. Cada uno: ['ruta', 'titulo', 'descripcion', 'icono'].
     *
     * @param array<int, array<string, mixed>> $menu lo que regresa Catalog::menu()
     * @return list<array{ruta: string, titulo: string, descripcion: string, icono: string}>
     */
    public static function panel(array $menu, string $panel = 'admin'): array
    {
        // El orden: el de su panel (en el del maestro, primero lo suyo) y después el de CONOCIDAS.
        $orden    = array_flip(array_unique([...array_keys($panel === 'maestro' ? self::MAESTRO : []), ...array_keys(self::CONOCIDAS)]));
        $accesos  = [];
        foreach ($menu as $fila) {
            $ruta = (string) ($fila['Ruta'] ?? '');
            if ($ruta === '' || (int) ($fila['Tipo'] ?? 2) !== 2 || in_array($ruta, self::PANELES, true) || isset($accesos[$ruta])) continue;

            [$titulo, $descripcion, $icono] = self::CONOCIDAS[$ruta] ?? [(string) ($fila['Nombre'] ?? $ruta), '', self::ICONO_GENERICO];
            if ($panel === 'maestro' && isset(self::MAESTRO[$ruta])) {
                [$t, $d, $i] = self::MAESTRO[$ruta];
                $titulo = $t; $descripcion = $d; $icono = $i ?? $icono;
            }
            $accesos[$ruta] = ['ruta' => $ruta, 'titulo' => $titulo, 'descripcion' => $descripcion, 'icono' => $icono,
                               'orden' => $orden[$ruta] ?? 1000 + count($accesos)];
        }
        usort($accesos, fn(array $a, array $b): int => $a['orden'] <=> $b['orden']);
        return array_map(fn(array $a): array => array_diff_key($a, ['orden' => 0]), $accesos);
    }
}
