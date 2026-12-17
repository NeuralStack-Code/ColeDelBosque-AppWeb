<?php
/**
 * Cámara que valida los boletos en la entrada. La pinta BoletoController::escaner(). Recibe $base.
 * Lee el QR con jsQR (vendor, Apache-2.0) y lo valida en el servidor (/boleto/validar): ahí se decide y se registra.
 * La cámara del navegador solo funciona en https (o en localhost).
 */
$title = 'Validar boletos | Colegio del Bosque';
$inicio = Catalog::home();   // su panel: el del administrador o el del maestro, según su perfil
$extraCss = ['admin.css'];
$extraJs  = ['vendor/jsQR-1.4.0.js'];
$img = $base . '/webService/wwwroot/img';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
<style>
    .esc-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px 48px; }
    .esc-cab { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin: 6px 0 20px; }
    .esc-cab h2 { font-family: var(--fuente-titulo); font-size: 1.7rem; margin: 0; }
    .esc-cab .campo-ev { min-width: min(100%, 340px); }
    .esc-cab label { display: block; font-family: var(--fuente-titulo); font-weight: 500; font-size: .85rem; margin-bottom: 6px; color: var(--texto-suave); }
    .esc-cab select { width: 100%; min-height: 46px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--borde); background: #fff; font: inherit; font-weight: 600; }
    .esc-grid { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 24px; align-items: start; }

    .camara { position: relative; aspect-ratio: 1; background: #10131f; border-radius: 22px; overflow: hidden; box-shadow: var(--sombra-md); }
    .camara video { width: 100%; height: 100%; object-fit: cover; display: block; }
    .camara .marco { position: absolute; inset: 16%; border-radius: 18px; pointer-events: none;
        box-shadow: 0 0 0 2000px rgba(10, 12, 24, .38); border: 3px solid rgba(255,255,255,.9); }
    .camara .marco::after { content: ""; position: absolute; left: 6%; right: 6%; top: 50%; height: 2px; background: rgba(34,197,94,.85);
        box-shadow: 0 0 12px rgba(34,197,94,.9); animation: barrido 2.2s ease-in-out infinite; }
    @keyframes barrido { 0%, 100% { transform: translateY(-110px); } 50% { transform: translateY(110px); } }
    @media (prefers-reduced-motion: reduce) { .camara .marco::after { animation: none; } }
    .camara .apagada { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 14px; padding: 24px; text-align: center; color: #e6e8f2; }
    .camara .apagada p { max-width: 340px; margin: 0; color: #c7cbe0; }
    .camara .apagada[hidden], .camara .marco[hidden] { display: none; }
    .camara.leyendo .marco { border-color: var(--amarillo); }

    .resultado { border-radius: 22px; padding: 26px 24px; min-height: 230px; display: flex; flex-direction: column; justify-content: center;
        background: var(--fondo-alt); border: 2px solid var(--borde); transition: background .2s, border-color .2s; }
    .resultado .r-ico { width: 56px; height: 56px; border-radius: 50%; display: grid; place-items: center; margin-bottom: 12px; background: #fff; }
    .resultado .r-ico svg { width: 30px; height: 30px; }
    .resultado .r-tit { font-family: var(--fuente-titulo); font-size: clamp(1.6rem, 4vw, 2.2rem); font-weight: 700; line-height: 1.1; margin: 0 0 8px; }
    .resultado .r-alumno { font-size: 1.25rem; font-weight: 800; margin: 0; overflow-wrap: anywhere; }
    .resultado .r-det { margin: 6px 0 0; color: var(--texto-suave); }
    .resultado.ok { background: #dcfce7; border-color: #22c55e; color: #14532d; }
    .resultado.ok .r-ico { color: #15803d; }
    .resultado.no { background: #fee2e2; border-color: #ef4444; color: #7f1d1d; }
    .resultado.no .r-ico { color: #b91c1c; }
    .resultado.av { background: #fef3c7; border-color: #f59e0b; color: #78350f; }
    .resultado.av .r-ico { color: #b45309; }
    .resultado.ok .r-det, .resultado.no .r-det, .resultado.av .r-det { color: inherit; opacity: .85; }

    .conteo { display: flex; gap: 12px; margin: 18px 0; }
    .conteo div { flex: 1; background: #fff; border: 1.5px solid var(--borde); border-radius: 16px; padding: 12px 16px; }
    .conteo strong { display: block; font-family: var(--fuente-titulo); font-size: 1.7rem; line-height: 1.1; }
    .conteo span { color: var(--texto-suave); font-size: .85rem; }
    .ultimas h3 { font-family: var(--fuente-titulo); font-size: 1.05rem; margin: 0 0 10px; }
    .ultimas ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .ultimas li { display: flex; justify-content: space-between; gap: 10px; align-items: center; background: #fff; border: 1px solid var(--borde);
        border-radius: 12px; padding: 10px 12px; font-size: .9rem; }
    .ultimas li span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ultimas .res { font-size: .72rem; padding: .25em .7em; border-radius: 999px; font-weight: 700; white-space: nowrap; }
    .res.ok { background: #dcfce7; color: #15803d; } .res.no { background: #fdeaea; color: #b91c1c; } .res.av { background: #fef3c7; color: #92400e; }
    .ultimas .vacio { color: var(--texto-suave); font-size: .9rem; }

    @media (max-width: 860px) {
        .esc-grid { grid-template-columns: 1fr; gap: 16px; }
        .camara { aspect-ratio: 1; max-height: 70vh; margin: 0 auto; width: 100%; }
        .resultado { min-height: 0; padding: 20px; }
    }
</style>
</head>
<body>
<?php require __DIR__ . '/../partials/notificador.php'; ?>

    <header class="panel-top">
        <div class="contenedor inner">
            <a href="<?= $base . e($inicio) ?>" class="marca">
                <img src="<?= $img ?>/logo.png" alt="Colegio del Bosque">
                <span>Colegio del Bosque<small>Validar boletos</small></span>
            </a>
            <button class="btn-salir" onclick="cerrarSesion()">Cerrar sesión</button>
        </div>
    </header>

    <a class="volver-panel" href="<?= $base ?><?= can('boleto/index') ? '/boleto/index' : e($inicio) ?>">
        <svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        <?= can('boleto/index') ? 'Volver a eventos' : 'Volver al panel' ?>
    </a>

    <main class="esc-wrap">
        <div class="esc-cab">
            <h2>Validar boletos</h2>
            <div class="campo-ev">
                <label for="evento">Evento</label>
                <select id="evento"></select>
            </div>
        </div>

        <div class="esc-grid">
            <div class="camara" id="camara">
                <video id="video" playsinline muted></video>
                <div class="marco" id="marco" hidden></div>
                <div class="apagada" id="apagada">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/></svg>
                    <p id="apagadaTxt">Apunta la cámara al QR del boleto. El navegador te pedirá permiso para usarla.</p>
                    <button type="button" class="btn btn-primario" id="btnCamara">Encender cámara</button>
                </div>
            </div>

            <div>
                <div class="resultado" id="resultado" aria-live="assertive">
                    <div class="r-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg></div>
                    <p class="r-tit">Listo para escanear</p>
                    <p class="r-det">Cada boleto deja entrar a la familia una sola vez. Todas las lecturas quedan registradas.</p>
                </div>
                <div class="conteo">
                    <div><strong id="nEntradas">0</strong><span>familias han entrado</span></div>
                    <div><strong id="nEmitidos">0</strong><span>boletos emitidos</span></div>
                </div>
                <div class="ultimas">
                    <h3>Últimas lecturas</h3>
                    <ul id="ultimas"><li class="vacio">Todavía no hay lecturas.</li></ul>
                </div>
            </div>
        </div>
    </main>

    <canvas id="lienzo" hidden></canvas>

    <script>
        const API = window.BASE_URL + '/boleto';
        const $ = id => document.getElementById(id);
        const video = $('video'), lienzo = $('lienzo'), ctx = lienzo.getContext('2d', { willReadFrequently: true });
        const selEvento = $('evento');
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const folio = n => 'Nº ' + String(n ?? '').padStart(3, '0');
        const ICO = {
            ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
            no: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
            av: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
        };
        // Resultado → [título, clase, detalle]
        const RESULTADOS = {
            valido:      ['Adelante', 'ok', l => `${folio(l.Folio)}${l.Grado ? ' · ' + l.Grado : ''}. Bienvenida la familia.`],
            usado:       ['Ya entró', 'av', l => `Este boleto ya se usó${l.UsadoEn ? ' a las ' + l.UsadoEn.slice(11) : ''}. ${folio(l.Folio)}.`],
            adeudo:      ['Colegiaturas pendientes', 'no', () => 'Tiene colegiaturas vencidas. Que pase a la administración.'],
            baja:        ['Alumno de baja', 'no', () => 'La cuenta del alumno está dada de baja.'],
            otro_evento: ['Es de otro evento', 'av', l => `Este boleto es para: ${l.EventoBoleto || 'otro evento'}.`],
            cerrado:     ['Evento cerrado', 'av', () => 'Este evento está cerrado. Ábrelo en Eventos y boletos para recibir entradas.'],
            invalido:    ['Código no válido', 'no', () => 'Este QR no es un boleto del colegio.'],
        };

        let flujo = null, ocupado = false, ultimoCodigo = '', ultimoMomento = 0, ultimoCuadro = 0, eventos = [];

        function cerrarSesion() {
            fetch(window.BASE_URL + '/auth/salir', { method: 'POST' })
                .finally(() => location.href = window.BASE_URL + '/auth/entrar');
        }

        async function cargarEventos() {
            let r;
            try { r = await (await fetch(API + '/listar')).json(); }
            catch { window.notify('error', 'No se pudieron cargar los eventos.'); return; }
            if (!r.success) { window.notify('error', r.message); return; }
            const hoy = r.data.hoy;
            eventos = (r.data.items || []).filter(e => e.Activo);
            if (!eventos.length) {
                selEvento.innerHTML = '<option value="">No hay eventos abiertos</option>';
                mostrar('av', 'Sin eventos abiertos', '', 'Crea o abre un evento en Eventos y boletos.');
                return;
            }
            // Primero el de hoy; si no, el próximo; si no, el más reciente.
            const proximos = eventos.filter(e => e.Fecha >= hoy).sort((a, b) => a.Fecha.localeCompare(b.Fecha));
            const elegido = proximos[0] || eventos[0];
            selEvento.innerHTML = eventos.map(e => `<option value="${e.IdEvento}">${esc(e.Nombre)} · ${esc(e.Fecha.split('-').reverse().join('/'))}</option>`).join('');
            selEvento.value = elegido.IdEvento;
            actualizarConteo();
            cargarUltimas();
        }

        function eventoActual() { return eventos.find(e => String(e.IdEvento) === selEvento.value); }

        function actualizarConteo(entradas) {
            const ev = eventoActual();
            if (!ev) return;
            if (entradas !== undefined) ev.Entradas = entradas;
            $('nEntradas').textContent = ev.Entradas;
            $('nEmitidos').textContent = ev.Emitidos;
        }

        async function cargarUltimas() {
            const ev = eventoActual();
            if (!ev) return;
            let r;
            try { r = await (await fetch(API + '/listarLecturas?IdEvento=' + encodeURIComponent(ev.IdEvento))).json(); } catch { return; }
            if (!r.success) return;
            const items = (r.data.items || []).slice(0, 8);
            $('ultimas').innerHTML = items.length ? items.map(l => {
                const [txt, cls] = RESULTADOS[l.Resultado] || [l.Resultado, 'av'];
                return `<li><span>${esc((l.Fecha || '').slice(11, 16))} · ${esc(l.Alumno || 'Código desconocido')}</span><span class="res ${cls}">${esc(txt)}</span></li>`;
            }).join('') : '<li class="vacio">Todavía no hay lecturas.</li>';
        }

        selEvento.addEventListener('change', () => { ultimoCodigo = ''; actualizarConteo(); cargarUltimas(); });

        function mostrar(cls, titulo, alumno, detalle) {
            const caja = $('resultado');
            caja.className = 'resultado ' + cls;
            caja.innerHTML = `<div class="r-ico">${ICO[cls] || ICO.av}</div><p class="r-tit">${esc(titulo)}</p>`
                + (alumno ? `<p class="r-alumno">${esc(alumno)}</p>` : '') + `<p class="r-det">${esc(detalle)}</p>`;
        }

        /** Un pitido corto: agudo si pasa, grave si no (y vibra en el celular). */
        let audio;
        function avisar(ok) {
            try {
                audio ||= new (window.AudioContext || window.webkitAudioContext)();
                const o = audio.createOscillator(), g = audio.createGain();
                o.frequency.value = ok ? 1046 : 220; o.type = ok ? 'sine' : 'square';
                g.gain.setValueAtTime(.18, audio.currentTime); g.gain.exponentialRampToValueAtTime(.001, audio.currentTime + (ok ? .18 : .45));
                o.connect(g).connect(audio.destination); o.start(); o.stop(audio.currentTime + (ok ? .2 : .5));
            } catch { /* sin sonido */ }
            navigator.vibrate?.(ok ? 80 : [120, 80, 120]);
        }

        async function validar(codigo) {
            const ev = eventoActual();
            if (!ev) { window.notify('warning', 'Elige un evento.'); return; }
            ocupado = true;
            $('camara').classList.add('leyendo');
            try {
                const fd = new FormData();
                fd.append('IdEvento', ev.IdEvento);
                fd.append('Codigo', codigo);
                const r = await (await fetch(API + '/validar', { method: 'POST', body: fd })).json();
                if (!r.success) { window.notify('error', r.message); avisar(false); return; }
                const l = r.data.lectura;
                const [titulo, cls, detalle] = RESULTADOS[l.Resultado] || ['Sin resultado', 'av', () => ''];
                mostrar(cls, titulo, l.Alumno, detalle(l));
                avisar(l.Resultado === 'valido');
                actualizarConteo(l.Entradas);
                cargarUltimas();
            } catch {
                window.notify('error', 'No hay conexión con el servidor. Intenta de nuevo.');
            } finally {
                $('camara').classList.remove('leyendo');
                setTimeout(() => { ocupado = false; }, 1500);   // un respiro para que retiren el celular
            }
        }

        function escanear(t) {
            if (!flujo) return;
            requestAnimationFrame(escanear);
            if (ocupado || t - ultimoCuadro < 120 || video.readyState < 2) return;   // ~8 lecturas por segundo
            ultimoCuadro = t;
            const escala = Math.min(1, 520 / Math.max(video.videoWidth, video.videoHeight));
            const w = Math.round(video.videoWidth * escala), h = Math.round(video.videoHeight * escala);
            if (!w || !h) return;
            lienzo.width = w; lienzo.height = h;
            ctx.drawImage(video, 0, 0, w, h);
            const qr = jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });
            if (!qr || !qr.data) return;
            // El mismo código que sigue frente a la cámara no se vuelve a mandar: cuenta de nuevo solo si lo retiran
            // (3 segundos sin verlo) y lo vuelven a mostrar.
            const visto = qr.data === ultimoCodigo && Date.now() - ultimoMomento < 3000;
            ultimoMomento = Date.now();
            if (visto) return;
            ultimoCodigo = qr.data;
            validar(qr.data);
        }

        async function encender() {
            if (!navigator.mediaDevices?.getUserMedia) {
                $('apagadaTxt').textContent = 'Este navegador no permite usar la cámara aquí. Abre la página con https en Chrome o Safari.';
                return;
            }
            try {
                flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
            } catch (e) {
                flujo = null;
                $('apagadaTxt').textContent = e && e.name === 'NotAllowedError'
                    ? 'No diste permiso para usar la cámara. Actívalo en el candado de la barra de direcciones y vuelve a intentar.'
                    : 'No se encontró una cámara disponible. Revisa que ninguna otra app la esté usando.';
                return;
            }
            video.srcObject = flujo;
            await video.play().catch(() => {});
            $('apagada').hidden = true;
            $('marco').hidden = false;
            requestAnimationFrame(escanear);
        }

        $('btnCamara').addEventListener('click', encender);
        // Al salir de la pantalla, se apaga la cámara.
        window.addEventListener('pagehide', () => flujo?.getTracks().forEach(t => t.stop()));

        cargarEventos();
    </script>
</body>
</html>
