<?php
/**
 * Pantalla de finanzas. La pinta ReciboController::index(). Recibe $base. Su JavaScript llama a /recibo/<método> y, para
 * "Por cobrar" y el cobro de mensualidades, a /colegiatura/listar, /colegiatura/catalogos y /colegiatura/pagar.
 *   Arriba: el mes y sus tarjetas (efectivo, transferencia, gastos, balance); al dar clic en una sale su desglose.
 *   Al centro: por cobrar, por grupo. "Ver movimientos" cambia a la tabla de todos los recibos (para reimprimir).
 *   Nuevo recibo: si es colegiatura o inscripción de un alumno, se elige la mensualidad y se cobra esa; al guardar se abre
 *   el recibo para imprimir.
 */
$title = 'Finanzas | Admin';
$extraCss = ['admin.css'];
$extraJs  = ['finanzas.js'];   // las cuentas (mes y por cobrar), las mismas que usa el panel
$img = $base . '/webService/wwwroot/img';
// can() conoce las pantallas del menú: quien entra a Colegiaturas puede listarlas y cobrarlas
$verCobrar = can('colegiatura/index');
$cobrar = $verCobrar;
?>
<!DOCTYPE html>
<html lang="es">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body>
<?php require __DIR__ . '/../partials/notificador.php'; ?>

    <header class="panel-top">
        <div class="contenedor inner">
            <a href="<?= $base ?>/dashboard/index" class="marca">
                <img src="<?= $img ?>/logo.png" alt="Colegio del Bosque">
                <span>Colegio del Bosque<small>Panel de administración</small></span>
            </a>
            <button class="btn-salir" onclick="cerrarSesion()">Cerrar sesión</button>
        </div>
    </header>

    <a class="volver-panel" href="<?= $base ?>/dashboard/index">
        <svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        Regresar al panel
    </a>

    <section class="admin-wrap">
        <div class="admin-cab">
            <h2>Finanzas</h2>
            <div class="fin-botones">
                <a class="btn btn-fantasma" href="<?= $base ?>/esquemapago/index">Esquemas de pago</a>
                <a class="btn btn-fantasma" href="<?= $base ?>/tiporecibo/index">Tipos de recibo</a>
                <button class="btn btn-primario" onclick="abrirAlta()">+ Nuevo recibo</button>
            </div>
        </div>

        <div class="fin-mes">
            <label for="fPeriodo">Mes</label>
            <select id="fPeriodo"></select>
        </div>

        <!-- Tarjetas del mes: al dar clic se abre su desglose debajo -->
        <div class="kpis fin-kpis">
            <button type="button" class="kpi ingreso" data-k="efectivo"><div class="lbl">Efectivo</div><div class="val" id="kEf">—</div><small>Ver desglose</small></button>
            <button type="button" class="kpi ingreso" data-k="transferencia"><div class="lbl">Transferencia</div><div class="val" id="kTr">—</div><small>Ver desglose</small></button>
            <button type="button" class="kpi egreso" data-k="gastos"><div class="lbl">Gastos</div><div class="val" id="kEg">—</div><small>Ver desglose</small></button>
            <button type="button" class="kpi saldo" data-k="balance"><div class="lbl">Balance</div><div class="val" id="kSaldo">—</div><small>Ver desglose</small></button>
        </div>
        <div class="fin-desglose" id="desglose" hidden></div>

        <!-- Vista principal: quién debe, por grupo -->
        <div id="vCobrar"<?= $verCobrar ? '' : ' hidden' ?>>
            <div class="fin-sub">
                <h3>Por cobrar <span id="cobrarTotal" class="fin-rojo"></span></h3>
                <div class="fin-botones">
                    <select id="fGrupoCobrar" aria-label="Grupo"><option value="">Todos los grupos</option></select>
                    <button type="button" class="btn btn-fantasma" onclick="verMovimientos(true)">Ver movimientos</button>
                </div>
            </div>
            <div class="tabla-scroll">
                <table class="tabla">
                    <thead id="cobrarCab"></thead>
                    <tbody id="cobrarFilas"></tbody>
                </table>
            </div>
            <p class="tabla-vacia" id="cobrarVacio" style="display:none;">Nadie debe nada a la fecha.</p>
            <p class="fin-nota">Lo que falta de cada mes ya vencido o que vence este mes (si pagó a medias, solo el resto).</p>
        </div>

        <!-- Ver movimientos: todos los recibos, para consultarlos o reimprimirlos -->
        <div id="vMov"<?= $verCobrar ? ' hidden' : '' ?>>
            <div class="fin-sub">
                <h3>Movimientos</h3>
                <?php if ($verCobrar): ?>
                <button type="button" class="btn btn-fantasma" onclick="verMovimientos(false)">← Volver a por cobrar</button>
                <?php endif; ?>
            </div>
            <div class="fin-chips" id="fTipos" role="group" aria-label="Tipo de recibo"></div>
            <div class="filtros">
                <div class="f"><label>Naturaleza</label><select id="fNat"><option value="">Todas</option><option value="ingreso">Ingresos</option><option value="gasto">Egresos</option></select></div>
                <div class="f"><label>Año</label><select id="fAnio"><option value="">Todos</option></select></div>
                <div class="f"><label>Mes</label><select id="fMes"><option value="">Todos</option></select></div>
                <div class="f buscar"><label>Buscar</label><input type="text" id="fBuscar" placeholder="Comentario o nombre…"></div>
                <div class="f-btns">
                    <button class="btn btn-fantasma" onclick="limpiar()">Limpiar</button>
                    <button class="btn btn-claro" onclick="exportarCSV()" style="box-shadow:var(--sombra-sm);">⬇ CSV</button>
                </div>
            </div>
            <div class="tabla-scroll">
                <table class="tabla">
                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Concepto</th><th>Naturaleza</th><th>Monto</th><th>Pago</th><th>Comentario</th><th></th></tr></thead>
                    <tbody id="filas"></tbody>
                </table>
            </div>
            <p class="tabla-vacia" id="vacio" style="display:none;">No hay recibos con esos filtros.</p>
        </div>
    </section>

    <dialog class="modal" id="modal">
        <div class="modal-in">
            <h3 id="modalTitulo">Nuevo recibo</h3>
            <form id="form">
                <input type="hidden" id="id_recibo">
                <div class="fila-2">
                    <div class="campo"><label for="tipo_recibo_id">Tipo de recibo</label><select id="tipo_recibo_id"></select></div>
                    <div class="campo"><label for="naturaleza">Naturaleza</label><select id="naturaleza"><option value="ingreso">Ingreso</option><option value="gasto">Gasto</option></select></div>
                </div>
                <div class="fila-2">
                    <div class="campo"><label for="destinatario_tipo">Concepto</label>
                        <select id="destinatario_tipo"><option value="escuela">Escuela</option><option value="alumno">Alumno</option><option value="docente">Docente</option></select>
                    </div>
                    <div class="campo" id="campoGrupo" style="display:none;"><label for="grupo_id">Grupo</label><select id="grupo_id"></select></div>
                </div>
                <div class="campo" id="campoPersona" style="display:none;"><label id="lblPersona" for="cuenta_id">Persona</label><select id="cuenta_id"></select></div>
                <div class="campo" id="campoMensualidad" style="display:none;">
                    <label for="pago_id">Mensualidad que paga</label>
                    <select id="pago_id"></select>
                    <small id="notaMensualidad" class="fin-nota"></small>
                </div>
                <div class="fila-2">
                    <div class="campo"><label for="monto">Monto ($)</label><input type="number" id="monto" min="0" step="0.01" required></div>
                    <div class="campo"><label for="tipo_pago">Tipo de pago</label>
                        <select id="tipo_pago">
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Tarjeta">Tarjeta</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                </div>
                <div class="campo" id="campoFecha"><label for="fecha">Fecha y hora</label><input type="datetime-local" id="fecha"></div>
                <div class="campo" id="campoComentario"><label for="comentario">Comentario</label><textarea id="comentario" placeholder="Opcional"></textarea></div>
                <div class="modal-acciones">
                    <button type="button" class="btn btn-fantasma" onclick="modal.close()">Cancelar</button>
                    <button type="submit" class="btn btn-primario" id="btnGuardar">Guardar e imprimir</button>
                </div>
            </form>
        </div>
    </dialog>

    <script>
        const API = window.BASE_URL + '/recibo';
        const API_COL = window.BASE_URL + '/colegiatura';
        const VER_COBRAR = <?= $verCobrar ? 'true' : 'false' ?>;
        const PUEDE_COBRAR = <?= $cobrar ? 'true' : 'false' ?>;
        const MESES = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        const money = n => (Number(n) < 0 ? '−$' : '$') + Math.abs(Number(n || 0)).toLocaleString('es-MX', { minimumFractionDigits: 2 });
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const hoyD = new Date();
        const mesActual = Finanzas.mesActual();
        const filas = document.getElementById('filas');
        const vacio = document.getElementById('vacio');
        const modal = document.getElementById('modal');
        const form = document.getElementById('form');
        let todos = [], tipos = [], alumnos = [], docentes = [], pagos = [], grupos = [];
        let tipoSel = '';          // chip de tipo de recibo en Movimientos ('' = todos)
        let kpiAbierto = null;     // tarjeta con el desglose abierto

        function cerrarSesion() {
            fetch(window.BASE_URL + '/auth/salir', { method: 'POST' })
                .finally(() => location.href = window.BASE_URL + '/auth/entrar');
        }
        const imprimir = id => location.href = `${window.BASE_URL}/recibo/imprimir?IdRecibo=${id}`;

        // ---- Catálogos ----
        async function cargarCatalogos() {
            const d = (await (await fetch(API + '/catalogos')).json()).data || {};
            tipos = d.tipos || []; alumnos = d.alumnos || []; docentes = d.docentes || [];
            document.getElementById('tipo_recibo_id').innerHTML = tipos.map(t => `<option value="${t.IdTipo}" data-nat="${esc(t.Naturaleza)}">${esc(t.Nombre)}</option>`).join('') || '<option value="">Sin tipos</option>';
            document.getElementById('fMes').innerHTML = '<option value="">Todos</option>' + MESES.slice(1).map((n, i) => `<option value="${String(i + 1).padStart(2, '0')}">${n}</option>`).join('');
            pintarChips();
            // Grupos del formulario: los que tienen alumnos, en el orden de la lista
            const vistos = new Map();
            alumnos.forEach(a => { if (a.IdGrupo && !vistos.has(a.IdGrupo)) vistos.set(a.IdGrupo, a.Grupo); });
            document.getElementById('grupo_id').innerHTML = '<option value="">Todos</option>'
                + [...vistos].sort((a, b) => String(a[1]).localeCompare(String(b[1]), 'es', { numeric: true }))
                    .map(([id, g]) => `<option value="${id}">${esc(g)}</option>`).join('');
        }

        // ---- Datos ----
        async function cargar() {
            const d = await (await fetch(API + '/listar')).json();
            todos = d.data?.items || [];
            const anios = [...new Set(todos.map(r => (r.Fecha || '').slice(0, 4)).filter(Boolean))].sort().reverse();
            const fAnio = document.getElementById('fAnio'), anioSel = fAnio.value;
            fAnio.innerHTML = '<option value="">Todos</option>' + anios.map(a => `<option>${a}</option>`).join('');
            fAnio.value = anioSel;
            pintarPeriodos();
            render();
            pintarKpis();
        }
        async function cargarCobrar() {
            if (!VER_COBRAR) return;
            const [l, c] = await Promise.all([fetch(API_COL + '/listar').then(r => r.json()), fetch(API_COL + '/catalogos').then(r => r.json())]);
            pagos = l.data?.items || [];
            grupos = c.data?.grupos || [];
            const sel = document.getElementById('fGrupoCobrar'), v = sel.value;
            sel.innerHTML = '<option value="">Todos los grupos</option>' + grupos.map(g => `<option value="${g.IdGrupo}">${esc(g.Grado)}</option>`).join('');
            sel.value = v;
            renderCobrar();
        }

        // ---- Mes de las tarjetas ----
        function pintarPeriodos() {
            const sel = document.getElementById('fPeriodo'), v = sel.value || mesActual;
            const meses = [...new Set([mesActual, ...todos.map(r => (r.Fecha || '').slice(0, 7)).filter(Boolean)])].sort().reverse();
            sel.innerHTML = meses.map(m => `<option value="${m}">${MESES[+m.slice(5)]} ${m.slice(0, 4)}</option>`).join('') + '<option value="">Todo</option>';
            sel.value = v;
        }
        const delMes = () => Finanzas.mes(todos, document.getElementById('fPeriodo').value);
        function pintarKpis() {
            const m = delMes();
            kEf.textContent = money(m.efectivo);
            kTr.textContent = money(m.transferencia);
            kEg.textContent = money(m.gastos);
            kSaldo.textContent = money(m.balance);
            if (kpiAbierto) pintarDesglose();
        }
        document.getElementById('fPeriodo').addEventListener('change', pintarKpis);

        // ---- Desglose de una tarjeta ----
        document.querySelectorAll('.fin-kpis .kpi').forEach(k => k.addEventListener('click', () => {
            kpiAbierto = kpiAbierto === k.dataset.k ? null : k.dataset.k;
            document.querySelectorAll('.fin-kpis .kpi').forEach(x => x.classList.toggle('activo', x.dataset.k === kpiAbierto));
            pintarDesglose();
        }));
        function pintarDesglose() {
            const caja = document.getElementById('desglose');
            if (!kpiAbierto) { caja.hidden = true; return; }
            const m = delMes();
            const per = document.getElementById('fPeriodo');
            const titulo = per.options[per.selectedIndex]?.text || '';
            const lista = l => l.length ? `<table class="tabla"><tbody>${l.map(r => `<tr>
                    <td>${esc((r.Fecha || '').slice(8, 10) + '/' + (r.Fecha || '').slice(5, 7))}</td>
                    <td>${esc(r.Destinatario || '—')}</td><td>${esc(r.Comentario || r.TipoNombre || '—')}</td><td>${esc(r.TipoPago || '—')}</td>
                    <td class="num">${money(r.Monto)}</td></tr>`).join('')}</tbody></table>` : '<p class="fin-nota">No hay movimientos.</p>';
            let html = '';
            if (kpiAbierto === 'efectivo') {
                html = `<h4>Ingresos en efectivo · ${esc(titulo)} <span class="fin-verde">${money(m.efectivo)}</span></h4>${lista(m.efectivoLista)}`;
            } else if (kpiAbierto === 'transferencia') {
                html = `<h4>Ingresos por transferencia · ${esc(titulo)} <span class="fin-verde">${money(m.transferencia)}</span></h4>${lista(m.transferenciaLista)}`;
            } else if (kpiAbierto === 'gastos') {
                const porTipo = new Map();
                m.gastosLista.forEach(r => porTipo.set(r.TipoNombre || 'Sin tipo', (porTipo.get(r.TipoNombre || 'Sin tipo') || 0) + Number(r.Monto)));
                html = `<h4>Gastos · ${esc(titulo)} <span class="fin-rojo">${money(m.gastos)}</span></h4>`
                    + (porTipo.size ? `<table class="tabla"><tbody>${[...porTipo].sort((a, b) => b[1] - a[1]).map(([t, monto]) => `<tr><td>${esc(t)}</td><td class="num">${money(monto)}</td></tr>`).join('')}</tbody></table>` : '<p class="fin-nota">No hay gastos.</p>')
                    + `<details><summary>Ver cada gasto</summary>${lista(m.gastosLista)}</details>`;
            } else {
                const ing = m.efectivo + m.transferencia;
                html = `<h4>Balance · ${esc(titulo)} <span>${money(m.balance)}</span></h4>
                    <table class="tabla"><tbody>
                        <tr><td>Ingresos</td><td class="num fin-verde">+${money(ing)}</td></tr>
                        <tr><td>Gastos</td><td class="num fin-rojo">−${money(m.gastos)}</td></tr>
                        <tr><td><strong>Balance del mes</strong></td><td class="num"><strong>${money(m.balance)}</strong></td></tr>
                        <tr><td>En efectivo (entró menos salió)</td><td class="num">${money(m.efectivoNeto)}</td></tr>
                        <tr><td>En bancos (entró menos salió)</td><td class="num">${money(m.bancosNeto)}</td></tr>
                    </tbody></table>`;
            }
            caja.innerHTML = html;
            caja.hidden = false;
        }

        // ---- Por cobrar: por grupo, lo que falta de cada mes vencido o que vence este mes ----
        const saldoDe = Finanzas.saldoDe;
        const conceptoPago = c => c.Tipo === 'inscripcion' ? 'Inscripción' : `${c.Mes ?? ''} ${(c.FechaVencimiento || '').slice(0, 4)}`.trim();
        function renderCobrar() {
            const g = document.getElementById('fGrupoCobrar').value;
            const { cols, alumnos: alumnosMap } = Finanzas.porCobrar(pagos);
            const orden = [...grupos.map(x => x.IdGrupo), null];
            const nombreGrupo = id => grupos.find(x => String(x.IdGrupo) === String(id))?.Grado || 'Sin grupo';
            const total = [...alumnosMap.values()].filter(a => !g || String(a.grupo) === g).reduce((s, a) => s + a.total, 0);
            document.getElementById('cobrarTotal').textContent = money(total);
            document.getElementById('cobrarCab').innerHTML = `<tr><th>Alumno</th>${[...cols.values()].map(n => `<th class="num">${esc(n)}</th>`).join('')}<th class="num">Debe</th></tr>`;
            let html = '';
            const ids = [...new Set([...orden, ...[...alumnosMap.values()].map(a => a.grupo)])];
            ids.forEach(id => {
                if (g && String(id) !== g) return;
                const lista = [...alumnosMap.entries()].filter(([, a]) => String(a.grupo ?? null) === String(id ?? null))
                    .sort((x, y) => x[1].nombre.localeCompare(y[1].nombre, 'es'));
                if (!lista.length) return;
                const tg = lista.reduce((s, [, a]) => s + a.total, 0);
                html += `<tr class="fin-grupo"><td colspan="${cols.size + 1}">${esc(nombreGrupo(id))}</td><td class="num fin-rojo">${money(tg)}</td></tr>`;
                lista.forEach(([cuenta, a]) => {
                    html += `<tr><td>${PUEDE_COBRAR ? `<button type="button" class="enlace-alumno" data-cuenta="${cuenta}" data-grupo="${a.grupo ?? ''}">${esc(a.nombre)}</button>` : esc(a.nombre)}</td>`
                        + [...cols.keys()].map(k => `<td class="num">${a.por[k] ? money(a.por[k]) : ''}</td>`).join('')
                        + `<td class="num fin-rojo"><strong>${money(a.total)}</strong></td></tr>`;
                });
            });
            document.getElementById('cobrarFilas').innerHTML = html;
            document.getElementById('cobrarVacio').style.display = html ? 'none' : 'block';
            document.querySelectorAll('#cobrarFilas .enlace-alumno').forEach(b => b.addEventListener('click', () => cobrarA(b.dataset.cuenta, b.dataset.grupo)));
        }
        document.getElementById('fGrupoCobrar').addEventListener('change', renderCobrar);

        function verMovimientos(si) {
            document.getElementById('vMov').hidden = !si;
            document.getElementById('vCobrar').hidden = si;
        }

        // ---- Movimientos: chips de tipo + filtros ----
        function pintarChips() {
            const caja = document.getElementById('fTipos');
            caja.innerHTML = tipos.map(t =>
                `<button type="button" class="fin-chip${String(t.IdTipo) === tipoSel ? ' activo' : ''}" data-t="${t.IdTipo}" aria-pressed="${String(t.IdTipo) === tipoSel}">${esc(t.Nombre)}</button>`).join('');
            caja.querySelectorAll('.fin-chip').forEach(b => b.addEventListener('click', () => { tipoSel = tipoSel === b.dataset.t ? '' : b.dataset.t; pintarChips(); render(); }));
        }
        // Sin tipo elegido no se lista nada: ella elige qué quiere ver
        function filtrar() {
            if (!tipoSel) return [];
            const nat = fNat.value, anio = fAnio.value, mes = fMes.value, q = fBuscar.value.toLowerCase();
            return todos.filter(r => {
                const f = r.Fecha || '';
                if (nat && r.Naturaleza !== nat) return false;
                if (String(r.IdTipoRecibo) !== tipoSel) return false;
                if (anio && f.slice(0, 4) !== anio) return false;
                if (mes && f.slice(5, 7) !== mes) return false;
                if (q && !`${r.Comentario || ''} ${r.Destinatario || ''}`.toLowerCase().includes(q)) return false;
                return true;
            });
        }
        function render() {
            const f = filtrar();
            filas.innerHTML = '';
            vacio.textContent = tipoSel ? 'No hay recibos con esos filtros.' : 'Elige arriba el tipo de recibo que quieres ver.';
            vacio.style.display = f.length ? 'none' : 'block';
            f.forEach(r => {
                const badge = r.Naturaleza === 'gasto' ? 'pendiente' : 'pagado';
                const signo = r.Naturaleza === 'gasto' ? 'var(--rojo)' : 'var(--verde)';
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${esc((r.Fecha || '').replace('T', ' ').slice(0, 16))}</td>
                    <td>${esc(r.TipoNombre || '—')}</td>
                    <td>${esc(r.Destinatario || '—')}</td>
                    <td><span class="badge-estatus ${badge}">${esc(r.Naturaleza)}</span></td>
                    <td style="color:${signo};font-weight:700;">${money(r.Monto)}</td>
                    <td>${esc(r.TipoPago || '—')}</td>
                    <td>${esc(r.Comentario || '—')}</td>
                    <td><div class="acciones">
                        <a class="icon-btn" href="${window.BASE_URL}/recibo/imprimir?IdRecibo=${r.IdRecibo}" title="Imprimir recibo" style="background:var(--azul-claro);color:var(--azul-marca)"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg></a>
                        <button class="icon-btn editar" title="Editar"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg></button>
                        <button class="icon-btn borrar" title="Eliminar"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg></button>
                    </div></td>`;
                tr.querySelector('.editar').addEventListener('click', () => abrirEdicion(r));
                tr.querySelector('.borrar').addEventListener('click', () => eliminar(r));
                filas.appendChild(tr);
            });
        }
        ['fNat', 'fAnio', 'fMes', 'fBuscar'].forEach(id => document.getElementById(id).addEventListener('input', render));
        function limpiar() { ['fNat', 'fAnio', 'fMes'].forEach(id => document.getElementById(id).value = ''); fBuscar.value = ''; tipoSel = ''; pintarChips(); render(); }

        // Exportar CSV según los filtros en pantalla
        function exportarCSV() {
            const f = filtrar();
            if (!f.length) { window.notify('info', tipoSel ? 'No hay recibos para exportar.' : 'Elige primero el tipo de recibo.'); return; }
            const head = ['Fecha', 'Tipo', 'Concepto', 'Naturaleza', 'Monto', 'Tipo de pago', 'Comentario'];
            const rows = f.map(r => [
                (r.Fecha || '').replace('T', ' ').slice(0, 16),
                r.TipoNombre || '', r.Destinatario || '', r.Naturaleza || '',
                r.Monto, r.TipoPago || '', r.Comentario || ''
            ].map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','));
            const csv = '﻿' + [head.join(','), ...rows].join('\n');
            const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
            const a = document.createElement('a');
            a.href = url; a.download = 'finanzas_' + new Date().toISOString().slice(0, 10) + '.csv';
            a.click(); URL.revokeObjectURL(url);
        }

        // ---- Formulario: tipo → naturaleza; concepto → grupo y persona; colegiatura de alumno → mensualidad ----
        const selTipo = document.getElementById('tipo_recibo_id');
        const nombreTipo = () => (selTipo.options[selTipo.selectedIndex]?.text || '').toLowerCase();
        const esCobroColegiatura = () => PUEDE_COBRAR && !document.getElementById('id_recibo').value
            && document.getElementById('destinatario_tipo').value === 'alumno'
            && /colegiatura|inscripci/.test(nombreTipo());
        selTipo.addEventListener('change', function () {
            const nat = this.options[this.selectedIndex]?.dataset.nat;
            if (nat) document.getElementById('naturaleza').value = nat;
            pintarMensualidad();
        });
        document.getElementById('destinatario_tipo').addEventListener('change', pintarPersona);
        document.getElementById('grupo_id').addEventListener('change', pintarListaPersonas);
        document.getElementById('cuenta_id').addEventListener('change', pintarMensualidad);
        document.getElementById('pago_id').addEventListener('change', ponerMontoMensualidad);

        function pintarPersona() {
            const dt = document.getElementById('destinatario_tipo').value;
            document.getElementById('campoGrupo').style.display = dt === 'alumno' ? 'block' : 'none';
            if (dt === 'escuela') { document.getElementById('campoPersona').style.display = 'none'; pintarMensualidad(); return; }
            document.getElementById('lblPersona').textContent = dt === 'alumno' ? 'Alumno' : 'Docente';
            document.getElementById('campoPersona').style.display = 'block';
            pintarListaPersonas();
        }
        function pintarListaPersonas() {
            const dt = document.getElementById('destinatario_tipo').value;
            const g = document.getElementById('grupo_id').value;
            const lista = dt === 'alumno' ? alumnos.filter(p => !g || String(p.IdGrupo) === g) : docentes;
            document.getElementById('cuenta_id').innerHTML = lista.map(p => `<option value="${p.IdCuenta}">${esc(p.Nombre)}</option>`).join('') || '<option value="">Sin registros</option>';
            pintarMensualidad();
        }
        function pintarMensualidad() {
            const campo = document.getElementById('campoMensualidad');
            const cobro = esCobroColegiatura();
            campo.style.display = cobro ? 'block' : 'none';
            // En un cobro de mensualidad la fecha es la de hoy y el comentario lo pone el sistema ("Colegiatura <mes>")
            document.getElementById('campoFecha').style.display = cobro ? 'none' : 'block';
            document.getElementById('campoComentario').style.display = cobro ? 'none' : 'block';
            if (!cobro) return;
            const cuenta = document.getElementById('cuenta_id').value;
            const ins = /inscripci/.test(nombreTipo());
            const pend = pagos.filter(c => String(c.IdCuenta) === String(cuenta) && saldoDe(c) > 0.005 && (ins ? c.Tipo === 'inscripcion' : c.Tipo !== 'inscripcion'))
                .sort((a, b) => String(a.FechaVencimiento).localeCompare(String(b.FechaVencimiento)));
            document.getElementById('pago_id').innerHTML = pend.map(c =>
                `<option value="${c.IdPago}" data-saldo="${saldoDe(c)}">${esc(conceptoPago(c))} · debe ${money(saldoDe(c))}${c.FechaVencimiento && c.FechaVencimiento < hoyISO() ? ' (vencida)' : ''}</option>`).join('');
            document.getElementById('notaMensualidad').textContent = pend.length
                ? 'Si paga menos de lo que debe, queda como abono y el resto sigue pendiente.'
                : 'Este alumno no debe ninguna mensualidad.';
            ponerMontoMensualidad();
        }
        const hoyISO = () => `${hoyD.getFullYear()}-${String(hoyD.getMonth() + 1).padStart(2, '0')}-${String(hoyD.getDate()).padStart(2, '0')}`;
        function ponerMontoMensualidad() {
            const op = document.getElementById('pago_id').selectedOptions[0];
            if (op) document.getElementById('monto').value = Number(op.dataset.saldo).toFixed(2);
        }

        function abrirAlta() {
            document.getElementById('modalTitulo').textContent = 'Nuevo recibo';
            form.reset();
            document.getElementById('id_recibo').value = '';
            document.getElementById('destinatario_tipo').value = 'escuela';
            document.getElementById('grupo_id').value = '';
            if (selTipo.selectedIndex >= 0) document.getElementById('naturaleza').value = selTipo.options[selTipo.selectedIndex]?.dataset.nat || 'ingreso';
            pintarPersona();
            modal.showModal();
        }
        // Desde "Por cobrar": el recibo de colegiatura con el alumno ya elegido
        function cobrarA(cuenta, grupo) {
            abrirAlta();
            const col = tipos.find(t => /colegiatura/i.test(t.Nombre));
            if (col) { selTipo.value = col.IdTipo; document.getElementById('naturaleza').value = col.Naturaleza || 'ingreso'; }
            document.getElementById('destinatario_tipo').value = 'alumno';
            document.getElementById('grupo_id').value = grupo || '';
            pintarPersona();
            document.getElementById('cuenta_id').value = cuenta;
            pintarMensualidad();
        }
        function abrirEdicion(r) {
            document.getElementById('modalTitulo').textContent = 'Editar recibo';
            document.getElementById('id_recibo').value = r.IdRecibo;
            selTipo.value = r.IdTipoRecibo ?? '';
            document.getElementById('naturaleza').value = r.Naturaleza;
            document.getElementById('destinatario_tipo').value = r.DestinatarioTipo;
            document.getElementById('grupo_id').value = '';
            pintarPersona();
            if (r.DestinatarioTipo !== 'escuela') document.getElementById('cuenta_id').value = r.IdCuenta ?? '';
            document.getElementById('monto').value = Number(r.Monto) || '';
            document.getElementById('tipo_pago').value = r.TipoPago || 'Efectivo';
            document.getElementById('comentario').value = r.Comentario ?? '';
            document.getElementById('fecha').value = (r.Fecha || '').replace(' ', 'T').slice(0, 16);
            modal.showModal();
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('btnGuardar');
            btn.disabled = true;
            try {
                let d;
                if (esCobroColegiatura() && document.getElementById('pago_id').value) {
                    // Cobra esa mensualidad: genera su recibo y marca el mes pagado (o con abono)
                    const fd = new FormData();
                    fd.append('IdPago', document.getElementById('pago_id').value);
                    fd.append('TipoPago', document.getElementById('tipo_pago').value);
                    fd.append('Monto', document.getElementById('monto').value);
                    d = await (await fetch(API_COL + '/pagar', { method: 'POST', body: fd })).json();
                } else {
                    const id = document.getElementById('id_recibo').value;
                    const fd = new FormData();
                    // Cada campo viaja con el nombre de la propiedad del model Recibo
                    fd.append('IdTipoRecibo', selTipo.value);
                    fd.append('Naturaleza', document.getElementById('naturaleza').value);
                    fd.append('DestinatarioTipo', document.getElementById('destinatario_tipo').value);
                    fd.append('IdCuenta', document.getElementById('cuenta_id').value || '');
                    fd.append('Monto', document.getElementById('monto').value);
                    fd.append('TipoPago', document.getElementById('tipo_pago').value);
                    fd.append('Comentario', document.getElementById('comentario').value);
                    fd.append('Fecha', document.getElementById('fecha').value);
                    if (id) fd.append('IdRecibo', id);
                    d = await (await fetch(API + '/guardar', { method: 'POST', body: fd })).json();
                    if (d.success && id) d.data = { IdRecibo: id };
                }
                window.notifyResponse(d);
                if (d.success && d.data?.IdRecibo) { modal.close(); imprimir(d.data.IdRecibo); return; }
                if (d.success) { modal.close(); cargar(); cargarCobrar(); }
            } finally {
                btn.disabled = false;
            }
        });

        async function eliminar(r) {
            if (!await window.confirmar(`¿Eliminar este recibo de ${money(r.Monto)}?`)) return;
            const fd = new FormData(); fd.append('IdRecibo', r.IdRecibo);
            const d = await (await fetch(API + '/eliminar', { method: 'POST', body: fd })).json();
            window.notifyResponse(d);
            if (d.success) { cargar(); cargarCobrar(); }
        }

        (async () => { await cargarCatalogos(); cargar(); cargarCobrar(); })();
    </script>
</body>
</html>
