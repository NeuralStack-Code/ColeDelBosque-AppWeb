/**
 * Las cuentas de Finanzas, compartidas por la pantalla de Finanzas (views/admin/recibos.php) y el panel
 * (views/admin/home.php + dashboard.js), para que los dos den los mismos números.
 *   Finanzas.mes(recibos, 'AAAA-MM')  → efectivo, transferencia, gastos y balance del mes ('' = todo)
 *   Finanzas.porCobrar(pagos)          → lo que se debe de cada mes ya vencido o que vence este mes, por alumno
 * Los recibos vienen de /recibo/listar y los pagos de /colegiatura/listar.
 */
window.Finanzas = (function () {
    'use strict';

    const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    const dos = n => String(n).padStart(2, '0');
    const hoy = new Date();

    /** AAAA-MM de hoy (hora de la computadora de quien usa el panel). */
    const mesActual = () => `${hoy.getFullYear()}-${dos(hoy.getMonth() + 1)}`;
    /** AAAA-MM-DD del último día de este mes. */
    const finDeMes = () => { const d = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0); return `${d.getFullYear()}-${dos(d.getMonth() + 1)}-${dos(d.getDate())}`; };

    const suma = l => l.reduce((a, r) => a + Number(r.Monto || 0), 0);
    const esEfectivo = r => (r.TipoPago || '') === 'Efectivo';

    /** Lo que entró y salió en un mes. Transferencia = todo ingreso que no fue en efectivo (también tarjeta y cheque). */
    function mes(recibos, periodo) {
        const f = recibos.filter(r => !periodo || (r.Fecha || '').startsWith(periodo));
        const ing = f.filter(r => r.Naturaleza === 'ingreso');
        const gas = f.filter(r => r.Naturaleza === 'gasto');
        const ingEf = ing.filter(esEfectivo), ingTr = ing.filter(r => !esEfectivo(r));
        return {
            ingresos: ing, gastosLista: gas, efectivoLista: ingEf, transferenciaLista: ingTr,
            efectivo: suma(ingEf), transferencia: suma(ingTr), gastos: suma(gas), balance: suma(ing) - suma(gas),
            efectivoNeto: suma(ingEf) - suma(gas.filter(esEfectivo)),
            bancosNeto: suma(ingTr) - suma(gas.filter(r => !esEfectivo(r))),
        };
    }

    const saldoDe = c => (c.Estatus || '').toLowerCase() === 'pagado' ? 0 : Number(c.Saldo || 0);
    const llaveDe = c => c.Tipo === 'inscripcion' ? 'ins' : (c.FechaVencimiento || '').slice(0, 7);

    /**
     * Por cobrar: los pagos con saldo de la inscripción y de los meses vencidos o que vencen este mes.
     * cols: Map llave → nombre corto de la columna (Inscripción, Oct, Nov…), en orden.
     * alumnos: Map IdCuenta → { nombre, grupo, por: { llave: saldo }, total }.
     */
    function porCobrar(pagos) {
        const limite = finDeMes();
        const deben = pagos.filter(c => saldoDe(c) > 0.005 && (c.Tipo === 'inscripcion' || (c.FechaVencimiento && c.FechaVencimiento <= limite)));
        const cols = new Map();
        if (deben.some(c => c.Tipo === 'inscripcion')) cols.set('ins', 'Inscripción');
        deben.filter(c => c.Tipo !== 'inscripcion').sort((a, b) => a.FechaVencimiento.localeCompare(b.FechaVencimiento))
            .forEach(c => cols.set(llaveDe(c), (c.Mes || MESES[+c.FechaVencimiento.slice(5, 7) - 1]).slice(0, 3)));
        const alumnos = new Map();
        let total = 0;
        deben.forEach(c => {
            let a = alumnos.get(c.IdCuenta);
            if (!a) alumnos.set(c.IdCuenta, a = { nombre: c.Alumno, grupo: c.IdGrupo ?? null, por: {}, total: 0 });
            a.por[llaveDe(c)] = (a.por[llaveDe(c)] || 0) + saldoDe(c);
            a.total += saldoDe(c);
            total += saldoDe(c);
        });
        return { cols, alumnos, total };
    }

    /** Suma por grupo de lo que se debe: [{ grupo (IdGrupo o null), total, alumnos }]. */
    function porGrupo(alumnos) {
        const m = new Map();
        alumnos.forEach(a => {
            const g = m.get(a.grupo) || { grupo: a.grupo, total: 0, alumnos: 0 };
            g.total += a.total; g.alumnos++;
            m.set(a.grupo, g);
        });
        return [...m.values()];
    }

    return { MESES, mesActual, finDeMes, mes, porCobrar, porGrupo, saldoDe };
})();
