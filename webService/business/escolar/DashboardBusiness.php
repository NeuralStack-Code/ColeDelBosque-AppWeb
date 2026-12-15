<?php
/** Entidad Dashboard: los números del panel del administrador. Procedures: webService/sql/sp/sp_dashboard.sql. */
class DashboardBusiness extends Entity
{
    public int    $IdCiclo = 0;    // 0 = el ciclo activo
    public string $Hoy     = '';   // AAAA-MM-DD, en hora de México

    /** Una fila con los totales (alumnos, maestros, grupos, saldo y pagos). */
    public function summary(): array
    {
        $this->db->command('sp_dashboard_resumen');
        return $this->db->execute();
    }

    /** Cuántos alumnos tiene cada grupo. */
    public function studentsByGroup(): array
    {
        $this->db->command('sp_dashboard_alumnos_por_grupo');
        return $this->db->execute();
    }

    /** Las colegiaturas del ciclo mes por mes: pagadas, pendientes y vencidas (al día $Hoy). */
    public function tuitionByMonth(): array
    {
        $this->db->command('sp_dashboard_colegiaturas_mes');
        $this->db->addParameter('IdCiclo', $this->IdCiclo);
        $this->db->addParameter('Hoy',     $this->Hoy);
        return $this->db->execute();
    }

    /** Cuántos alumnos tuvo cada ciclo escolar. */
    public function studentsByCycle(): array
    {
        $this->db->command('sp_dashboard_alumnos_ciclo');
        return $this->db->execute();
    }
}
