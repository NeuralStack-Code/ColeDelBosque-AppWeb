/**
 * Boleto de entrada con QR: lo pinta, lo descarga como imagen (PNG, con el diseño horizontal) y abre el QR en
 * pantalla completa. Lo usa el portal de la familia (views/padre/home.php). Estilos: wwwroot/CSS/boleto.css.
 * Necesita vendor/qrcode-generator-1.4.4.js (MIT) cargado antes.
 *
 *   Boleto.pintar(contenedor, boleto)   → el boleto en la página, SIN el QR (boleto = una fila de /padre/boletos)
 *   Boleto.abrirQR(boleto)              → el QR grande, para que lo escaneen en la entrada; ahí mismo se descarga
 *   Boleto.descargar(boleto)            → baja "boleto-<evento>-<folio>.png" (el boleto completo, con su QR)
 *   Boleto.imagen(boleto)               → ese mismo PNG como Blob (el administrador lo comparte por WhatsApp)
 *
 * El QR solo se revela con el botón "Abrir QR": en la página nunca se pinta.
 *
 * El QR solo lleva el Token del boleto (32 caracteres aleatorios): nunca el Id del alumno ni el folio.
 */
(function () {
    const BASE = window.BASE_URL || '';
    const LOGO = BASE + '/webService/wwwroot/img/logo.png';
    const DIAS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /** '2026-12-16' → ['Miércoles', '16 de diciembre'] (sin zona horaria: la fecha es la del evento). */
    function fecha(iso) {
        const [a, m, d] = String(iso).split('-').map(Number);
        if (!a || !m || !d) return ['', ''];
        const f = new Date(Date.UTC(a, m - 1, d));
        return [DIAS[f.getUTCDay()], `${d} de ${MESES[m - 1]}`];
    }

    /** '09:30' → '9:30 h' */
    function hora(h) {
        if (!h) return '';
        const [hh, mm] = h.split(':');
        return `${Number(hh)}:${mm} h`;
    }

    const folio = n => 'Nº ' + String(n ?? '').padStart(3, '0');

    /** '2026-12-16 09:42' → '16 dic, 9:42' */
    function usado(s) {
        if (!s) return '';
        const [f, h] = s.split(' ');
        const [, m, d] = f.split('-').map(Number);
        return `${d} ${MESES[m - 1].slice(0, 3)}, ${hora(h).replace(' h', '')}`;
    }

    function matriz(token) {
        const qr = qrcode(0, 'M');
        qr.addData(token);
        qr.make();
        return qr;
    }

    /** El QR como SVG (nítido a cualquier tamaño), con su margen blanco. */
    function qrSvg(token) {
        const qr = matriz(token);
        const n = qr.getModuleCount(), q = 2, t = n + q * 2;
        let d = '';
        for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (qr.isDark(r, c)) d += `M${c + q} ${r + q}h1v1h-1z`;
        return `<svg viewBox="0 0 ${t} ${t}" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges" role="img" aria-label="Código QR del boleto">`
             + `<rect width="${t}" height="${t}" fill="#fff"/><path d="${d}" fill="#111"/></svg>`;
    }

    function arteUrl(b) {
        return b.TieneImagen ? `${BASE}/boleto/foto?IdEvento=${encodeURIComponent(b.IdEvento)}` : '';
    }

    /** El boleto en la página. */
    function pintar(contenedor, b) {
        const [dia, fechaLarga] = fecha(b.Fecha);
        const arte = arteUrl(b);
        const usadoEn = b.Estado === 'usado';
        contenedor.classList.add('boleto-wrap');
        contenedor.innerHTML = `
            <article class="boleto${usadoEn ? ' usado' : ''}" aria-label="Boleto de entrada: ${esc(b.Nombre)}">
                <div class="boleto-arte${arte ? '' : ' sin-imagen'}">${arte ? `<img src="${arte}" alt="" loading="lazy">` : ''}</div>
                <div class="boleto-cuerpo">
                    <p class="boleto-kicker">${esc(b.Nombre)}</p>
                    <h3 class="boleto-titulo">${esc(b.Titulo)}</h3>
                    <hr class="boleto-linea">
                    <dl class="boleto-datos">
                        <div><dt>Fecha</dt><dd>${esc(dia)}<br><span class="nw">${esc(fechaLarga)}</span></dd></div>
                        <div><dt>Hora</dt><dd>${esc(hora(b.Hora)) || '—'}</dd></div>
                        <div><dt>Lugar</dt><dd>${esc(b.Lugar || '—')}${b.LugarDetalle ? '<br>' + esc(b.LugarDetalle) : ''}</dd></div>
                    </dl>
                    <dl class="boleto-datos boleto-alumno">
                        <div><dt>Alumno</dt><dd>${esc(b.Alumno)}</dd></div>
                    </dl>
                </div>
                <div class="boleto-talon">
                    <img class="boleto-logo" src="${LOGO}" alt="Colegio del Bosque">
                    <p class="boleto-tipo">Boleto<br>de entrada</p>
                    <p class="boleto-folio">${esc(folio(b.Folio))}</p>
                    <p class="boleto-evento">${esc(b.Nombre)}</p>
                    ${usadoEn ? `<div class="boleto-sello">Ya se usó<small>${esc(usado(b.UsadoEn))}</small></div>` : ''}
                </div>
            </article>`;
    }

    /* ── El PNG para descargar: el diseño horizontal de 1600 × 622 ── */

    const W = 1600, H = 622, VERDE = '#173b2c', ROJO = '#a3262a';

    function cargarImagen(src) {
        return new Promise(res => {
            if (!src) return res(null);
            const img = new Image();
            img.onload = () => res(img);
            img.onerror = () => res(null);
            img.src = src;
        });
    }

    /** Texto con espacio entre letras (ctx.letterSpacing no existe en todos los navegadores). */
    function espaciado(ctx, txt, x, y, sep, centro = false) {
        const ancho = [...txt].reduce((s, ch) => s + ctx.measureText(ch).width + sep, -sep);
        let cx = centro ? x - ancho / 2 : x;
        for (const ch of txt) { ctx.fillText(ch, cx, y); cx += ctx.measureText(ch).width + sep; }
    }

    /** Parte el texto en renglones de máximo `ancho`. */
    function renglones(ctx, txt, ancho) {
        const out = [];
        let linea = '';
        for (const p of String(txt).split(/\s+/)) {
            const prueba = linea ? linea + ' ' + p : p;
            if (ctx.measureText(prueba).width > ancho && linea) { out.push(linea); linea = p; } else linea = prueba;
        }
        if (linea) out.push(linea);
        return out;
    }

    /** Dos renglones como el diseño ("Una luz / para el mundo"): el de abajo más largo, lo más parejos posible. */
    function parejos(ctx, txt, ancho) {
        const p = String(txt).split(/\s+/);
        let mejor = null;
        for (let i = 1; i < p.length; i++) {
            const a = p.slice(0, i).join(' '), b = p.slice(i).join(' ');
            const wa = ctx.measureText(a).width, wb = ctx.measureText(b).width;
            // El de abajo igual o más largo (pirámide), y lo más parejos posible.
            if (Math.max(wa, wb) <= ancho && wb >= wa && (!mejor || wb - wa < mejor[0])) mejor = [wb - wa, [a, b]];
        }
        return mejor ? mejor[1] : renglones(ctx, txt, ancho);
    }

    /** Reduce la fuente hasta que el texto quepa en `ancho`. */
    function ajustar(ctx, txt, peso, tam, familia, ancho, minimo) {
        let t = tam;
        do { ctx.font = `${peso} ${t}px ${familia}`; t -= 1; } while (ctx.measureText(txt).width > ancho && t >= minimo);
    }

    async function lienzo(b) {
        const SERIF = '"DM Serif Display", Georgia, serif', SANS = '"Prompt", "Nunito", sans-serif';
        await Promise.all(['400 88px "DM Serif Display"', '600 22px "Prompt"', '500 29px "Prompt"', '300 19px "Prompt"']
            .map(f => document.fonts?.load(f).catch(() => null)));
        const [arte, logo] = await Promise.all([cargarImagen(arteUrl(b)), cargarImagen(LOGO)]);

        const c = document.createElement('canvas');
        c.width = W; c.height = H;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, W, H);

        // Ilustración: recorte "cover" en 466 × 622
        const AW = 466;
        if (arte) {
            const s = Math.max(AW / arte.width, H / arte.height);
            const sw = AW / s, sh = H / s;
            ctx.drawImage(arte, (arte.width - sw) / 2, (arte.height - sh) * 0.2, sw, sh, 0, 0, AW, H);
        } else {
            const g = ctx.createLinearGradient(0, 0, 0, H);
            g.addColorStop(0, '#173b2c'); g.addColorStop(1, '#0f2a1d');
            ctx.fillStyle = g; ctx.fillRect(0, 0, AW, H);
        }

        // Cuerpo
        const X = 525, ANCHO = 650;
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = ROJO;
        ctx.font = `600 22px ${SANS}`;
        espaciado(ctx, String(b.Nombre).toUpperCase(), X, 83, 3.2);

        ctx.fillStyle = VERDE;
        let tam = 88;
        let lineas;
        do {
            ctx.font = `400 ${tam}px ${SERIF}`;
            lineas = renglones(ctx, b.Titulo, ANCHO);
            if (lineas.length === 2) lineas = parejos(ctx, b.Titulo, ANCHO);
            tam -= 4;
        } while (lineas.length > 2 && tam > 48);
        const alto = tam + 4;
        const yTit = lineas.length === 1 ? 240 : 186;
        lineas.slice(0, 2).forEach((l, i) => ctx.fillText(l, X, yTit + i * alto * 1.07));

        ctx.strokeStyle = '#ddd6c8'; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.moveTo(X, 329); ctx.lineTo(1173, 329); ctx.stroke();

        const [dia, fechaLarga] = fecha(b.Fecha);
        const col = [[X, 'FECHA', [dia, fechaLarga]], [755, 'HORA', [hora(b.Hora) || '—']], [898, 'LUGAR', [b.Lugar || '—', b.LugarDetalle || '']]];
        for (const [x, et, vals] of col) {
            ctx.fillStyle = ROJO; ctx.font = `600 18px ${SANS}`;
            espaciado(ctx, et, x, 372, 2.6);
            ctx.fillStyle = VERDE;
            vals.filter(Boolean).forEach((v, i) => {
                ajustar(ctx, v, 500, 29, SANS, x === 898 ? 290 : 215, 18);
                ctx.fillText(v, x, 409 + i * 35);
            });
        }

        ctx.fillStyle = ROJO; ctx.font = `600 18px ${SANS}`;
        espaciado(ctx, 'ALUMNO', X, 505, 2.6);
        ctx.fillStyle = VERDE;
        ajustar(ctx, b.Alumno, 500, 32, SANS, 660, 20);
        ctx.fillText(b.Alumno, X, 545);

        // Línea punteada del talón
        ctx.strokeStyle = '#a9a9a9'; ctx.lineWidth = 2; ctx.setLineDash([9, 7]);
        ctx.beginPath(); ctx.moveTo(1226, 28); ctx.lineTo(1226, H - 28); ctx.stroke();
        ctx.setLineDash([]);

        // Talón: logo, QR, boleto de entrada, folio, evento
        const CX = 1413;
        if (logo) ctx.drawImage(logo, CX - 48, 34, 96, 96);
        if (b.Token) {
            const qr = matriz(b.Token), n = qr.getModuleCount();
            const lado = 200, m = Math.floor(lado / (n + 4)), real = m * (n + 4), x0 = CX - real / 2, y0 = 146;
            ctx.fillStyle = '#fff'; ctx.fillRect(x0, y0, real, real);
            ctx.fillStyle = '#111';
            for (let r = 0; r < n; r++) for (let cc = 0; cc < n; cc++) if (qr.isDark(r, cc)) ctx.fillRect(x0 + (cc + 2) * m, y0 + (r + 2) * m, m, m);
        }
        ctx.textAlign = 'center';
        ctx.fillStyle = VERDE; ctx.font = `400 31px ${SERIF}`;
        ctx.fillText('BOLETO', CX, 398);
        ctx.fillText('DE ENTRADA', CX, 432);
        ctx.fillStyle = ROJO; ctx.font = `600 21px ${SANS}`;
        espaciado(ctx, folio(b.Folio), CX, 474, 2.4, true);
        ctx.fillStyle = '#6b6b6b'; ctx.font = `300 19px ${SANS}`;
        ctx.fillText(b.Nombre, CX, 510);
        ctx.textAlign = 'left';
        return c;
    }

    /** El boleto completo (con su QR) como imagen PNG: lo usan descargar() y el envío por WhatsApp del administrador. */
    async function imagen(b) {
        const c = await lienzo(b);
        const blob = await new Promise(res => c.toBlob(res, 'image/png'));
        if (!blob) throw new Error('No se pudo generar la imagen.');
        return blob;
    }

    /** "boleto-festival-navideno-2026-007.png" */
    const archivo = b => `boleto-${String(b.Nombre).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').toLowerCase()}-${String(b.Folio).padStart(3, '0')}.png`;

    async function descargar(b) {
        const url = URL.createObjectURL(await imagen(b));
        const a = document.createElement('a');
        a.href = url; a.download = archivo(b);
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 4000);
    }

    /* ── QR en pantalla completa ── */

    let pantalla, alCerrar, actual;
    function abrirQR(b) {
        actual = b;
        if (!pantalla) {
            pantalla = document.createElement('div');
            pantalla.className = 'qr-pantalla';
            pantalla.setAttribute('role', 'dialog');
            pantalla.setAttribute('aria-modal', 'true');
            pantalla.hidden = true;
            document.body.appendChild(pantalla);
            pantalla.addEventListener('click', async e => {
                if (e.target.closest('.qr-cerrar')) { cerrarQR(); return; }
                const bajar = e.target.closest('.qr-descargar');
                if (!bajar) return;
                bajar.disabled = true;
                try { await descargar(actual); }
                catch { window.notify?.('error', 'No se pudo descargar el boleto. Intenta de nuevo.'); }
                finally { bajar.disabled = false; }
            });
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && !pantalla.hidden) cerrarQR(); });
        }
        pantalla.innerHTML = `
            <button type="button" class="qr-cerrar" aria-label="Cerrar">×</button>
            <p class="qr-ev">${esc(b.Nombre)}</p>
            <div class="qr-grande">${qrSvg(b.Token)}</div>
            <p class="qr-alumno">${esc(b.Alumno)}</p>
            <p class="qr-folio">${esc(folio(b.Folio))}</p>
            <p class="qr-ayuda">Muéstralo en la entrada. Es el acceso de toda la familia y vale una sola vez.</p>
            <button type="button" class="qr-descargar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                Descargar boleto
            </button>`;
        pantalla.hidden = false;
        alCerrar = document.activeElement;
        document.body.style.overflow = 'hidden';
        pantalla.querySelector('.qr-cerrar').focus();
    }
    function cerrarQR() {
        pantalla.hidden = true;
        document.body.style.overflow = '';
        alCerrar?.focus?.();
    }

    window.Boleto = { pintar, descargar, imagen, archivo, abrirQR, qrSvg, fecha, hora, folio };
})();
