<?php
/** Pantalla de eventos con boletos (QR). La pinta BoletoController::index(). Recibe $base. Su JavaScript llama a /boleto/<método>. */
$title = 'Eventos y boletos | Admin';
$extraCss = ['admin.css', 'boleto.css'];
$extraJs  = ['vendor/qrcode-generator-1.4.4.js', 'boleto.js'];
$img = $base . '/webService/wwwroot/img';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
    .ev-titulo { display: block; color: var(--texto-suave); font-size: .85rem; margin-top: 2px; }
    .ev-num { font-family: var(--fuente-titulo); font-weight: 600; font-size: 1.05rem; }
    /* Boletos por familia */
    .fam-ayuda { font-size: .9rem; color: var(--texto-suave); margin: 0 0 12px; }
    .fam-filtros { align-items: flex-end; }
    .fam-resumen { font-size: .85rem; color: var(--texto-suave); margin: 0; flex: 1; }
    .fam-acciones { flex-wrap: wrap; gap: 6px; }
    .btn-chico { padding: .45em .9em; font-size: .82rem; }
    .fam-wa { background: #128c4a; border-color: #128c4a; }
    .fam-wa.hecho { background: #dcfce7; border-color: #dcfce7; color: #15803d; }
    .fam-fila { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
                padding: 14px 16px; margin: 0 0 14px; border-radius: 14px; background: #eef8f1; border: 1px solid #c9ebd5; }
    .fam-fila-info { display: flex; flex-direction: column; gap: 2px; }
    .fam-fila-avance { font-size: .8rem; font-weight: 700; color: var(--texto-suave); }
    .fam-fila-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .badge-estatus.vencido { background: #fee2e2; color: #b91c1c; text-transform: none; }
    .admin-cab .cab-btns { display: flex; flex-wrap: wrap; gap: 10px; }
    .admin-cab .cab-btns .btn { display: inline-flex; align-items: center; gap: 8px; }
    .admin-cab .cab-btns svg { width: 18px; height: 18px; }
    .icon-btn.lecturas { background: #ecfdf5; color: #047857; }
    .campos-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
    .vista-previa { margin: 6px 0 18px; }
    .vista-previa > p { font-size: .85rem; color: var(--texto-suave); margin-bottom: 8px; }
    .ayuda { font-size: .8rem; color: var(--texto-suave); margin-top: 4px; }
    .res { font-size: .78rem; padding: .25em .7em; border-radius: 999px; font-weight: 700; white-space: nowrap; }
    .res.ok { background: #dcfce7; color: #15803d; }
    .res.no { background: #fdeaea; color: #b91c1c; }
    .res.av { background: #fef3c7; color: #92400e; }
    @media (max-width: 560px) {
        .campos-2 { grid-template-columns: 1fr; }
        .modal-in { padding: 22px 18px; }
    }
</style>
</head>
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
        Volver al panel
    </a>

    <section class="admin-wrap">
        <div class="admin-cab">
            <h2>Eventos y boletos</h2>
            <div class="cab-btns">
                <?php if (can('boleto/escaner')): ?>
                <a class="btn btn-fantasma" href="<?= $base ?>/boleto/escaner">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
                    Abrir cámara
                </a>
                <?php endif; ?>
                <button class="btn btn-primario" onclick="abrirAlta()">+ Nuevo evento</button>
            </div>
        </div>
        <p style="color:var(--texto-suave);margin:-6px 0 20px;max-width:760px;">
            Cada familia ve su boleto en su portal: uno por alumno, con folio y QR, y vale para una sola entrada.
            Si el alumno tiene colegiaturas vencidas, no ve su QR y la cámara no lo deja pasar (los cobros de libros no cuentan).
        </p>
        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th>Evento</th><th>Fecha</th><th>Lugar</th><th>Boletos</th><th>Entradas</th><th>Estado</th><th></th></tr></thead>
                <tbody id="filas"></tbody>
            </table>
        </div>
        <p class="tabla-vacia" id="vacio" style="display:none;">Aún no hay eventos. Crea el primero con "+ Nuevo evento".</p>
    </section>

    <dialog class="modal ancho" id="modal">
        <div class="modal-in">
            <h3 id="modalTitulo">Nuevo evento</h3>
            <form id="form">
                <input type="hidden" name="IdEvento">
                <div class="vista-previa">
                    <p>Así lo verá cada familia, con el nombre de su hijo y su folio. El QR solo aparece cuando tocan "Abrir QR".</p>
                    <div id="preview"></div>
                </div>
                <div class="campos-2">
                    <div class="campo"><label for="f_nombre">Nombre del evento</label><input id="f_nombre" type="text" name="Nombre" maxlength="80" placeholder="Festival Navideño 2026" required></div>
                    <div class="campo"><label for="f_titulo">Título</label><input id="f_titulo" type="text" name="Titulo" maxlength="120" placeholder="Una luz para el mundo" required></div>
                    <div class="campo"><label for="f_fecha">Fecha</label><input id="f_fecha" type="date" name="Fecha" required></div>
                    <div class="campo"><label for="f_hora">Hora</label><input id="f_hora" type="time" name="Hora"></div>
                    <div class="campo"><label for="f_lugar">Lugar</label><input id="f_lugar" type="text" name="Lugar" maxlength="80" placeholder="Teatro Sor Juana"></div>
                    <div class="campo"><label for="f_lugar2">Lugar (segunda línea)</label><input id="f_lugar2" type="text" name="LugarDetalle" maxlength="80" placeholder="San Mateo Atenco"></div>
                    <div class="campo"><label for="f_imagen">Ilustración</label><input id="f_imagen" type="file" name="Imagen" accept="image/jpeg,image/png,image/webp">
                        <p class="ayuda">JPG, PNG o WebP de máximo 2 MB. Vertical (como 3 × 4) se ve mejor. Sin archivo nuevo se queda la que tenía.</p></div>
                    <div class="campo"><label for="f_activo">Estado</label>
                        <select id="f_activo" name="Activo"><option value="1">Abierto: las familias ven su boleto</option><option value="0">Cerrado: sin boletos ni entradas</option></select>
                    </div>
                </div>
                <div class="modal-acciones">
                    <button type="button" class="btn btn-fantasma" onclick="modal.close()">Cancelar</button>
                    <button type="submit" class="btn btn-primario">Guardar</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="modal ancho" id="modalLecturas">
        <div class="modal-in">
            <h3 id="lecturasTitulo">Lecturas</h3>
            <div class="tabla-scroll">
                <table class="tabla">
                    <thead><tr><th>Hora</th><th>Resultado</th><th>Alumno</th><th>Folio</th><th>Escaneó</th></tr></thead>
                    <tbody id="filasLecturas"></tbody>
                </table>
            </div>
            <p class="tabla-vacia" id="vacioLecturas" style="display:none;">Todavía no se ha escaneado ningún boleto.</p>
            <div class="modal-acciones"><button type="button" class="btn btn-fantasma" onclick="modalLecturas.close()">Cerrar</button></div>
        </div>
    </dialog>

    <dialog class="modal ancho" id="modalFamilias">
        <div class="modal-in">
            <h3 id="familiasTitulo">Boletos por familia</h3>
            <p class="fam-ayuda" id="famAyuda"></p>
            <div class="filtros fam-filtros">
                <div class="f"><label for="famGrupo">Grupo</label><select id="famGrupo"><option value="">Todos</option></select></div>
                <p class="fam-resumen" id="famResumen"></p>
                <div class="f-btns"><button type="button" class="btn btn-primario fam-wa" id="famFilaBtn" onclick="iniciarFilaBoletos()">Enviar en fila</button></div>
            </div>
            <div class="fam-fila" id="famFila" hidden>
                <div class="fam-fila-info">
                    <span class="fam-fila-avance" id="famFilaAvance"></span>
                    <strong id="famFilaNombre"></strong>
                    <span id="famFilaTel"></span>
                </div>
                <div class="fam-fila-btns">
                    <button type="button" class="btn btn-fantasma btn-chico" onclick="terminarFilaBoletos()">Terminar</button>
                    <button type="button" class="btn btn-fantasma btn-chico" onclick="moverFilaBoletos()">Saltar</button>
                    <button type="button" class="btn btn-primario btn-chico fam-wa" id="famFilaEnviar" onclick="enviarFilaBoletos()">Enviar</button>
                </div>
            </div>
            <div class="tabla-scroll">
                <table class="tabla">
                    <thead><tr><th>Alumno</th><th>Grupo</th><th>Folio</th><th>WhatsApp</th><th></th></tr></thead>
                    <tbody id="filasFamilias"></tbody>
                </table>
            </div>
            <div class="modal-acciones"><button type="button" class="btn btn-fantasma" onclick="modalFamilias.close()">Cerrar</button></div>
        </div>
    </dialog>

    <script>
        const API = window.BASE_URL + '/boleto';
        const filas = document.getElementById('filas');
        const vacio = document.getElementById('vacio');
        const modal = document.getElementById('modal');
        const modalLecturas = document.getElementById('modalLecturas');
        const form = document.getElementById('form');
        const preview = document.getElementById('preview');
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const RESULTADOS = {
            valido: ['Entró', 'ok'], usado: ['Ya había entrado', 'av'], adeudo: ['Con adeudo', 'no'], baja: ['De baja', 'no'],
            otro_evento: ['Otro evento', 'av'], cerrado: ['Evento cerrado', 'av'], invalido: ['Código no válido', 'no'],
        };
        let editando = null;
        let imagenLocal = null;   // la imagen elegida, para la vista previa (aún sin guardar)

        function cerrarSesion() {
            fetch(window.BASE_URL + '/auth/salir', { method: 'POST' })
                .finally(() => location.href = window.BASE_URL + '/auth/entrar');
        }

        async function cargar() {
            let result;
            try { result = await (await fetch(API + '/listar')).json(); }
            catch { window.notify('error', 'No se pudieron cargar los eventos.'); return; }
            if (!result.success) { window.notify('error', result.message); return; }
            const items = result.data.items || [];
            filas.innerHTML = '';
            vacio.style.display = items.length ? 'none' : 'block';
            items.forEach(ev => {
                const [dia, fecha] = Boleto.fecha(ev.Fecha);
                const pasado = ev.Fecha < result.data.hoy;
                const estado = !ev.Activo ? ['Cerrado', 'pendiente'] : pasado ? ['Ya pasó', 'parcial'] : ['Abierto', 'pagado'];
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><strong>${esc(ev.Nombre)}</strong><span class="ev-titulo">${esc(ev.Titulo)}</span></td>
                    <td>${esc(dia)} ${esc(fecha)}${ev.Hora ? '<br><small>' + esc(Boleto.hora(ev.Hora)) + '</small>' : ''}</td>
                    <td>${esc(ev.Lugar || '—')}${ev.LugarDetalle ? '<br><small>' + esc(ev.LugarDetalle) + '</small>' : ''}</td>
                    <td class="ev-num">${ev.Emitidos}</td>
                    <td class="ev-num">${ev.Entradas}</td>
                    <td><span class="badge-estatus ${estado[1]}">${estado[0]}</span></td>
                    <td><div class="acciones">
                        <button class="icon-btn familias" title="Boletos por familia (mandarlos por WhatsApp)"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/></svg></button>
                        <button class="icon-btn lecturas" title="Lecturas de la cámara"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></button>
                        <button class="icon-btn editar" title="Editar"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg></button>
                        <button class="icon-btn borrar" title="Eliminar" ${ev.Emitidos ? 'disabled' : ''}><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg></button>
                    </div></td>`;
                tr.querySelector('.familias').addEventListener('click', () => verFamilias(ev));
                tr.querySelector('.lecturas').addEventListener('click', () => verLecturas(ev));
                tr.querySelector('.editar').addEventListener('click', () => abrirEdicion(ev));
                tr.querySelector('.borrar').addEventListener('click', () => eliminar(ev));
                filas.appendChild(tr);
            });
        }

        /** El boleto de muestra con lo que lleva el formulario (nombre del alumno y QR de ejemplo). */
        function pintarPreview() {
            const f = form.elements;
            Boleto.pintar(preview, {
                IdEvento: editando?.IdEvento || 0, TieneImagen: !imagenLocal && !!editando?.TieneImagen,
                Nombre: f.Nombre.value || 'Festival Navideño 2026', Titulo: f.Titulo.value || 'Una luz para el mundo',
                Fecha: f.Fecha.value || '2026-12-16', Hora: f.Hora.value, Lugar: f.Lugar.value, LugarDetalle: f.LugarDetalle.value,
                Alumno: 'Nombre del alumno', Folio: 1, Estado: 'listo',
            });
            if (imagenLocal) {
                const arte = preview.querySelector('.boleto-arte');
                arte.classList.remove('sin-imagen');
                arte.innerHTML = `<img src="${imagenLocal}" alt="">`;
            }
        }
        form.addEventListener('input', pintarPreview);
        form.elements.Imagen.addEventListener('change', () => {
            const archivo = form.elements.Imagen.files[0];
            if (imagenLocal) URL.revokeObjectURL(imagenLocal);
            imagenLocal = archivo ? URL.createObjectURL(archivo) : null;
            if (archivo && archivo.size > 2 * 1024 * 1024) window.notify('warning', 'La imagen pesa más de 2 MB: elige una más ligera.');
            pintarPreview();
        });

        function abrirAlta() {
            editando = null;
            document.getElementById('modalTitulo').textContent = 'Nuevo evento';
            form.reset(); form.elements.IdEvento.value = ''; form.elements.Activo.value = '1';
            if (imagenLocal) URL.revokeObjectURL(imagenLocal);
            imagenLocal = null;
            pintarPreview();
            modal.showModal();
        }

        function abrirEdicion(ev) {
            editando = ev;
            document.getElementById('modalTitulo').textContent = 'Editar evento';
            form.reset();
            for (const campo of ['IdEvento', 'Nombre', 'Titulo', 'Fecha', 'Hora', 'Lugar', 'LugarDetalle']) form.elements[campo].value = ev[campo] ?? '';
            form.elements.Activo.value = ev.Activo ? '1' : '0';
            if (imagenLocal) URL.revokeObjectURL(imagenLocal);
            imagenLocal = null;
            pintarPreview();
            modal.showModal();
        }

        // Guardar: con IdEvento es un cambio; sin él, un alta. Va como FormData por la imagen.
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const boton = form.querySelector('[type=submit]');
            boton.disabled = true;
            try {
                const result = await (await fetch(API + '/guardar', { method: 'POST', body: new FormData(form) })).json();
                window.notifyResponse(result);
                if (result.success) { modal.close(); cargar(); }
            } catch { window.notify('error', 'No se pudo guardar el evento.'); }
            finally { boton.disabled = false; }
        });

        async function eliminar(ev) {
            if (!await window.confirmar(`¿Eliminar el evento "${ev.Nombre}"?`, { peligro: true, confirmar: 'Eliminar' })) return;
            const fd = new FormData(); fd.append('IdEvento', ev.IdEvento);
            const result = await (await fetch(API + '/eliminar', { method: 'POST', body: fd })).json();
            window.notifyResponse(result);
            if (result.success) cargar();
        }

        async function verLecturas(ev) {
            document.getElementById('lecturasTitulo').textContent = `Lecturas · ${ev.Nombre}`;
            const cuerpo = document.getElementById('filasLecturas');
            cuerpo.innerHTML = '';
            modalLecturas.showModal();
            let result;
            try { result = await (await fetch(API + '/listarLecturas?IdEvento=' + encodeURIComponent(ev.IdEvento))).json(); }
            catch { window.notify('error', 'No se pudieron cargar las lecturas.'); return; }
            if (!result.success) { window.notify('error', result.message); return; }
            const items = result.data.items || [];
            document.getElementById('vacioLecturas').style.display = items.length ? 'none' : 'block';
            items.forEach(l => {
                const [txt, cls] = RESULTADOS[l.Resultado] || [l.Resultado, 'av'];
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${esc((l.Fecha || '').slice(5).replace(' ', ' · '))}</td>
                    <td><span class="res ${cls}">${esc(txt)}</span></td>
                    <td>${esc(l.Alumno || '—')}${l.Grado ? ' <small style="color:var(--texto-suave)">' + esc(l.Grado) + '</small>' : ''}</td>
                    <td>${l.Folio ? esc(Boleto.folio(l.Folio)) : '—'}</td>
                    <td>${esc(l.Lector || '—')}</td>`;
                cuerpo.appendChild(tr);
            });
        }

        cargar();

        // ── Boletos por familia (provisional): el administrador manda cada boleto por WhatsApp ──
        // WhatsApp no deja adjuntar una imagen desde un enlace: en el celular se comparte la imagen (elige el chat);
        // en la computadora se copia la imagen, se abre el chat con el mensaje escrito y ahí se pega (Ctrl+V).
        const modalFamilias = document.getElementById('modalFamilias');
        const famGrupo = document.getElementById('famGrupo');
        // Compartir (hoja de compartir del sistema) solo en celular; en la computadora se copia la imagen y se abre el chat.
        const esCelular = navigator.userAgentData?.mobile ?? /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        const puedeCompartir = esCelular && (() => {
            try { return !!navigator.canShare && navigator.canShare({ files: [new File([new Blob()], 'b.png', { type: 'image/png' })] }); }
            catch { return false; }
        })();
        let familias = [];
        const enviados = new Set();   // "IdCuenta-tel" ya mandados en esta pantalla (solo para marcar el avance)

        famGrupo.addEventListener('change', () => { terminarFilaBoletos(); pintarFamilias(); });
        modalFamilias.addEventListener('close', terminarFilaBoletos);

        async function verFamilias(ev) {
            document.getElementById('familiasTitulo').textContent = 'Boletos por familia · ' + ev.Nombre;
            document.getElementById('famAyuda').innerHTML = puedeCompartir
                ? 'Toca <strong>Compartir</strong>, elige WhatsApp y el chat de la familia (el número está en la lista): el boleto se va como imagen con su mensaje.'
                : 'Da clic en <strong>WhatsApp</strong>: se copia la imagen del boleto y se abre el chat con el mensaje escrito. Ahí pega la imagen con <strong>Ctrl+V</strong> y da Enviar.';
            document.getElementById('filasFamilias').innerHTML = '<tr><td colspan="5">Cargando…</td></tr>';
            modalFamilias.showModal();
            let r;
            try {
                const fd = new FormData(); fd.append('IdEvento', ev.IdEvento);
                r = await (await fetch(API + '/familias', { method: 'POST', body: fd })).json();
            } catch { r = { success: false, message: 'No se pudieron cargar los boletos.' }; }
            if (!r.success) { modalFamilias.close(); window.notify('error', r.message); return; }
            familias = r.data.items || [];
            const grupos = [...new Map(familias.filter(f => f.IdGrupo).map(f => [String(f.IdGrupo), f.Grado])).entries()];
            const previo = famGrupo.value;
            famGrupo.innerHTML = '<option value="">Todos</option>' + grupos.map(([id, g]) => `<option value="${esc(id)}">${esc(g)}</option>`).join('');
            if (grupos.some(([id]) => id === previo)) famGrupo.value = previo;
            pintarFamilias();
            cargar();   // los boletos recién emitidos cambian la columna "Boletos"
        }

        const telBonito = t => t.replace(/(\d{2})(\d{4})(\d{4})/, '$1 $2 $3');
        const ESTADO_FAM = { adeudo: 'Con adeudo: sin boleto', baja: 'De baja', usado: 'Ya entró' };

        function pintarFamilias() {
            const lista = familias.filter(f => !famGrupo.value || String(f.IdGrupo) === famGrupo.value);
            const listos = lista.filter(f => f.Token);
            const conTel = listos.filter(f => f.TelefonoTutor || f.TelefonoTutor2);
            document.getElementById('famResumen').textContent =
                `${listos.length} con boleto · ${lista.length - listos.length} sin boleto (adeudo o baja) · ${listos.length - conTel.length} sin WhatsApp`;
            const tbody = document.getElementById('filasFamilias');
            tbody.innerHTML = '';
            lista.forEach(f => {
                const tels = [f.TelefonoTutor, f.TelefonoTutor2].filter(Boolean);
                const tr = document.createElement('tr');
                const acciones = !f.Token
                    ? `<span class="badge-estatus ${f.Estado === 'baja' ? 'pendiente' : 'vencido'}">${esc(ESTADO_FAM[f.Estado] || f.Estado)}</span>`
                    : `<div class="acciones fam-acciones">
                        ${tels.map(t => `<button type="button" class="btn btn-primario btn-chico fam-wa${enviados.has(f.IdCuenta + '-' + t) ? ' hecho' : ''}" data-tel="${esc(t)}">${enviados.has(f.IdCuenta + '-' + t) ? '✓ ' : ''}${puedeCompartir ? 'Compartir' : 'WhatsApp'}${tels.length > 1 ? ' ' + esc(t.slice(-4)) : ''}</button>`).join('')}
                        <button type="button" class="icon-btn fam-bajar" title="Descargar boleto"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg></button>
                       </div>`;
                tr.innerHTML = `
                    <td>${esc(f.Alumno)}${f.Estado === 'usado' ? ' <small>(ya entró)</small>' : ''}</td>
                    <td>${esc(f.Grado || '—')}</td>
                    <td>${f.Folio ? esc(Boleto.folio(f.Folio)) : '—'}</td>
                    <td>${tels.length ? tels.map(t => esc(telBonito(t))).join('<br>') : '<small>Sin WhatsApp</small>'}</td>
                    <td>${acciones}</td>`;
                tr.querySelectorAll('.fam-wa').forEach(b => b.addEventListener('click', () => mandarBoleto(f, b.dataset.tel, b)));
                tr.querySelector('.fam-bajar')?.addEventListener('click', () => Boleto.descargar(f).catch(() => window.notify('error', 'No se pudo descargar el boleto.')));
                tbody.appendChild(tr);
            });
        }

        // Envío en fila: recorre las familias con boleto y WhatsApp del filtro actual (un renglón por número),
        // saltándose las que ya se mandaron en esta pantalla. Cada "Enviar" abre su chat y copia (o comparte) su boleto.
        let filaBoletos = [], posFila = 0;

        function iniciarFilaBoletos() {
            filaBoletos = familias
                .filter(f => f.Token && (!famGrupo.value || String(f.IdGrupo) === famGrupo.value))
                .flatMap(f => [f.TelefonoTutor, f.TelefonoTutor2].filter(Boolean).map(tel => ({ f, tel })))
                .filter(x => !enviados.has(x.f.IdCuenta + '-' + x.tel));
            if (!filaBoletos.length) { window.notify('warning', 'No quedan familias con boleto y WhatsApp por mandar en este filtro.'); return; }
            posFila = 0;
            document.getElementById('famFila').hidden = false;
            pintarFilaBoletos();
        }

        function pintarFilaBoletos() {
            const fin = posFila >= filaBoletos.length;
            document.getElementById('famFilaAvance').textContent = fin ? `Listo: ${filaBoletos.length} de ${filaBoletos.length}` : `${posFila + 1} de ${filaBoletos.length}`;
            document.getElementById('famFilaNombre').textContent = fin ? 'Ya no quedan familias en la fila.' : `${filaBoletos[posFila].f.Alumno} · ${filaBoletos[posFila].f.Grado || ''}`;
            document.getElementById('famFilaTel').textContent = fin ? '' : telBonito(filaBoletos[posFila].tel);
            const btn = document.getElementById('famFilaEnviar');
            btn.disabled = fin;
            btn.textContent = puedeCompartir ? 'Compartir boleto' : 'Abrir WhatsApp y copiar boleto';
        }

        function moverFilaBoletos() { posFila = Math.min(posFila + 1, filaBoletos.length); pintarFilaBoletos(); }
        function terminarFilaBoletos() { document.getElementById('famFila').hidden = true; filaBoletos = []; }

        async function enviarFilaBoletos() {
            if (posFila >= filaBoletos.length) return;
            const { f, tel } = filaBoletos[posFila];
            const ok = await mandarBoleto(f, tel, document.getElementById('famFilaEnviar'));
            if (ok) moverFilaBoletos(); else pintarFilaBoletos();
        }

        function mensajeBoleto(f) {
            const [dia, fecha] = Boleto.fecha(f.Fecha);
            const cuando = [dia && `${dia} ${fecha}`, f.Hora && Boleto.hora(f.Hora)].filter(Boolean).join(', ');
            const donde = [f.Lugar, f.LugarDetalle].filter(Boolean).join(', ');
            return `Hola, le escribimos del *Colegio del Bosque*.\n\nLe enviamos el *boleto de ${f.Alumno}* para el *${f.Nombre}*`
                 + (cuando ? `\n*Fecha:* ${cuando}` : '') + (donde ? `\n*Lugar:* ${donde}` : '')
                 + `\n\nPresente el código QR en la entrada (impreso o en el celular). Es el acceso de toda la familia y vale una sola vez.`;
        }

        async function mandarBoleto(f, tel, boton) {
            boton.disabled = true;
            try {
                if (puedeCompartir) {
                    const file = new File([await Boleto.imagen(f)], Boleto.archivo(f), { type: 'image/png' });
                    try { await navigator.clipboard?.writeText(mensajeBoleto(f)); } catch {}
                    await navigator.share({ files: [file], text: mensajeBoleto(f) });
                } else {
                    // El chat se abre primero (dentro del clic, si no el navegador lo bloquea) y la imagen se copia en paralelo
                    window.open(`https://wa.me/52${tel}?text=${encodeURIComponent(mensajeBoleto(f))}`, '_blank', 'noopener');
                    let copiada = false;
                    try {
                        await navigator.clipboard.write([new ClipboardItem({ 'image/png': Boleto.imagen(f) })]);
                        copiada = true;
                    } catch {}
                    if (!copiada) await Boleto.descargar(f);
                    window.notify('info', copiada
                        ? `Boleto de ${esc(f.Alumno)} copiado: pégalo en el chat con Ctrl+V.`
                        : `Boleto de ${esc(f.Alumno)} descargado: adjúntalo en el chat desde tus descargas.`);
                }
                enviados.add(f.IdCuenta + '-' + tel);
                return true;
            } catch (e) {
                if (e?.name !== 'AbortError') window.notify('error', 'No se pudo preparar el boleto. Intenta de nuevo.');
                return false;
            } finally {
                boton.disabled = false;
                pintarFamilias();
            }
        }
    </script>
</body>
</html>
