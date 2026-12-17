<?php
/**
 * Panel del administrador: su pantalla de inicio.
 *   /dashboard/index    → pantalla del panel
 *   /dashboard/resumen  → sus números (totales, colegiaturas por mes, alumnos por ciclo y por grupo)
 * La URL anterior /administrador redirige a /dashboard/index (tabla Rutas).
 */
class DashboardController extends Controller
{
    public const MODULE = 'escolar';

    public function index(): void
    {
        $this->view('admin/home', [
            'nombre'  => $this->user() ?? 'Administrador',
            'accesos' => Accesos::panel($this->db ? Catalog::menu($this->db) : []),   // lo que su perfil concede
        ]);
    }

    public function resumen(): void
    {
        $this->api->command('Escolar', 'Dashboard', 'Summary');
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $resumen = DashboardResumen::fromRow($result->row() ?? []);

        // Colegiaturas del ciclo activo, mes por mes (vencidas al día de hoy en hora de México)
        $this->api->command('Escolar', 'Dashboard', 'TuitionByMonth');
        $this->api->addParameter('IdCiclo', 'I', $resumen->IdCiclo);
        $this->api->addParameter('Hoy',     'D', HoraMexico::today());
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $colegiaturas = ColegiaturaMes::fromTable($result->table());

        $this->api->command('Escolar', 'Dashboard', 'StudentsByCycle');
        $result = $this->api->execute();
        if ($result->status()) $this->failure($result);
        $alumnosPorCiclo = CicloConteo::fromTable($result->table());

        $this->api->command('Escolar', 'Dashboard', 'StudentsByGroup');
        $result = $this->api->execute();

        if (!$result->status()) {
            $this->success('Métricas obtenidas.', [
                'resumen'         => $resumen,
                'hoy'             => HoraMexico::today(),
                'colegiaturasMes' => $colegiaturas,
                'alumnosPorCiclo' => $alumnosPorCiclo,
                'alumnosPorGrupo' => GrupoConteo::fromTable($result->table()),
            ]);
        } else {
            $this->failure($result);
        }
    }
}
