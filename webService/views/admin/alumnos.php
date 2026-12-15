<?php
/** Pantalla de alumnos. La pinta AlumnoController::index(). Recibe $base. Su JavaScript llama a /alumno/<método> (y a /grupo/listar). */
$title = 'Alumnos | Admin';
$extraCss = ['admin.css'];
$extraJs = ['matricula.js'];
$img = $base . '/webService/wwwroot/img';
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
            <h2>Alumnos</h2>
            <div class="cab-acciones">
                <button class="btn btn-fantasma" id="btnMasivo" onclick="enviarMatriculas()" title="Envía la matrícula a los tutores de los alumnos que ves en la lista">Enviar matrículas</button>
                <button class="btn btn-fantasma" onclick="abrirFilaWa()" title="Abre el WhatsApp de cada familia de la lista, una por una, con su matrícula ya escrita">Enviar por WhatsApp</button>
                <button class="btn btn-primario" onclick="abrirAlta()">+ Nuevo alumno</button>
            </div>
        </div>

        <div class="filtros">
            <div class="f"><label>Matrícula</label><input type="text" id="fMat" placeholder="Buscar…"></div>
            <div class="f buscar"><label>Nombre</label><input type="text" id="fNom" placeholder="Buscar…"></div>
            <div class="f"><label>Grupo</label><select id="fGrupo"><option value="">Todos</option></select></div>
        </div>

        <div class="tabla-scroll">
            <table class="tabla">
                <thead><tr><th>Matrícula</th><th>Nombre completo</th><th>Grupo</th><th></th></tr></thead>
                <tbody id="filas"></tbody>
            </table>
        </div>
        <p class="tabla-vacia" id="vacio" style="display:none;">No hay alumnos con esos filtros.</p>
    </section>

    <dialog class="modal" id="modal">
        <div class="modal-in">
            <h3 id="modalTitulo">Nuevo alumno</h3>
            <form id="form">
                <input type="hidden" id="id_cuenta">
                <div class="campo"><label>Nombre</label><input type="text" id="nombre" required></div>
                <div class="fila-2">
                    <div class="campo"><label>Apellido paterno</label><input type="text" id="paterno" required></div>
                    <div class="campo"><label>Apellido materno (opcional)</label><input type="text" id="materno"></div>
                </div>
                <div class="fila-2">
                    <div class="campo"><label>Matrícula</label><input type="text" id="matricula" placeholder="AAA######" maxlength="9" required></div>
                    <div class="campo"><label>Grupo</label><select id="grado" required></select></div>
                </div>
                <small id="matAyuda" style="display:block;margin:-8px 0 16px;color:var(--texto-suave);font-size:.82rem;"></small>
                <div class="fila-2">
                    <div class="campo"><label>Correo del tutor</label><input type="email" id="correo_tutor" maxlength="100" placeholder="Recibe el reporte semanal"></div>
                    <div class="campo"><label>Segundo correo (opcional)</label><input type="email" id="correo_tutor2" maxlength="100"></div>
                </div>
                <div class="fila-2">
                    <div class="campo"><label>WhatsApp del tutor</label><input type="tel" id="tel_tutor" inputmode="tel" maxlength="20" placeholder="10 dígitos"></div>
                    <div class="campo"><label>Segundo WhatsApp (opcional)</label><input type="tel" id="tel_tutor2" inputmode="tel" maxlength="20" placeholder="10 dígitos"></div>
                </div>
                <div class="modal-acciones">
                    <button type="button" class="btn btn-fantasma" onclick="modal.close()">Cancelar</button>
                    <button type="submit" class="btn btn-primario">Guardar</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="modal" id="filaWa">
        <div class="modal-in wa-fila">
            <h3>Enviar matrículas por WhatsApp</h3>
            <p class="wa-ayuda">Se abre el chat de cada familia con el mensaje ya escrito: da <strong>Enviar</strong> en WhatsApp, regresa aquí y pasa a la siguiente.</p>
            <p class="wa-avance" id="waAvance"></p>
            <div class="wa-actual">
                <div class="wa-nombre" id="waNombre"></div>
                <div class="wa-numero" id="waNumero"></div>
            </div>
            <div class="modal-acciones">
                <button type="button" class="btn btn-fantasma" onclick="filaWa.close()">Terminar</button>
                <button type="button" class="btn btn-fantasma" onclick="moverWa(1)">Saltar</button>
                <button type="button" class="btn btn-primario" id="waAbrir" onclick="abrirWaActual()">Abrir WhatsApp</button>
            </div>
        </div>
    </dialog>

    <script>
        const API = window.BASE_URL + '/alumno';
        const filas = document.getElementById('filas');
        const vacio = document.getElementById('vacio');
        const modal = document.getElementById('modal');
        const form = document.getElementById('form');
        let grupos = [];
        let todos = [];

        function cerrarSesion() {
            fetch(window.BASE_URL + '/auth/salir', { method: 'POST' })
                .finally(() => location.href = window.BASE_URL + '/auth/entrar');
        }

        async function cargarGrupos() {
            const d = await (await fetch(window.BASE_URL + '/grupo/listar')).json();
            grupos = d.data?.items || [];
            const opts = grupos.map(g => `<option value="${g.IdGrupo}">${g.Grado}</option>`).join('');
            document.getElementById('grado').innerHTML = opts || '<option value="">Sin grupos</option>';
            document.getElementById('fGrupo').innerHTML =
                '<option value="">Todos</option><option value="__sin__">⚠ Sin grupo</option>' + opts;
        }

        // ids de grupos válidos (para detectar alumnos sin grupo)
        const idsValidos = () => new Set(grupos.map(g => Number(g.IdGrupo)));

        async function cargarAlumnos() {
            const d = await (await fetch(API + '/listar')).json();
            todos = d.data?.items || [];
            render();
        }

        // Alumnos que pasan los filtros de arriba (la tabla y el envío masivo usan la misma lista)
        function filtrados() {
            const mat = document.getElementById('fMat').value.toLowerCase();
            const nom = document.getElementById('fNom').value.toLowerCase();
            const grp = document.getElementById('fGrupo').value;
            const validos = idsValidos();
            const esHuerfano = a => !validos.has(Number(a.IdGrupo));
            return todos.filter(a => {
                if (mat && !(a.Matricula || '').toLowerCase().includes(mat)) return false;
                if (nom && !`${a.Nombre} ${a.Paterno} ${a.Materno ?? ''}`.toLowerCase().includes(nom)) return false;
                if (grp === '__sin__') { if (!esHuerfano(a)) return false; }
                else if (grp && String(a.IdGrupo) !== grp) return false;
                return true;
            });
        }

        function render() {
            const validos = idsValidos();
            const esHuerfano = a => !validos.has(Number(a.IdGrupo));
            const f = filtrados();
            filas.innerHTML = '';
            vacio.style.display = f.length ? 'none' : 'block';
            f.forEach(a => {
                const celdaGrupo = esHuerfano(a)
                    ? '<span class="pill-sin">Sin grupo</span>'
                    : (a.Grado ?? '—');
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${a.Matricula ?? ''}</td>
                    <td>${a.Nombre} ${a.Paterno} ${a.Materno ?? ''}</td>
                    <td>${celdaGrupo}</td>
                    <td><div class="acciones">
                        <button class="icon-btn correo" title="${a.CorreoTutor || a.CorreoTutor2 ? 'Enviar matrícula por correo' : 'Sin correo de tutor'}" ${a.CorreoTutor || a.CorreoTutor2 ? '' : 'disabled'}><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg></button>
                        <button class="icon-btn wa" title="${tieneWa(a) ? 'Enviar matrícula por WhatsApp' : 'Sin WhatsApp de tutor'}" ${tieneWa(a) ? '' : 'disabled'}><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg></button>
                        <button class="icon-btn editar" title="Editar"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg></button>
                        <button class="icon-btn borrar" title="Eliminar"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg></button>
                    </div></td>`;
                tr.querySelector('.correo').addEventListener('click', () => enviarMatricula(a));
                tr.querySelector('.wa').addEventListener('click', () => iniciarFilaWa([a]));
                tr.querySelector('.editar').addEventListener('click', () => abrirEdicion(a));
                tr.querySelector('.borrar').addEventListener('click', () => eliminar(a));
                filas.appendChild(tr);
            });
        }
        ['fMat', 'fNom', 'fGrupo'].forEach(id =>
            document.getElementById(id).addEventListener('input', render));

        // Matrícula automática en altas (matricula.js): iniciales + 6 dígitos al azar
        const mat = window.matriculaAuto(nombre, paterno, matricula);

        function abrirAlta() {
            document.getElementById('modalTitulo').textContent = 'Nuevo alumno';
            form.reset(); document.getElementById('id_cuenta').value = '';
            mat.activar();
            document.getElementById('matAyuda').textContent = 'Se genera sola: inicial del nombre + 2 letras del apellido paterno + 6 dígitos al azar. Puedes ajustarla.';
            modal.showModal();
        }
        function abrirEdicion(a) {
            document.getElementById('modalTitulo').textContent = 'Editar alumno';
            document.getElementById('id_cuenta').value = a.IdCuenta;
            document.getElementById('nombre').value = a.Nombre;
            document.getElementById('paterno').value = a.Paterno;
            document.getElementById('materno').value = a.Materno ?? '';
            document.getElementById('matricula').value = a.Matricula ?? '';
            mat.desactivar();   // al editar no se regenera: cambiarla le cambia el acceso a la familia
            document.getElementById('matAyuda').textContent = 'Es la clave de acceso de la familia; si la cambias, avísales.';
            document.getElementById('grado').value = a.IdGrupo ?? '';
            document.getElementById('correo_tutor').value = a.CorreoTutor ?? '';
            document.getElementById('correo_tutor2').value = a.CorreoTutor2 ?? '';
            document.getElementById('tel_tutor').value = a.TelefonoTutor ?? '';
            document.getElementById('tel_tutor2').value = a.TelefonoTutor2 ?? '';
            modal.showModal();
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('id_cuenta').value;
            const fd = new FormData();
            // Cada campo viaja con el nombre de la propiedad del model Persona
            fd.append('Nombre', nombre.value);
            fd.append('Paterno', paterno.value);
            fd.append('Materno', materno.value);
            fd.append('Matricula', matricula.value);
            fd.append('IdGrupo', grado.value);
            fd.append('CorreoTutor', correo_tutor.value);
            fd.append('CorreoTutor2', correo_tutor2.value);
            fd.append('TelefonoTutor', tel_tutor.value);
            fd.append('TelefonoTutor2', tel_tutor2.value);
            if (id) fd.append('IdCuenta', id);
            const d = await (await fetch(API + '/guardar', { method: 'POST', body: fd })).json();
            window.notifyResponse(d);
            if (d.success) { modal.close(); cargarAlumnos(); }
        });

        async function enviarMatricula(a) {
            if (!await window.confirmar(`Se enviará la matrícula de ${a.Nombre} ${a.Paterno} al correo de su tutor.`,
                { titulo: '¿Enviar matrícula?', confirmar: 'Enviar', peligro: false })) return;
            const fd = new FormData(); fd.append('IdCuenta', a.IdCuenta);
            const d = await (await fetch(API + '/enviarMatricula', { method: 'POST', body: fd })).json();
            window.notifyResponse(d);
        }

        // Envío masivo: manda la matrícula, uno por uno, a los alumnos que se ven con los filtros actuales.
        // Usa la misma acción que el sobre de cada fila; la api deja los correos en su cola y el cron los envía.
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        let enviando = false;

        async function enviarMatriculas() {
            if (enviando) return;
            const lista = filtrados();
            const conCorreo = lista.filter(a => a.CorreoTutor || a.CorreoTutor2);
            const sinCorreo = lista.length - conCorreo.length;
            if (!conCorreo.length) {
                window.notify('warning', lista.length ? 'Ninguno de los alumnos de la lista tiene correo de tutor.' : 'No hay alumnos en la lista.');
                return;
            }
            const grp = document.getElementById('fGrupo');
            const alcance = grp.value ? `del grupo ${grp.options[grp.selectedIndex].text}` : 'de la lista';
            const aviso = sinCorreo ? ` ${sinCorreo} no tienen correo de tutor y se omiten.` : '';
            if (!await window.confirmar(
                `Se enviará su matrícula a los tutores de ${conCorreo.length} alumnos ${alcance}.${aviso} Las familias que ya la tienen la recibirán otra vez.`,
                { titulo: '¿Enviar matrículas?', confirmar: `Enviar a ${conCorreo.length}`, peligro: false })) return;

            enviando = true;
            const btn = document.getElementById('btnMasivo');
            const textoBtn = btn.textContent;
            btn.disabled = true;
            let ok = 0; const fallos = [];
            for (const [i, a] of conCorreo.entries()) {
                btn.textContent = `Enviando ${i + 1} de ${conCorreo.length}…`;
                try {
                    const fd = new FormData(); fd.append('IdCuenta', a.IdCuenta);
                    const r = await fetch(API + '/enviarMatricula', { method: 'POST', body: fd });
                    if (r.status === 401) { fallos.push({ a, msg: 'La sesión expiró' }); break; }
                    const d = await r.json();
                    if (d.success) ok++; else fallos.push({ a, msg: d.message || 'Error' });
                } catch (e) {
                    fallos.push({ a, msg: 'Sin conexión' });
                }
            }
            btn.textContent = textoBtn; btn.disabled = false; enviando = false;

            const pendientes = conCorreo.length - ok - fallos.length;
            let msg = `Matrículas enviadas: ${ok} de ${conCorreo.length}.`;
            if (sinCorreo) msg += ` ${sinCorreo} sin correo de tutor.`;
            if (fallos.length) msg += `<br>No se enviaron: ${fallos.slice(0, 8).map(f => `${esc(f.a.Nombre)} ${esc(f.a.Paterno)} (${esc(f.msg)})`).join(', ')}${fallos.length > 8 ? '…' : ''}`;
            if (pendientes > 0) msg += `<br>Faltaron ${pendientes}: vuelve a entrar y repite el envío.`;
            window.notify(fallos.length || pendientes ? 'warning' : 'success', msg);
        }

        // WhatsApp en fila: WhatsApp no deja mandar mensajes solos desde una página, así que se abre el chat de cada
        // familia (wa.me) con el mensaje escrito y la persona da Enviar. Una entrada por número (hasta 2 por alumno).
        const filaWa = document.getElementById('filaWa');
        const tieneWa = a => !!(a.TelefonoTutor || a.TelefonoTutor2);
        let colaWa = [], posWa = 0;

        function mensajeWa(a) {
            const sitio = location.host + (window.BASE_URL || '');
            return 'Hola, le escribimos del *Colegio del Bosque*.\n\n'
                 + `*Ingresa* al portal de alumnos con esta matrícula:\n*${a.Matricula}*\n\n`
                 + `1. Entra a ${sitio}\n`
                 + '2. Toca *"Portal de alumnos"*\n'
                 + `3. Escribe la matrícula de *${a.Nombre} ${a.Paterno}*\n\n`
                 + 'Ahí puedes ver calificaciones, pagos y boletos. La matrícula es personal; no la compartas.';
        }

        function abrirFilaWa() {
            const lista = filtrados().filter(tieneWa);
            if (!lista.length) { window.notify('warning', 'Ningún alumno de la lista tiene WhatsApp de tutor.'); return; }
            iniciarFilaWa(lista);
        }

        function iniciarFilaWa(alumnos) {
            colaWa = alumnos.flatMap(a => [a.TelefonoTutor, a.TelefonoTutor2].filter(Boolean).map(tel => ({ a, tel })));
            posWa = 0;
            pintarWa();
            filaWa.showModal();
        }

        function pintarWa() {
            const fin = posWa >= colaWa.length;
            document.getElementById('waAvance').textContent = fin ? `Listo: ${colaWa.length} de ${colaWa.length}.` : `${posWa + 1} de ${colaWa.length}`;
            document.getElementById('waNombre').textContent = fin ? 'Ya no quedan familias en la fila.' : `${colaWa[posWa].a.Nombre} ${colaWa[posWa].a.Paterno} · ${colaWa[posWa].a.Matricula}`;
            document.getElementById('waNumero').textContent = fin ? '' : colaWa[posWa].tel.replace(/(\d{2})(\d{4})(\d{4})/, '$1 $2 $3');
            const btn = document.getElementById('waAbrir');
            btn.disabled = fin;
            btn.textContent = 'Abrir WhatsApp';
        }

        function moverWa(n) { posWa = Math.min(posWa + n, colaWa.length); pintarWa(); }

        function abrirWaActual() {
            if (posWa >= colaWa.length) return;
            const { a, tel } = colaWa[posWa];
            window.open(`https://wa.me/52${tel}?text=${encodeURIComponent(mensajeWa(a))}`, '_blank', 'noopener');
            moverWa(1);
            if (posWa < colaWa.length) document.getElementById('waAbrir').textContent = 'Siguiente familia';
        }

        async function eliminar(a) {
            if (!await window.confirmar(`¿Eliminar a ${a.Nombre} ${a.Paterno}? Se borrarán también sus colegiaturas, calificaciones y recibos. Esta acción no se puede deshacer.`)) return;
            const fd = new FormData(); fd.append('IdCuenta', a.IdCuenta);
            const d = await (await fetch(API + '/eliminar', { method: 'POST', body: fd })).json();
            window.notifyResponse(d);
            if (d.success) cargarAlumnos();
        }

        (async () => { await cargarGrupos(); await cargarAlumnos(); })();
    </script>
</body>
</html>
