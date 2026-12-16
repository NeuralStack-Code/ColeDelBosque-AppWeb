/**
 * Panel del administrador (views/admin/home.php): pide /dashboard/resumen y pinta los indicadores, las colegiaturas
 * del ciclo activo mes por mes, los alumnos por ciclo escolar y los alumnos por grupo.
 * Los nombres que vienen de la base (grupos, ciclos) se ponen con textContent, nunca como HTML.
 */
(function () {
    'use strict';

    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    const MESES_CORTOS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    const $ = id => document.getElementById(id);
    const num = n => Number(n || 0).toLocaleString('es-MX');
    const money = n => '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const moneyShort = n => '$' + Number(n || 0).toLocaleString('es-MX', { maximumFractionDigits: 0 });
    const plural = (n, uno, varios) => `${num(n)} ${n === 1 ? uno : varios}`;
    // "KINDER" → "Kinder", "QUINTO" → "Quinto"; lo que ya viene bien escrito se respeta
    const nombreGrupo = g => (g && g === g.toUpperCase()) ? g.charAt(0) + g.slice(1).toLowerCase() : (g || 'Sin nombre');

    /** Crea un elemento con clase y texto (el texto siempre como textContent). */
    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function vacio(contenedor, mensaje) {
        contenedor.replaceChildren(el('div', 'dash-empty', mensaje));
    }

    /* ───────────── Tooltip (el mismo para todas las gráficas) ───────────── */
    const tip = $('db-tip');

    /** filas: [{ valor, etiqueta, clave? }]. La clave es la clase del color (pagadas, pendientes, vencidas). */
    function mostrarTip(marca, titulo, filas) {
        const contenido = [el('div', 'db-tip-tit', titulo)];
        filas.forEach(f => {
            const fila = el('div', 'db-tip-fila');
            if (f.clave) fila.append(el('i', 'k-' + f.clave));
            fila.append(el('strong', null, f.valor), el('span', null, f.etiqueta));
            contenido.push(fila);
        });
        tip.replaceChildren(...contenido);
        tip.hidden = false;

        const r = marca.getBoundingClientRect();
        const t = tip.getBoundingClientRect();
        let x = r.left + r.width / 2 - t.width / 2;
        x = Math.max(8, Math.min(x, window.innerWidth - t.width - 8));
        let y = r.top - t.height - 10;
        if (y < 8) y = r.bottom + 10;
        tip.style.left = (x + window.scrollX) + 'px';
        tip.style.top = (y + window.scrollY) + 'px';
    }

    function ocultarTip() { tip.hidden = true; }

    /** Hover, foco con teclado y toque: la marca muestra su tooltip. */
    function conTip(marca, titulo, filas) {
        marca.tabIndex = 0;
        const abrir = () => mostrarTip(marca, titulo, filas);
        marca.addEventListener('pointerenter', abrir);
        marca.addEventListener('pointerleave', ocultarTip);
        marca.addEventListener('focus', abrir);
        marca.addEventListener('blur', ocultarTip);
        marca.addEventListener('click', abrir);
    }
    window.addEventListener('scroll', ocultarTip, { passive: true });

    /* ───────────── Colegiaturas por mes ───────────── */
    function pintarColegiaturas(meses, ciclo, hoy) {
        const cont = $('db-meses');
        const [anioHoy, mesHoy, diaHoy] = hoy.split('-').map(Number);
        const fechaHoy = `${diaHoy} de ${MESES[mesHoy - 1]}`;

        $('db-col-sub').textContent = ciclo
            ? `Ciclo ${ciclo} · vencidas al ${fechaHoy}`
            : 'No hay un ciclo escolar activo.';

        const tot = meses.reduce((a, m) => ({
            pagadas: a.pagadas + m.Pagadas, pendientes: a.pendientes + m.Pendientes, vencidas: a.vencidas + m.Vencidas,
            cobrado: a.cobrado + m.Cobrado, vencido: a.vencido + m.Vencido,
        }), { pagadas: 0, pendientes: 0, vencidas: 0, cobrado: 0, vencido: 0 });

        $('t-pagadas').textContent = num(tot.pagadas);
        $('t-pendientes').textContent = num(tot.pendientes);
        $('t-vencidas').textContent = num(tot.vencidas);
        $('t-cobrado').textContent = `${moneyShort(tot.cobrado)} cobrado`;
        $('t-vencido').textContent = tot.vencidas ? `${moneyShort(tot.vencido)} por cobrar` : 'Todo al corriente';
        $('db-totales').classList.toggle('sin-vencidas', tot.vencidas === 0);

        // Tabla (siempre disponible: es la versión accesible de la gráfica)
        const filas = $('db-col-filas');
        filas.replaceChildren(...meses.map(m => {
            const tr = el('tr');
            tr.append(
                el('th', null, `${MESES[m.Mes - 1].replace(/^./, c => c.toUpperCase())} ${m.Anio}`),
                el('td', null, num(m.Pagadas)), el('td', null, num(m.Pendientes)),
                el('td', m.Vencidas ? 'td-vencidas' : null, num(m.Vencidas)),
                el('td', null, money(m.Cobrado)), el('td', null, money(m.PorCobrar)),
            );
            tr.querySelector('th').scope = 'row';
            return tr;
        }));

        if (!ciclo) { vacio(cont, 'Activa un ciclo escolar para ver sus colegiaturas.'); return; }
        if (!meses.length) { vacio(cont, 'Este ciclo todavía no tiene colegiaturas. Se generan desde los esquemas de pago.'); return; }

        const maxTotal = Math.max(...meses.map(m => m.Pagadas + m.Pendientes + m.Vencidas), 1);
        const tope = escalaBonita(maxTotal);

        const plot = el('div', 'db-plot');
        // Guías horizontales (0, mitad y tope)
        const ejes = el('div', 'db-ejes');
        [tope, tope / 2, 0].forEach(v => {
            const g = el('div', 'db-guia');
            g.append(el('span', null, num(v)));
            ejes.append(g);
        });
        plot.append(ejes);

        const columnas = el('div', 'db-cols');
        meses.forEach(m => {
            const total = m.Pagadas + m.Pendientes + m.Vencidas;
            const esHoy = m.Anio === anioHoy && m.Mes === mesHoy;
            const pct = total ? Math.round(m.Pagadas / total * 100) : 0;

            const col = el('div', 'db-col' + (esHoy ? ' hoy' : ''));
            const barra = el('div', 'db-barra');
            barra.style.height = (total / tope * 100) + '%';
            // De abajo hacia arriba: pagadas, vencidas, pendientes (las vencidas nunca quedan escondidas arriba)
            [['pagadas', m.Pagadas], ['vencidas', m.Vencidas], ['pendientes', m.Pendientes]].forEach(([clave, n]) => {
                if (!n) return;
                const seg = el('span', 'seg s-' + clave);
                seg.style.flexGrow = n;
                barra.append(seg);
            });
            const cap = el('span', 'db-cap', total ? pct + '%' : '');
            barra.prepend(cap);

            const zona = el('div', 'db-zona');
            zona.append(barra);
            col.append(zona, el('span', 'db-mes', MESES_CORTOS[m.Mes - 1]));
            if (esHoy) col.append(el('span', 'db-hoy', 'Hoy'));

            const nombreMes = `${MESES[m.Mes - 1].replace(/^./, c => c.toUpperCase())} ${m.Anio}`;
            col.setAttribute('aria-label', `${nombreMes}: ${m.Pagadas} pagadas, ${m.Vencidas} vencidas, ${m.Pendientes} pendientes`);
            conTip(col, nombreMes, [
                { clave: 'pagadas', valor: num(m.Pagadas), etiqueta: `pagadas · ${moneyShort(m.Cobrado)}` },
                { clave: 'vencidas', valor: num(m.Vencidas), etiqueta: m.Vencidas ? `vencidas · ${moneyShort(m.Vencido)}` : 'vencidas' },
                { clave: 'pendientes', valor: num(m.Pendientes), etiqueta: 'pendientes' },
                { valor: `${pct}%`, etiqueta: 'del mes ya pagado' },
            ]);
            columnas.append(col);
        });
        plot.append(columnas);
        cont.replaceChildren(plot);
    }

    /** Un tope "redondo" para el eje: 47 → 50, 130 → 150. */
    function escalaBonita(max) {
        const paso = Math.pow(10, Math.floor(Math.log10(max)));
        for (const f of [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10]) {
            if (f * paso >= max) return f * paso;
        }
        return max;
    }

    /* ───────────── Alumnos por ciclo escolar ───────────── */
    function pintarCiclos(ciclos) {
        const cont = $('db-ciclos');
        if (!ciclos.length) { vacio(cont, 'Sin ciclos escolares registrados.'); $('db-cic-sub').textContent = ''; return; }

        // Los últimos 5 ciclos, del más antiguo al más reciente
        const lista = ciclos.slice(-5);
        const max = Math.max(...lista.map(c => c.Alumnos), 1);
        const iActivo = lista.findIndex(c => c.Activo);
        const activo = lista[iActivo];
        const anterior = iActivo > 0 ? lista[iActivo - 1] : null;

        const sub = $('db-cic-sub');
        if (activo && anterior) {
            const d = activo.Alumnos - anterior.Alumnos;
            sub.textContent = d === 0
                ? `Igual que en ${anterior.Ciclo}`
                : `${d > 0 ? '+' : '−'}${plural(Math.abs(d), 'alumno', 'alumnos')} respecto a ${anterior.Ciclo}`;
            sub.className = 'db-sub ' + (d > 0 ? 'sube' : d < 0 ? 'baja' : '');
        } else {
            sub.textContent = activo ? `Ciclo activo: ${activo.Ciclo}` : 'Ningún ciclo está activo.';
        }

        const fila = el('div', 'db-cols db-cols-ciclo');
        lista.forEach(c => {
            const col = el('div', 'db-col' + (c.Activo ? ' activo' : ''));
            const barra = el('div', 'db-barra db-barra-sola');
            barra.style.height = Math.max(c.Alumnos / max * 100, c.Alumnos ? 4 : 0) + '%';
            barra.append(el('span', 'db-cap', num(c.Alumnos)));
            const zona = el('div', 'db-zona');
            zona.append(barra);
            col.append(zona, el('span', 'db-mes', c.Ciclo));
            if (c.Activo) col.append(el('span', 'db-hoy', 'Activo'));
            col.setAttribute('aria-label', `${c.Ciclo}: ${plural(c.Alumnos, 'alumno', 'alumnos')}${c.Activo ? ' (ciclo activo)' : ''}`);
            conTip(col, c.Ciclo + (c.Activo ? ' · activo' : ''), [
                { valor: num(c.Alumnos), etiqueta: c.Alumnos === 1 ? 'alumno' : 'alumnos' },
            ]);
            fila.append(col);
        });
        cont.replaceChildren(fila);
    }

    /* ───────────── Alumnos por grupo (ciclo activo) ───────────── */
    function pintarGrupos(grupos, ciclo) {
        const cont = $('db-grupos');
        const total = grupos.reduce((a, g) => a + g.Total, 0);
        $('db-gru-sub').textContent = grupos.length
            ? `${ciclo ? 'Ciclo ' + ciclo + ' · ' : ''}${plural(total, 'alumno', 'alumnos')} en ${plural(grupos.length, 'grupo', 'grupos')}`
            : '';
        if (!grupos.length) { vacio(cont, 'Sin grupos en el ciclo activo.'); return; }

        const max = Math.max(...grupos.map(g => g.Total), 1);
        const lista = el('div', 'db-hbarras');
        grupos.forEach(g => {
            const nombre = nombreGrupo(g.Grado);
            const fila = el('div', 'db-hfila');
            const pista = el('div', 'db-hpista');
            const barra = el('span', 'db-hbarra');
            barra.style.width = Math.max(g.Total / max * 100, g.Total ? 2 : 0) + '%';
            pista.append(barra, el('span', 'db-hval', num(g.Total)));
            fila.append(el('span', 'db-hnom', nombre), pista);
            fila.setAttribute('aria-label', `${nombre}: ${plural(g.Total, 'alumno', 'alumnos')}`);
            conTip(fila, nombre, [{ valor: num(g.Total), etiqueta: g.Total === 1 ? 'alumno' : 'alumnos' }]);
            lista.append(fila);
        });
        cont.replaceChildren(lista);
    }

    /* ───────────── Gráfica / tabla ───────────── */
    document.querySelectorAll('.db-vista button').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabla = btn.dataset.vista === 'tabla';
            document.querySelectorAll('.db-vista button').forEach(b => {
                const on = b === btn;
                b.classList.toggle('activo', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            $('db-col-grafica').hidden = tabla;
            $('db-col-tabla').hidden = !tabla;
            ocultarTip();
        });
    });

    /* ───────────── Carga ───────────── */
    /**
     * Finanzas del mes y por cobrar por grupo (solo si el perfil ve esas secciones). Pide lo mismo que la pantalla de
     * Finanzas y hace las cuentas con finanzas.js, así los dos dan los mismos números.
     */
    async function pintarFinanzas() {
        const pedir = url => fetch(window.BASE_URL + url).then(r => r.json()).catch(() => null);
        if ($('f-efectivo')) {
            const d = await pedir('/recibo/listar');
            if (d && d.success) {
                const m = Finanzas.mes(d.data.items || [], Finanzas.mesActual());
                const [anio, mes] = Finanzas.mesActual().split('-');
                $('db-fin-sub').textContent = `${MESES[+mes - 1].replace(/^./, c => c.toUpperCase())} ${anio}`;
                $('f-efectivo').textContent = money(m.efectivo);
                $('f-transferencia').textContent = money(m.transferencia);
                $('f-gastos').textContent = money(m.gastos);
                $('f-balance').textContent = (m.balance < 0 ? '−' : '') + money(Math.abs(m.balance));
            } else {
                $('db-fin-sub').textContent = 'No se pudieron cargar las finanzas.';
            }
        }
        if ($('db-deb-filas')) {
            const [l, c] = await Promise.all([pedir('/colegiatura/listar'), pedir('/colegiatura/catalogos')]);
            if (!l || !l.success) { $('db-deb-sub').textContent = 'No se pudo cargar lo que se debe.'; return; }
            const { alumnos, total } = Finanzas.porCobrar(l.data.items || []);
            const grupos = (c && c.data && c.data.grupos) || [];
            const orden = id => { const i = grupos.findIndex(g => String(g.IdGrupo) === String(id)); return i < 0 ? 999 : i; };
            const nombre = id => nombreGrupo(grupos.find(g => String(g.IdGrupo) === String(id))?.Grado || (id ? 'Grupo ' + id : 'Sin grupo'));
            const filas = Finanzas.porGrupo(alumnos).sort((a, b) => orden(a.grupo) - orden(b.grupo));
            $('m-cobrar') && ($('m-cobrar').textContent = moneyShort(total), $('m-cobrar').title = money(total));
            $('db-deb-sub').textContent = total ? `${money(total)} en total, de lo vencido y de este mes` : 'Nadie debe nada a la fecha.';
            $('db-deb-filas').replaceChildren(...filas.map(g => {
                const tr = el('tr');
                const th = el('th', null, nombre(g.grupo));
                th.scope = 'row';
                tr.append(th, el('td', null, num(g.alumnos)), el('td', 'td-vencidas', money(g.total)));
                return tr;
            }));
        }
    }

    (async function cargar() {
        let result;
        try {
            result = await (await fetch(window.BASE_URL + '/dashboard/resumen')).json();
        } catch {
            result = null;
        }
        if (!result || !result.success) {
            const msg = (result && result.message) || 'No se pudieron cargar los números del panel.';
            if (window.notify) window.notify('error', msg);
            $('db-col-sub').textContent = msg;
            ['db-meses', 'db-ciclos', 'db-grupos'].forEach(id => vacio($(id), 'Sin datos.'));
            return;
        }

        const d = result.data;
        const r = d.resumen;
        const ciclos = d.alumnosPorCiclo || [];
        const activo = ciclos.find(c => c.Activo);

        // Alumnos: los del ciclo activo (si hay); si no, todas las cuentas de alumno
        $('m-alumnos').textContent = num(activo ? activo.Alumnos : r.Alumnos);
        $('m-alumnos-lbl').textContent = activo ? 'Alumnos del ciclo' : 'Alumnos';
        $('m-alumnos-lbl').title = activo ? `Ciclo ${activo.Ciclo}` : '';
        $('m-maestros').textContent = num(r.Maestros);
        $('m-grupos').textContent = num(r.Grupos);

        pintarColegiaturas(d.colegiaturasMes || [], r.Ciclo, d.hoy);
        pintarFinanzas();
        pintarCiclos(ciclos);
        pintarGrupos(d.alumnosPorGrupo || [], r.Ciclo);
    })();
})();
