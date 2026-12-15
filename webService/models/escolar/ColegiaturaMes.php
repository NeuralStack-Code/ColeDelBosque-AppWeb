<?php
/** Model de las colegiaturas de un mes del ciclo (gráfica del panel). Lo carga ColegiaturaMes::fromTable() desde sp_dashboard_colegiaturas_mes. */
class ColegiaturaMes extends Model
{
    public int   $Anio       = 0;
    public int   $Mes        = 0;     // 1 a 12
    public int   $Pagadas    = 0;
    public int   $Pendientes = 0;     // no pagadas que todavía no vencen (las de pago parcial también)
    public int   $Vencidas   = 0;     // no pagadas con el vencimiento ya pasado
    public float $Cobrado    = 0.0;   // lo abonado en recibos
    public float $PorCobrar  = 0.0;   // monto − descuento − abonado de las no pagadas
    public float $Vencido    = 0.0;   // la parte de PorCobrar que ya venció
}
